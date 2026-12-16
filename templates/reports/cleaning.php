<section>
    <h2>Raport kart sprzątania i czasu pracy</h2>
    <form method="get" action="<?= $e($url('/reports/cleaning')) ?>">
        <label for="date_from">Od:</label>
        <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        <label for="date_to">Do:</label>
        <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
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
    <?php $queryBase = '/reports/cleaning?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&ambulance_id=' . $ambulanceId . '&user_id=' . $userId; ?>
    <p>
        Eksport:
        <a href="<?= $e($url($queryBase . '&export=csv')) ?>">Pobierz .csv</a> |
        <a href="<?= $e($url($queryBase . '&export=pdf')) ?>">Pobierz .pdf</a>
    </p>

    <h3>Podsumowanie według pracownika i ambulansu</h3>
    <table>
        <thead>
        <tr>
            <th>Pracownik</th>
            <th>Ambulans</th>
            <th>Liczba sprzątań</th>
            <th>Łączny czas pracy</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($summary as $s): ?>
            <tr>
                <td><?= $e((string) $s['user_name']) ?></td>
                <td><?= $e((string) $s['ambulance_code']) ?></td>
                <td><?= (int) $s['cleaning_count'] ?></td>
                <td><?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $s['total_minutes'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Szczegółowe karty w okresie</h3>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Data</th>
            <th>Ambulans</th>
            <th>Pracownik</th>
            <th>Godziny</th>
            <th>Czas trwania</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($details as $d): ?>
            <tr>
                <td>#<?= (int) $d['id'] ?></td>
                <td><?= $e((string) $d['work_date']) ?></td>
                <td><?= $e((string) $d['ambulance_code']) ?></td>
                <td><?= $e((string) $d['user_name']) ?></td>
                <td>
                    <?= $e(substr((string) $d['started_at'], 0, 5)) ?> - <?= $e(substr((string) $d['ended_at'], 0, 5)) ?>
                    <?= ((int) ($d['ends_next_day'] ?? 0) === 1) ? '(+1 dzień)' : '' ?>
                </td>
                <td><?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $d['duration_minutes'])) ?></td>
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