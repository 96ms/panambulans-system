<section>
    <h2>Raport dla ambulansów i porownanie pojazdów</h2>
    <p>Wartości oznaczają ilość przekazaną (wydano do ambulansu), a nie faktyczne zuzycie</p>
    <form method="get" action="<?= $e($url('/reports/ambulances')) ?>">
        <label for="date_from">Od:</label>
        <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        <label for="date_to">Do:</label>
        <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
        <fieldset>
            <legend>Wybierz ambulanse do porównania (brak zaznaczenia = wszystkie):</legend>
            <?php foreach ($allAmbulances as $a): ?>
                <label>
                    <input type="checkbox" name="ambulance_ids[]" value="<?= (int) $a['id'] ?>" <?= in_array((int) $a['id'], $selectedIds, true) ? 'checked' : '' ?>>
                    <?= $e((string) $a['code']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button type="submit">Porównaj</button>
    </form>
    <?php
        $queryBase = '/reports/ambulances?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo);
        foreach ($selectedIds as $sid) {
            $queryBase .= '&ambulance_ids[]=' . $sid;
        }
    ?>
    <p>
        Eksport:
        <a href="<?= $e($url($queryBase . '&export=csv')) ?>">Pobierz .csv</a> |
        <a href="<?= $e($url($queryBase . '&export=pdf')) ?>">Pobierz .pdf</a>
    </p>
    <table>
        <thead>
        <tr>
            <th>Produkt</th>
            <th>Jednostka</th>
            <?php foreach ($matrix['ambulances'] as $ambCode): ?>
                <th><?= $e($ambCode) ?> (wydano)</th>
            <?php endforeach; ?>
            <th>Razem wydano do ambulansow</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($matrix['rows'] as $row): ?>
            <tr>
                <td><?= $e($row['product_name']) ?></td>
                <td><?= $e($row['unit_symbol']) ?></td>
                <?php foreach ($matrix['ambulances'] as $ambCode): ?>
                    <td><?= $e(\App\Shared\Value\Quantity::fromMilliUnits($row['by_ambulance'][$ambCode] ?? 0)->toDisplayString()) ?></td>
                <?php endforeach; ?>
                <td><strong><?= $e(\App\Shared\Value\Quantity::fromMilliUnits($row['total_milli'])->toDisplayString()) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>