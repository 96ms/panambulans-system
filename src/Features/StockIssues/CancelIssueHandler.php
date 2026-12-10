<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Config\InventoryOperationType;
use App\Shared\Config\IssueAuditAction;
use App\Shared\Value\Quantity;
use DateTimeImmutable;
use PDO;
use Throwable;

final readonly class CancelIssueHandler {
    public function __construct(
        private PDO $pdo,
        private AppConfig $config,
    ) {

    }

    public function handle(AuthenticatedUser $actor, int $issueId, string $reason): array {
        $this->pdo->beginTransaction();
        try {
            $issueStmt = $this->pdo->prepare('SELECT * FROM stock_issues WHERE id = :id FOR UPDATE');
            $issueStmt->execute(['id' => $issueId]);
            $existing = $issueStmt->fetch();

            if (!is_array($existing)) {
                $this->pdo->rollBack();
                return ['Wydanie nie istnieje'];
            }

            if (((int) $existing['is_cancelled']) === 1) {
                $this->pdo->rollBack();
                return ['Wydanie zostalo już anulowane'];
            }

            if (!$actor->isAdmin() && ((int) $existing['user_id']) !== $actor->id) {
                $this->pdo->rollBack();
                return ['Brak permsow do anulowania tego wydania'];
            }

            $productId = (int) $existing['product_id'];
            $prodStmt = $this->pdo->prepare('SELECT id, current_stock FROM products WHERE id = :id FOR UPDATE');
            $prodStmt->execute(['id' => $productId]);
            $prod = $prodStmt->fetch();

            if (!is_array($prod)) {
                $this->pdo->rollBack();
                return ['Powiazany produkt nie istniejel'];
            }

            $issuedQty = Quantity::fromDatabaseValue((string) $existing['quantity']);
            $currentStock = Quantity::fromDatabaseValue((string) $prod['current_stock']);
            $restoredStock = $currentStock->add($issuedQty);

            $updateProd = $this->pdo->prepare('UPDATE products SET current_stock = :stock WHERE id = :id');
            $updateProd->execute([
                'stock' => $restoredStock->toDatabaseString(),
                'id' => $productId,
            ]);

            $nowStr = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
            $cancelStmt = $this->pdo->prepare(
                'UPDATE stock_issues
                 SET is_cancelled = 1, cancelled_at = :cancelled_at, cancelled_by_user_id = :user_id
                 WHERE id = :id'
            );
            $cancelStmt->execute([
                'cancelled_at' => $nowStr,
                'user_id' => $actor->id,
                'id' => $issueId,
            ]);

            $auditStmt = $this->pdo->prepare(
                'INSERT INTO stock_issue_audits
                 (stock_issue_id, changed_by_user_id, action, old_ambulance_id, new_ambulance_id,
                  old_product_id, new_product_id, old_quantity, new_quantity, old_issued_at, new_issued_at, reason)
                 VALUES
                 (:issue_id, :user_id, :action, :amb_id, :amb_id2,
                  :prod_id, :prod_id2, :old_qty, 0.000, :issued_at, :issued_at2, :reason)'
            );
            $auditStmt->execute([
                'issue_id' => $issueId,
                'user_id' => $actor->id,
                'action' => IssueAuditAction::Cancelled->value,
                'amb_id' => (int) $existing['ambulance_id'],
                'amb_id2' => (int) $existing['ambulance_id'],
                'prod_id' => $productId,
                'prod_id2' => $productId,
                'old_qty' => $issuedQty->toDatabaseString(),
                'issued_at' => (string) $existing['issued_at'],
                'issued_at2' => (string) $existing['issued_at'],
                'reason' => $reason !== '' ? mb_substr($reason, 0, $this->config->shortTextMaxLength, 'UTF-8') : null,
            ]);

            $ledgerStmt = $this->pdo->prepare(
                'INSERT INTO inventory_ledger (product_id, user_id, operation_type, reference_id, quantity_delta, stock_after, description, occurred_at)
                 VALUES (:product_id, :user_id, :op_type, :ref_id, :delta, :stock_after, :description, :occurred_at)'
            );
            $ledgerStmt->execute([
                'product_id' => $productId,
                'user_id' => $actor->id,
                'op_type' => InventoryOperationType::IssueCancel->value,
                'ref_id' => $issueId,
                'delta' => $issuedQty->toDatabaseString(),
                'stock_after' => $restoredStock->toDatabaseString(),
                'description' => 'Zwrot na stan po anulowaniu wydania #' . $issueId,
                'occurred_at' => $nowStr,
            ]);

            $this->pdo->commit();
            return [];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}