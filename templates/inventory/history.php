<section>
    <h2>Historia operacji</h2>
    <form method="get" action="<?= $e($url('/inventory/history')) ?>">
        <label for="product_id">Produkt:</label>
        <select id="product_id" name="product_id">
            <option value="0">Wszystkie</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= ($productId === (int) $p['id']) ? 'selected' : '' ?>>
                    <?= $e((string) $p['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="operation_type">Typ operacji:</label>
        <select id="operation_type" name="operation_type">
            <option value="">Wszystkie</option>
            <?php foreach ($operationTypes as $type): ?>
                <option value="<?= $e($type->value) ?>" <?= $operationType === $type->value ? 'selected' : '' ?>>
                    <?= $e($type->label()) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="date_from">Od:</label>
        <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        <label for="date_to">Do:</label>
        <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
        <button type="submit">Filtruj</button>
    </form>

    <table>
        <thead>
        <tr>
            <th>Czas zdarzenia</th>
            <th>Produkt</th>
            <th>Typ</th>
            <th>Zmiana stanu</th>
            <th>Stan po operacji</th>
            <th>Użytkownik</th>
            <th>Opis</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $row): ?>
            <?php $opEnum = \App\Shared\Config\InventoryOperationType::tryFrom((string) $row['operation_type']); ?>
            <tr>
                <td><?= $e((string) $row['occurred_at']) ?></td>
                <td><?= $e((string) $row['product_name']) ?></td>
                <td><?= $e($opEnum?->label() ?? (string) $row['operation_type']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $row['quantity_delta'])->toDisplayString()) ?> <?= $e((string) $row['unit_symbol']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $row['stock_after'])->toDisplayString()) ?> <?= $e((string) $row['unit_symbol']) ?></td>
                <td><?= $e((string) $row['user_name']) ?></td>
                <td><?= $e((string) $row['description']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Strona <?= $page ?> z <?= $totalPages ?>
        <?php if ($page > 1): ?>
            | <a href="<?= $e($url('/inventory/history?product_id=' . $productId . '&operation_type=' . urlencode($operationType) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&page=' . ($page - 1))) ?>">Poprzednia</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            | <a href="<?= $e($url('/inventory/history?product_id=' . $productId . '&operation_type=' . urlencode($operationType) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&page=' . ($page + 1))) ?>">Następna</a>
        <?php endif; ?>
    </p>
</section>