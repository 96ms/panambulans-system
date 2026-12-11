<section>
    <h2>Karty sprzątania i ewidencja czasu</h2>
    <p><a href="<?= $e($url('/cleaning/create')) ?>">Wypełnij nową kartę sprzątania</a></p>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Data</th>
            <th>Ambulans</th>
            <th>Godziny</th>
            <th>Czas trwania</th>
            <th>Pracownik</th>
            <th>Uwagi</th>
            <th>Akcje</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td>#<?= (int) $l['id'] ?></td>
                <td><?= $e((string) $l['work_date']) ?></td>
                <td><?= $e((string) $l['ambulance_code']) ?></td>
                <td>
                    <?= $e(substr((string) $l['started_at'], 0, 5)) ?> - <?= $e(substr((string) $l['ended_at'], 0, 5)) ?>
                    <?= ((int) $l['ends_next_day'] === 1) ? '(+1 dzień)' : '' ?>
                </td>
                <td><?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $l['duration_minutes'])) ?></td>
                <td><?= $e((string) $l['user_name']) ?></td>
                <td><?= $e((string) ($l['notes'] ?? '')) ?></td>
                <td>
                    <a href="<?= $e($url('/cleaning/' . (int) $l['id'] . '/edit')) ?>">Edytuj</a>
                    | <a href="<?= $e($url('/cleaning/' . (int) $l['id'] . '/audit')) ?>">Historia zmian</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Strona <?= $page ?> z <?= $totalPages ?>
        <?php if ($page > 1): ?>| <a href="<?= $e($url('/cleaning?page=' . ($page - 1))) ?>">Poprzednia</a><?php endif; ?>
        <?php if ($page < $totalPages): ?>| <a href="<?= $e($url('/cleaning?page=' . ($page + 1))) ?>">Następna</a><?php endif; ?>
    </p>
</section>