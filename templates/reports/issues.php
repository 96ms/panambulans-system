<section class="page-section">
    <div class="page-header">
        <h2>Szczegółowy raport wydań do ambulansów</h2>
    </div>
    <p class="notice-banner">Wszystkie pozycje przedstawiają ilość wydaną do ambulansu w wybranym okresie.</p>
    <form class="filter-bar" method="get" action="<?= $e($url('/reports/issues')) ?>">
        <div class="filter-field">
            <label for="date_from">Od</label>
            <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        </div>
        <div class="filter-field">
            <label for="date_to">Do</label>
            <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
        </div>
        <div class="filter-field">
            <label for="product_id">Produkt</label>
            <select id="product_id" name="product_id">
                <option value="0">Wszystkie</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ($productId === (int) $p['id']) ? 'selected' : '' ?>><?= $e((string) $p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="ambulance_id">Ambulans</label>
            <select id="ambulance_id" name="ambulance_id" data-vehicle-select>
                <option value="0">Wszystkie</option>
                <?php foreach ($ambulances as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" data-reg="<?= $e((string) ($a['registration_number'] ?? '')) ?>" <?= ($ambulanceId === (int) $a['id']) ? 'selected' : '' ?>><?= $e((string) $a['code']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="user_id">Pracownik</label>
            <select id="user_id" name="user_id">
                <option value="0">Wszyscy</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= ($userId === (int) $u['id']) ? 'selected' : '' ?>><?= $e((string) $u['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn-primary" type="submit">Filtruj</button>
        </div>
    </form>
    <?php $queryBase = '/reports/issues?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&product_id=' . $productId . '&ambulance_id=' . $ambulanceId . '&user_id=' . $userId; ?>
    <div class="export-bar">
        <span>Eksport:</span>
        <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&export=csv')) ?>">Pobierz .csv</a>
        <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&export=pdf')) ?>">Pobierz .pdf</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Data i godzina</th>
                <th>Ambulans</th>
                <th>Produkt</th>
                <th class="num">Wydano do ambulansu</th>
                <th>Jednostka</th>
                <th>Pracownik</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="nowrap">#<?= (int) $r['id'] ?></td>
                    <td class="nowrap"><?= $e((string) $r['issued_at']) ?></td>
                    <td><?= $e((string) $r['ambulance_code']) ?></td>
                    <td><?= $e((string) $r['product_name']) ?></td>
                    <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $r['quantity'])->toDisplayString()) ?></td>
                    <td><?= $e((string) $r['unit_symbol']) ?></td>
                    <td><?= $e((string) $r['user_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav class="pagination" aria-label="Paginacja">
        <span class="pagination-info">Strona <?= $page ?> z <?= $totalPages ?></span>
        <div class="pagination-actions">
            <?php if ($page > 1): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&page=' . ($page - 1))) ?>">Poprzednia</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&page=' . ($page + 1))) ?>">Następna</a>
            <?php endif; ?>
        </div>
    </nav>
</section>