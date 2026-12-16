<?php

declare(strict_types=1);

namespace App\Features\StockIssues;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\InventoryOperationType;
use App\Shared\Value\Cast;
use App\Shared\Value\Quantity;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

final readonly class CreateIssueHandler
{
    public function __construct(private PDO $pdo) {}

    public function handle(AuthenticatedUser $actor, IssueInput $input): array
    {
        $errors = [];
        $quantity = null;

        if ($input->ambulanceId <= 0) {
            $errors[] = 'Wybierz ambulans.';
        }

        if ($input->productId <= 0) {
            $errors[] = 'Wybierz produkt.';
        }

        try {
            $quantity = Quantity::fromString($input->quantityRaw);
            if (!$quantity->isPositive()) {
                $errors[] = 'Wydawana ilość musi być większa od zera.';
            }
        } catch (InvalidArgumentException) {
            $errors[] = 'Podaj poprawną ilość liczbową (maks. 3 miejsca po przecinku).';
        }

        $issuedAt = $this->parseDateTime($input->issuedAtRaw);
        if (!$issuedAt instanceof DateTimeImmutable) {
            $errors[] = 'Podaj poprawną datę i godzinę wydania.';
        }

        if ($errors !== [] || !$quantity instanceof Quantity || !$issuedAt instanceof DateTimeImmutable) {
            return $errors;
        }

        $this->pdo->beginTransaction();
        try {
            $ambStmt = $this->pdo->prepare('SELECT id, code, is_active FROM ambulances WHERE id = :id LIMIT 1');
            $ambStmt->execute(['id' => $input->ambulanceId]);
            $ambulance = $ambStmt->fetch();
            if (!is_array($ambulance) || Cast::int($ambulance['is_active'] ?? 0) !== 1) {
                $this->pdo->rollBack();
                return ['Wybrany ambulans nie istnieje lub jest nieaktywny.'];
            }

            $prodStmt = $this->pdo->prepare('SELECT id, name, current_stock, is_active FROM products WHERE id = :id FOR UPDATE');
            $prodStmt->execute(['id' => $input->productId]);
            $product = $prodStmt->fetch();
            if (!is_array($product) || Cast::int($product['is_active'] ?? 0) !== 1) {
                $this->pdo->rollBack();
                return ['Wybrany produkt nie istnieje lub jest nieaktywny.'];
            }

            $currentStock = Quantity::fromDatabaseValue(Cast::string($product['current_stock'] ?? '0'));
            if (!$currentStock->isGreaterThanOrEqual($quantity)) {
                $this->pdo->rollBack();
                return [sprintf(
                    'Niewystarczający stan w magazynie głównym (dostępne: %s).',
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
                return ['Wystąpił konflikt stanu magazynowego. Spróbuj ponownie.'];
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
                'description' => mb_substr('Wydano do ambulansu: ' . Cast::string($ambulance['code'] ?? ''), 0, 255, 'UTF-8'),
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
}
