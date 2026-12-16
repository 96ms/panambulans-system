<section class="page-section">
    <div class="page-header">
        <h2>Historia operacji</h2>
    </div>
    <form class="filter-bar" method="get" action="<?= $e($url('/inventory/history')) ?>">
        <div class="filter-field">
            <label for="product_id">Produkt</label>
            <select id="product_id" name="product_id">
                <option value="0">Wszystkie</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ($productId === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="operation_type">Typ operacji</label>
            <select id="operation_type" name="operation_type">
                <option value="">Wszystkie</option>
                <?php foreach ($operationTypes as $type): ?>
                    <option value="<?= $e($type->value) ?>" <?= $operationType === $type->value ? 'selected' : '' ?>>
                        <?= $e($type->label()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="date_from">Od</label>
            <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        </div>
        <div class="filter-field">
            <label for="date_to">Do</label>
            <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
        </div>
        <div class="filter-actions">
            <button class="btn-primary" type="submit">Filtruj</button>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Czas zdarzenia</th>
                <th>Produkt</th>
                <th>Typ</th>
                <th class="num">Zmiana stanu</th>
                <th class="num">Stan po operacji</th>
                <th>Użytkownik</th>
                <th>Opis</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <?php $opEnum = \App\Shared\Config\InventoryOperationType::tryFrom((string) $row['operation_type']); ?>
                <tr>
                    <td class="nowrap"><?= $e((string) $row['occurred_at']) ?></td>
                    <td><?= $e((string) $row['product_name']) ?></td>
                    <td><span class="status-badge"><?= $e($opEnum?->label() ?? (string) $row['operation_type']) ?></span></td>
                    <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $row['quantity_delta'])->toDisplayString()) ?> <?= $e((string) $row['unit_symbol']) ?></td>
                    <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $row['stock_after'])->toDisplayString()) ?> <?= $e((string) $row['unit_symbol']) ?></td>
                    <td><?= $e((string) $row['user_name']) ?></td>
                    <td><?= $e((string) $row['description']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav class="pagination" aria-label="Paginacja">
        <span class="pagination-info">Strona <?= $page ?> z <?= $totalPages ?></span>
        <div class="pagination-actions">
            <?php if ($page > 1): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/inventory/history?product_id=' . $productId . '&operation_type=' . urlencode($operationType) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&page=' . ($page - 1))) ?>">Poprzednia</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/inventory/history?product_id=' . $productId . '&operation_type=' . urlencode($operationType) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&page=' . ($page + 1))) ?>">Następna</a>
            <?php endif; ?>
        </div>
    </nav>
</section>