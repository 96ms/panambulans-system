<section class="page-section">
    <div class="page-header">
        <h2>Raport kart sprzątania i czasu pracy</h2>
    </div>
    <form class="filter-bar" method="get" action="<?= $e($url('/reports/cleaning')) ?>">
        <div class="filter-field">
            <label for="date_from">Od</label>
            <input id="date_from" name="date_from" type="date" value="<?= $e($dateFrom) ?>">
        </div>
        <div class="filter-field">
            <label for="date_to">Do</label>
            <input id="date_to" name="date_to" type="date" value="<?= $e($dateTo) ?>">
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
    <?php $queryBase = '/reports/cleaning?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&ambulance_id=' . $ambulanceId . '&user_id=' . $userId; ?>
    <div class="export-bar">
        <span>Eksport:</span>
        <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&export=csv')) ?>">Pobierz .csv</a>
        <a class="btn-secondary btn-sm" href="<?= $e($url($queryBase . '&export=pdf')) ?>">Pobierz .pdf</a>
    </div>

    <div class="panel-card">
        <h3>Podsumowanie według pracownika i ambulansu</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Pracownik</th>
                    <th>Ambulans</th>
                    <th class="num">Liczba sprzątań</th>
                    <th class="num">Łączny czas pracy</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($summary as $s): ?>
                    <tr>
                        <td><?= $e((string) $s['user_name']) ?></td>
                        <td><?= $e((string) $s['ambulance_code']) ?></td>
                        <td class="num"><?= (int) $s['cleaning_count'] ?></td>
                        <td class="num"><?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $s['total_minutes'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <h3>Szczegółowe karty w okresie</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Data</th>
                    <th>Ambulans</th>
                    <th>Pracownik</th>
                    <th>Godziny</th>
                    <th class="num">Czas trwania</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td class="nowrap">#<?= (int) $d['id'] ?></td>
                        <td class="nowrap"><?= $e((string) $d['work_date']) ?></td>
                        <td><?= $e((string) $d['ambulance_code']) ?></td>
                        <td><?= $e((string) $d['user_name']) ?></td>
                        <td class="nowrap">
                            <?= $e(substr((string) $d['started_at'], 0, 5)) ?> - <?= $e(substr((string) $d['ended_at'], 0, 5)) ?>
                            <?= ((int) ($d['ends_next_day'] ?? 0) === 1) ? '(+1 dzień)' : '' ?>
                        </td>
                        <td class="num"><?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $d['duration_minutes'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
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