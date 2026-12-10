<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\InventoryOperationType;
use App\Shared\Value\Quantity;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

final readonly class CreateIssueHandler {
    public function __construct(private PDO $pdo) {

    }

    public function handle(AuthenticatedUser $actor, IssueInput $input): array {
        $errors = [];
        $quantity = null;

        try {
            $quantity = Quantity::fromString($input->quantityRaw);
            if (!$quantity->isPositive()) {
                $errors[] = 'Wydawana ilosc musi być większa od zera';
            }
        } catch (InvalidArgumentException) {
            $errors[] = 'Podaj poprawną ilosc liczbową (max 3 miejsca po przecinku)';
        }

        $issuedAt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $input->issuedAtRaw)
            ?: DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $input->issuedAtRaw);
        if ($issuedAt === false) {
            $errors[] = 'Podaj poprawną date i godzinę wydania';
        }

        if ($errors !== [] || $quantity === null || $issuedAt === false) {
            return $errors;
        }

        $this->pdo->beginTransaction();
        try {
            $ambStmt = $this->pdo->prepare('SELECT id, code, is_active FROM ambulances WHERE id = :id LIMIT 1');
            $ambStmt->execute(['id' => $input->ambulanceId]);
            $ambulance = $ambStmt->fetch();
            if (!is_array($ambulance) || ((int) $ambulance['is_active']) !== 1) {
                $this->pdo->rollBack();
                return ['Wybrany ambulans nie istnieje lub jest nieaktywny'];
            }

            $prodStmt = $this->pdo->prepare('SELECT id, name, current_stock, is_active FROM products WHERE id = :id FOR UPDATE');
            $prodStmt->execute(['id' => $input->productId]);
            $product = $prodStmt->fetch();
            if (!is_array($product) || ((int) $product['is_active']) !== 1) {
                $this->pdo->rollBack();
                return ['Wybrany produkt nie istnieje lub jest nieaktywny.'];
            }

            $currentStock = Quantity::fromDatabaseValue((string) $product['current_stock']);
            if (!$currentStock->isGreaterThanOrEqual($quantity)) {
                $this->pdo->rollBack();
                return [sprintf(
                    'Niewystarczający stan w magazynie głównym (dostepne: %s)',
                    $currentStock->toDisplayString()
                )];
            }

            $newStock = $currentStock->subtract($quantity);
            $updateProduct = $this->pdo->prepare(
                'UPDATE products SET current_stock = :new_stock WHERE id = :id AND current_stock >= :required_qty'
            );
            $updateProduct->execute([
                'new_stock' => $newStock->toDatabaseString(),
                'id' => $input->productId,
                'required_qty' => $quantity->toDatabaseString(),
            ]);

            if ($updateProduct->rowCount() !== 1) {
                $this->pdo->rollBack();
                return ['Wystapil konflikt stanu magazynowego. Sprobuj ponownie'];
            }

            $formattedDate = $issuedAt->format('Y-m-d H:i:s');
            $insertIssue = $this->pdo->prepare(
                'INSERT INTO stock_issues (ambulance_id, product_id, user_id, quantity, issued_at)
                 VALUES (:ambulance_id, :product_id, :user_id, :quantity, :issued_at)'
            );
            $insertIssue->execute([
                'ambulance_id' => $input->ambulanceId,
                'product_id' => $input->productId,
                'user_id' => $actor->id,
                'quantity' => $quantity->toDatabaseString(),
                'issued_at' => $formattedDate,
            ]);

            $issueId = (int) $this->pdo->lastInsertId();
            $negDelta = Quantity::fromMilliUnits(-$quantity->milliUnits());

            $ledgerStmt = $this->pdo->prepare(
                'INSERT INTO inventory_ledger (product_id, user_id, operation_type, reference_id, quantity_delta, stock_after, description, occurred_at)
                 VALUES (:product_id, :user_id, :op_type, :ref_id, :delta, :stock_after, :description, :occurred_at)'
            );
            $ledgerStmt->execute([
                'product_id' => $input->productId,
                'user_id' => $actor->id,
                'op_type' => InventoryOperationType::Issue->value,
                'ref_id' => $issueId,
                'delta' => $negDelta->toDatabaseString(),
                'stock_after' => $newStock->toDatabaseString(),
                'description' => mb_substr('Wydano do ambulansu: ' . (string) $ambulance['code'], 0, 255, 'UTF-8'),
                'occurred_at' => $formattedDate,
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