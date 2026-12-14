<section>
    <h2>Szczegółowy raport wydań do ambulansów</h2>
    <p>Wszystkie pozycje przedstawiają ilość wydaną do ambulansu w wybranym okresie.</p>
    <form method="get" action="<?= $e($url('/reports/issues')) ?>">
        <label for="date_from">Od:</label>
        <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        <label for="date_to">Do:</label>
        <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
        <label for="product_id">Produkt:</label>
        <select id="product_id" name="product_id">
            <option value="0">Wszystkie</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= ($productId === (int) $p['id']) ? 'selected' : '' ?>><?= $e((string) $p['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="ambulance_id">Ambulans:</label>
        <select id="ambulance_id" name="ambulance_id">
            <option value="0">Wszystkie</option>
            <?php foreach ($ambulances as $a): ?>
                <option value="<?= (int) $a['id'] ?>" <?= ($ambulanceId === (int) $a['id']) ? 'selected' : '' ?>><?= $e((string) $a['code']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="user_id">Pracownik:</label>
        <select id="user_id" name="user_id">
            <option value="0">Wszyscy</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['id'] ?>" <?= ($userId === (int) $u['id']) ? 'selected' : '' ?>><?= $e((string) $u['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filtruj</button>
    </form>
    <?php $queryBase = '/reports/issues?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&product_id=' . $productId . '&ambulance_id=' . $ambulanceId . '&user_id=' . $userId; ?>
    <p>
        Eksport:
        <a href="<?= $e($url($queryBase . '&export=csv')) ?>">Pobierz .csv</a> |
        <a href="<?= $e($url($queryBase . '&export=pdf')) ?>">Pobierz .pdf</a>
    </p>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Data i godzina</th>
            <th>Ambulans</th>
            <th>Produkt</th>
            <th>Wydano do ambulansu</th>
            <th>Jednostka</th>
            <th>Pracownik</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td>#<?= (int) $r['id'] ?></td>
                <td><?= $e((string) $r['issued_at']) ?></td>
                <td><?= $e((string) $r['ambulance_code']) ?></td>
                <td><?= $e((string) $r['product_name']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $r['quantity'])->toDisplayString()) ?></td>
                <td><?= $e((string) $r['unit_symbol']) ?></td>
                <td><?= $e((string) $r['user_name']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Strona <?= $page ?> z <?= $totalPages ?>
        <?php if ($page > 1): ?>
            | <a href="<?= $e($url($queryBase . '&page=' . ($page - 1))) ?>">Poprzednia</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            | <a href="<?= $e($url($queryBase . '&page=' . ($page + 1))) ?>">Następna</a>
        <?php endif; ?>
    </p>
</section>