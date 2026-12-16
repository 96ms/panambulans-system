<section class="page-section">
    <div class="page-header">
        <h2>Raport dla ambulansów i porównanie pojazdów</h2>
    </div>
    <p class="notice-banner">Wartości oznaczają ilość przekazaną (wydano do ambulansu), a nie faktyczne zużycie.</p>
    <form class="filter-bar" method="get" action="<?= $e($url('/reports/ambulances')) ?>">
        <div class="filter-field">
            <label for="date_from">Od</label>
            <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        </div>
        <div class="filter-field">
            <label for="date_to">Do</label>
            <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
        </div>
        <fieldset class="ambulance-check-fieldset">
            <legend>Wybierz ambulanse do porównania (brak zaznaczenia = wszystkie):</legend>
            <?php foreach ($allAmbulances as $a): ?>
                <label class="ambulance-check-item">
                    <input type="checkbox" name="ambulance_ids[]" value="<?= (int) $a['id'] ?>" <?= in_array((int) $a['id'], $selectedIds, true) ? 'checked' : '' ?>>
                    <span class="ambulance-check-label" data-plate="<?= $e((string) ($a['registration_number'] ?? '')) ?>">
                        <span><?= $e((string) $a['code']) ?></span>
                        <span class="eu-plate"><span class="eu-plate-strip">PL</span><span class="eu-plate-code"><?= $e((string) ($a['registration_number'] ?? '')) ?></span></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <div class="filter-actions">
            <button class="btn-primary" type="submit">Porównaj</button>
        </div>
    </form>
    <?php
        $queryBase = '/reports/ambulances?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo);
        foreach ($selectedIds as $sid) {
            $queryBase .= '&ambulance_ids[]=' . $sid;
        }
    ?>
    <div class="export-bar">
        <span>Eksport:</span>
        <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&export=csv')) ?>">Pobierz .csv</a>
        <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&export=pdf')) ?>">Pobierz .pdf</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Produkt</th>
                <th>Jednostka</th>
                <?php foreach ($matrix->ambulances as $ambCode): ?>
                    <th class="num"><?= $e($ambCode) ?> (wydano)</th>
                <?php endforeach; ?>
                <th class="num">Razem wydano do ambulansów</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($matrix->rows as $row): ?>
                <tr>
                    <td><?= $e($row->productName) ?></td>
                    <td><?= $e($row->unitSymbol) ?></td>
                    <?php foreach ($matrix->ambulances as $ambCode): ?>
                        <td class="num"><?= $e(\App\Shared\Value\Quantity::fromMilliUnits((int) ($row->byAmbulance[$ambCode] ?? 0))->toDisplayString()) ?></td>
                    <?php endforeach; ?>
                    <td class="num"><strong><?= $e(\App\Shared\Value\Quantity::fromMilliUnits($row->totalMilli)->toDisplayString()) ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>