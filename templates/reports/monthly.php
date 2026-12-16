<section class="page-section">
    <div class="page-header">
        <h2>Raport miesięczny: wydano do ambulansów</h2>
    </div>
    <p class="notice-banner">Zestawienie pokazuje łączną ilość produktów wydanych do ambulansów (nie oznacza faktycznego zużycia).</p>
    <form class="filter-bar" method="get" action="<?= $e($url('/reports/monthly')) ?>">
        <div class="filter-field">
            <label for="month">Miesiąc</label>
            <input id="month" name="month" type="number" min="1" max="12" value="<?= $month ?>">
        </div>
        <div class="filter-field">
            <label for="year">Rok</label>
            <input id="year" name="year" type="number" min="<?= $minYear ?>" max="<?= $maxYear ?>" value="<?= $year ?>">
        </div>
        <div class="filter-actions">
            <button class="btn-primary" type="submit">Generuj</button>
        </div>
    </form>
    <div class="export-bar">
        <span>Eksport:</span>
        <a class="btn-secondary btn-sm" href="<?= $e($url('/reports/monthly?month=' . $month . '&year=' . $year . '&export=csv')) ?>">Pobierz .csv</a>
        <a class="btn-secondary btn-sm" href="<?= $e($url('/reports/monthly?month=' . $month . '&year=' . $year . '&export=pdf')) ?>">Pobierz .pdf</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Produkt</th>
                <th>Kategoria</th>
                <th class="num">Wydano do ambulansu</th>
                <th>Jednostka</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= $e((string) $r['product_name']) ?></td>
                    <td><?= $e((string) $r['category_name']) ?></td>
                    <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $r['total_issued'])->toDisplayString()) ?></td>
                    <td><?= $e((string) $r['unit_symbol']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>