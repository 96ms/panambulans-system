<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Config\InventoryOperationType;
use App\Shared\Config\IssueAuditAction;
use App\Shared\Value\Cast;
use App\Shared\Value\Quantity;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

final readonly class UpdateIssueHandler
{
    public function __construct(
        private PDO $pdo,
        private AppConfig $config,
    ) {}

    public function handle(AuthenticatedUser $actor, int $issueId, IssueInput $input): array
    {
        $errors = [];
        $newQuantity = null;

        if ($input->ambulanceId <= 0) {
            $errors[] = 'Wybierz ambulans.';
        }

        if ($input->productId <= 0) {
            $errors[] = 'Wybierz produkt.';
        }

        try {
            $newQuantity = Quantity::fromString($input->quantityRaw);
            if (!$newQuantity->isPositive()) {
                $errors[] = 'Ilość musi być większa od zera.';
            }
        } catch (InvalidArgumentException) {
            $errors[] = 'Podaj poprawną ilość liczbową (maks. 3 miejsca po przecinku).';
        }

        $newIssuedAt = $this->parseDateTime($input->issuedAtRaw);
        if (!$newIssuedAt instanceof DateTimeImmutable) {
            $errors[] = 'Podaj poprawną datę i godzinę.';
        }

        if (mb_strlen($input->reason, 'UTF-8') > $this->config->shortTextMaxLength) {
            $errors[] = sprintf('Powód zmiany może mieć maksymalnie %d znaków.', $this->config->shortTextMaxLength);
        }

        if ($errors !== [] || !$newQuantity instanceof Quantity || !$newIssuedAt instanceof DateTimeImmutable) {
            return $errors;
        }

        $this->pdo->beginTransaction();
        try {
            $issueStmt = $this->pdo->prepare('SELECT * FROM stock_issues WHERE id = :id FOR UPDATE');
            $issueStmt->execute(['id' => $issueId]);
            $existing = $issueStmt->fetch();

            if (!is_array($existing)) {
                $this->pdo->rollBack();
                return ['Wydanie nie istnieje.'];
            }

            if (Cast::int($existing['is_cancelled'] ?? 0) === 1) {
                $this->pdo->rollBack();
                return ['Anulowanego wydania nie można edytować.'];
            }

            if (!$actor->isAdmin() && Cast::int($existing['user_id'] ?? 0) !== $actor->id) {
                $this->pdo->rollBack();
                return ['Brak uprawnień do edycji tego wydania.'];
            }

            $oldAmbulanceId = Cast::int($existing['ambulance_id'] ?? 0);
            $oldProductId = Cast::int($existing['product_id'] ?? 0);
            $oldQuantity = Quantity::fromDatabaseValue(Cast::string($existing['quantity'] ?? '0'));
            $oldIssuedAt = Cast::string($existing['issued_at'] ?? '');

            if ($input->ambulanceId !== $oldAmbulanceId) {
                $ambStmt = $this->pdo->prepare('SELECT id, is_active FROM ambulances WHERE id = :id LIMIT 1');
                $ambStmt->execute(['id' => $input->ambulanceId]);
                $amb = $ambStmt->fetch();
                if (!is_array($amb) || Cast::int($amb['is_active'] ?? 0) !== 1) {
                    $this->pdo->rollBack();
                    return ['Wybrany ambulans nie istnieje lub jest nieaktywny.'];
                }
            }

            $productIdsToLock = array_values(array_unique([$oldProductId, $input->productId]));
            sort($productIdsToLock, SORT_NUMERIC);

            $lockedProducts = [];
            $lockProductStmt = $this->pdo->prepare('SELECT id, current_stock, is_active FROM products WHERE id = :id FOR UPDATE');
            foreach ($productIdsToLock as $pid) {
                $lockProductStmt->execute(['id' => $pid]);
                $prodRow = $lockProductStmt->fetch();
                if (!is_array($prodRow)) {
                    $this->pdo->rollBack();
                    return ['Wybrany produkt nie istnieje.'];
                }
                $lockedProducts[$pid] = $prodRow;
            }

            if ($input->productId !== $oldProductId && Cast::int($lockedProducts[$input->productId]['is_active'] ?? 0) !== 1) {
                $this->pdo->rollBack();
                return ['Nie można zmienić produktu na nieaktywny.'];
            }

            $nowStr = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

            if ($oldProductId === $input->productId) {
                $currentStock = Quantity::fromDatabaseValue(Cast::string($lockedProducts[$oldProductId]['current_stock'] ?? '0'));
                try {
                    $restoredStock = $currentStock->add($oldQuantity);
                } catch (InvalidArgumentException) {
                    $this->pdo->rollBack();
                    return ['Przekroczono maksymalny dopuszczalny stan magazynowy produktu.'];
                }
                if (!$restoredStock->isGreaterThanOrEqual($newQuantity)) {
                    $this->pdo->rollBack();
                    return [sprintf(
                        'Brak wystarczającego stanu w magazynie do zwiększenia wydania (maks. do wydania: %s).',
                        $restoredStock->toDisplayString()
                    )];
                }

                $finalStock = $restoredStock->subtract($newQuantity);
                $delta = $finalStock->subtract($currentStock);

                $this->updateProductStock($oldProductId, $finalStock);
                if (!$delta->isZero()) {
                    $this->insertLedger($oldProductId, $actor->id, $issueId, $delta, $finalStock, 'Korekta ilości w edycji wydania #' . $issueId, $nowStr);
                }
            } else {
                $oldCurrent = Quantity::fromDatabaseValue(Cast::string($lockedProducts[$oldProductId]['current_stock'] ?? '0'));
                try {
                    $oldAfterRestore = $oldCurrent->add($oldQuantity);
                } catch (InvalidArgumentException) {
                    $this->pdo->rollBack();
                    return ['Przekroczono maksymalny dopuszczalny stan magazynowy zwracanego produktu.'];
                }

                $newCurrent = Quantity::fromDatabaseValue(Cast::string($lockedProducts[$input->productId]['current_stock'] ?? '0'));
                if (!$newCurrent->isGreaterThanOrEqual($newQuantity)) {
                    $this->pdo->rollBack();
                    return [sprintf(
                        'Niewystarczający stan nowego produktu w magazynie (dostępne: %s).',
                        $newCurrent->toDisplayString()
                    )];
                }

                $newAfterIssue = $newCurrent->subtract($newQuantity);

                $this->updateProductStock($oldProductId, $oldAfterRestore);
                $this->updateProductStock($input->productId, $newAfterIssue);

                $this->insertLedger($oldProductId, $actor->id, $issueId, $oldQuantity, $oldAfterRestore, 'Zwrot przy zmianie produktu w wydaniu #' . $issueId, $nowStr);
                $negNew = Quantity::fromMilliUnits(-$newQuantity->milliUnits());
                $this->insertLedger($input->productId, $actor->id, $issueId, $negNew, $newAfterIssue, 'Pobranie przy zmianie produktu w wydaniu #' . $issueId, $nowStr);
            }

            $formattedNewDate = $newIssuedAt->format('Y-m-d H:i:s');
            $updateIssue = $this->pdo->prepare(
                'UPDATE stock_issues
                 SET ambulance_id = :ambulance_id, product_id = :product_id, quantity = :quantity, issued_at = :issued_at
                 WHERE id = :id'
            );
            $updateIssue->execute([
                'ambulance_id' => $input->ambulanceId,
                'product_id' => $input->productId,
                'quantity' => $newQuantity->toDatabaseString(),
                'issued_at' => $formattedNewDate,
                'id' => $issueId,
            ]);

            $auditStmt = $this->pdo->prepare(
                'INSERT INTO stock_issue_audits
                 (stock_issue_id, changed_by_user_id, action, old_ambulance_id, new_ambulance_id,
                  old_product_id, new_product_id, old_quantity, new_quantity, old_issued_at, new_issued_at, reason)
                 VALUES
                 (:issue_id, :user_id, :action, :old_amb, :new_amb,
                  :old_prod, :new_prod, :old_qty, :new_qty, :old_date, :new_date, :reason)'
            );
            $auditStmt->execute([
                'issue_id' => $issueId,
                'user_id' => $actor->id,
                'action' => IssueAuditAction::Updated->value,
                'old_amb' => $oldAmbulanceId,
                'new_amb' => $input->ambulanceId,
                'old_prod' => $oldProductId,
                'new_prod' => $input->productId,
                'old_qty' => $oldQuantity->toDatabaseString(),
                'new_qty' => $newQuantity->toDatabaseString(),
                'old_date' => $oldIssuedAt,
                'new_date' => $formattedNewDate,
                'reason' => $input->reason !== '' ? $input->reason : null,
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

    private function parseDateTime(string $raw): ?DateTimeImmutable
    {
        $normalized = trim($raw);
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat($format, $normalized);
            if ($parsed !== false && $parsed->format($format) === $normalized) {
                $year = (int) $parsed->format('Y');
                if ($year >= 1970 && $year <= 2100) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    private function updateProductStock(int $productId, Quantity $stock): void
    {
        $stmt = $this->pdo->prepare('UPDATE products SET current_stock = :stock WHERE id = :id');
        $stmt->execute([
            'stock' => $stock->toDatabaseString(),
            'id' => $productId,
        ]);
    }

    private function insertLedger(
        int $productId,
        int $userId,
        int $issueId,
        Quantity $delta,
        Quantity $stockAfter,
        string $description,
        string $occurredAt,
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO inventory_ledger (product_id, user_id, operation_type, reference_id, quantity_delta, stock_after, description, occurred_at)
             VALUES (:product_id, :user_id, :op_type, :ref_id, :delta, :stock_after, :description, :occurred_at)'
        );
        $stmt->execute([
            'product_id' => $productId,
            'user_id' => $userId,
            'op_type' => InventoryOperationType::IssueEditAdjustment->value,
            'ref_id' => $issueId,
            'delta' => $delta->toDatabaseString(),
            'stock_after' => $stockAfter->toDatabaseString(),
            'description' => mb_substr($description, 0, 255, 'UTF-8'),
            'occurred_at' => $occurredAt,
        ]);
    }
}
