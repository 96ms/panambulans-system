<section>
    <h2>Raport miesięczny: wydano do ambulansów</h2>
    <p>Zestawienie pokazuje łączną ilość produktów wydanych do ambulansów (nie oznacza faktycznego zużycia).</p>
    <form method="get" action="<?= $e($url('/reports/monthly')) ?>">
        <label for="month">Miesiąc:</label>
        <input id="month" name="month" type="number" min="1" max="12" value="<?= $month ?>">
        <label for="year">Rok:</label>
        <input id="year" name="year" type="number" min="<?= $minYear ?>" max="<?= $maxYear ?>" value="<?= $year ?>">
        <button type="submit">Generuj</button>
    </form>
    <p>
        Eksport:
        <a href="<?= $e($url('/reports/monthly?month=' . $month . '&year=' . $year . '&export=csv')) ?>">Pobierz .csv</a> |
        <a href="<?= $e($url('/reports/monthly?month=' . $month . '&year=' . $year . '&export=pdf')) ?>">Pobierz .pdf</a>
    </p>
    <table>
        <thead>
        <tr>
            <th>Produkt</th>
            <th>Kategoria</th>
            <th>Wydano do ambulansu</th>
            <th>Jednostka</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= $e((string) $r['product_name']) ?></td>
                <td><?= $e((string) $r['category_name']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $r['total_issued'])->toDisplayString()) ?></td>
                <td><?= $e((string) $r['unit_symbol']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>