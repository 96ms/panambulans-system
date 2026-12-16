<section class="page-section">
    <div class="page-header">
        <h2>Karty sprzątania i ewidencja czasu</h2>
        <a class="btn-primary" href="<?= $e($url('/cleaning/create')) ?>">Wypełnij nową kartę sprzątania</a>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Data</th>
                <th>Ambulans</th>
                <th>Godziny</th>
                <th class="num">Czas trwania</th>
                <th>Pracownik</th>
                <th>Uwagi</th>
                <th>Akcje</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="nowrap">#<?= (int) $l['id'] ?></td>
                    <td class="nowrap"><?= $e((string) $l['work_date']) ?></td>
                    <td><?= $e((string) $l['ambulance_code']) ?></td>
                    <td class="nowrap">
                        <?= $e(substr((string) $l['started_at'], 0, 5)) ?> - <?= $e(substr((string) $l['ended_at'], 0, 5)) ?>
                        <?= ((int) $l['ends_next_day'] === 1) ? '(+1 dzień)' : '' ?>
                    </td>
                    <td class="num"><?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $l['duration_minutes'])) ?></td>
                    <td><?= $e((string) $l['user_name']) ?></td>
                    <td><?= $e((string) ($l['notes'] ?? '')) ?></td>
                    <td>
                        <div class="table-actions">
                            <a class="table-action-link" href="<?= $e($url('/cleaning/' . (int) $l['id'] . '/edit')) ?>">Edytuj</a>
                            <a class="table-action-link" href="<?= $e($url('/cleaning/' . (int) $l['id'] . '/audit')) ?>">Historia zmian</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav class="pagination" aria-label="Paginacja">
        <span class="pagination-info">Strona <?= $page ?> z <?= $totalPages ?></span>
        <div class="pagination-actions">
            <?php if ($page > 1): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/cleaning?page=' . ($page - 1))) ?>">Poprzednia</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/cleaning?page=' . ($page + 1))) ?>">Następna</a>
            <?php endif; ?>
        </div>
    </nav>
</section>