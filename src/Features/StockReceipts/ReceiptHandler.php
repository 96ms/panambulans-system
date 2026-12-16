<?php

declare(strict_types=1);

namespace App\Features\StockReceipts;

use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Config\InventoryOperationType;
use App\Shared\Value\Cast;
use App\Shared\Value\Quantity;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use Throwable;

final readonly class ReceiptHandler
{
    public function __construct(
        private PDO $pdo,
        private AppConfig $config,
    ) {}

    public function handle(AuthenticatedUser $actor, ReceiptInput $input): array
    {
        $errors = [];
        $quantity = null;

        if ($input->productId <= 0) {
            $errors[] = 'Wybierz produkt.';
        }

        try {
            $quantity = Quantity::fromString($input->quantityRaw);
            if ($quantity->isZero()) {
                $errors[] = 'Ilość musi być różna od zera.';
            } elseif (!$input->isCorrection && $quantity->isNegative()) {
                $errors[] = 'Standardowe przyjęcie wymaga ilości dodatniej. Aby zmniejszyć stan, zaznacz korektę.';
            }
        } catch (InvalidArgumentException) {
            $errors[] = 'Podaj poprawną wartość liczbową ilości (maks. 3 miejsca po przecinku).';
        }

        $receivedAt = $this->parseDateTime($input->receivedAtRaw);
        if (!$receivedAt instanceof DateTimeImmutable) {
            $errors[] = 'Podaj poprawną datę i godzinę operacji.';
        }

        if ($input->isCorrection && mb_strlen($input->note, 'UTF-8') < 3) {
            $errors[] = 'Korekta stanu wymaga podania przyczyny w polu uwagi (min. 3 znaki).';
        }

        if (mb_strlen($input->note, 'UTF-8') > $this->config->shortTextMaxLength) {
            $errors[] = sprintf('Uwaga może mieć maksymalnie %d znaków.', $this->config->shortTextMaxLength);
        }

        if ($errors !== [] || !$quantity instanceof Quantity || !$receivedAt instanceof DateTimeImmutable) {
            return $errors;
        }

        $this->pdo->beginTransaction();
        try {
            $lockStmt = $this->pdo->prepare('SELECT id, name, current_stock, is_active FROM products WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $input->productId]);
            $product = $lockStmt->fetch();

            if (!is_array($product)) {
                $this->pdo->rollBack();
                return ['Wybrany produkt nie istnieje.'];
            }

            if (!$input->isCorrection && Cast::int($product['is_active'] ?? 0) !== 1) {
                $this->pdo->rollBack();
                return ['Nie można rejestrować przyjęć dla nieaktywnego produktu.'];
            }

            $currentStock = Quantity::fromDatabaseValue(Cast::string($product['current_stock'] ?? '0'));
            try {
                $newStock = $currentStock->add($quantity);
            } catch (InvalidArgumentException) {
                $this->pdo->rollBack();
                return ['Przekroczono maksymalny dopuszczalny stan magazynowy produktu.'];
            }

            if ($newStock->isNegative()) {
                $this->pdo->rollBack();
                return ['Ta operacja doprowadziłaby do ujemnego stanu magazynu.'];
            }

            $updateStmt = $this->pdo->prepare('UPDATE products SET current_stock = :stock WHERE id = :id');
            $updateStmt->execute([
                'stock' => $newStock->toDatabaseString(),
                'id' => $input->productId,
            ]);

            $formattedDate = $receivedAt->format('Y-m-d H:i:s');
            $insertReceipt = $this->pdo->prepare(
                'INSERT INTO stock_receipts (product_id, user_id, quantity, is_correction, note, received_at)
                 VALUES (:product_id, :user_id, :quantity, :is_correction, :note, :received_at)'
            );
            $insertReceipt->execute([
                'product_id' => $input->productId,
                'user_id' => $actor->id,
                'quantity' => $quantity->toDatabaseString(),
                'is_correction' => $input->isCorrection ? 1 : 0,
                'note' => $input->note !== '' ? $input->note : null,
                'received_at' => $formattedDate,
            ]);

            $receiptId = (int) $this->pdo->lastInsertId();
            $opType = $input->isCorrection ? InventoryOperationType::ReceiptCorrection : InventoryOperationType::Receipt;
            $desc = $input->isCorrection
                ? 'Korekta przyjęcia magazynowego: ' . $input->note
                : 'Przyjęcie do magazynu głównego';

            $ledgerStmt = $this->pdo->prepare(
                'INSERT INTO inventory_ledger (product_id, user_id, operation_type, reference_id, quantity_delta, stock_after, description, occurred_at)
                 VALUES (:product_id, :user_id, :op_type, :ref_id, :delta, :stock_after, :description, :occurred_at)'
            );
            $ledgerStmt->execute([
                'product_id' => $input->productId,
                'user_id' => $actor->id,
                'op_type' => $opType->value,
                'ref_id' => $receiptId,
                'delta' => $quantity->toDatabaseString(),
                'stock_after' => $newStock->toDatabaseString(),
                'description' => mb_substr($desc, 0, 255, 'UTF-8'),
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
