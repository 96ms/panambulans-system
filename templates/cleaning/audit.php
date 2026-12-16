<section class="page-section">
    <div class="page-header">
        <h2>Historia zmian karty sprzątania #<?= (int) $log['id'] ?></h2>
    </div>
    <p class="summary-bar">
        Pracownik: <strong><?= $e((string) $log['user_name']) ?></strong>,
        pojazd: <?= $e((string) $log['ambulance_code']) ?>,
        data: <?= $e((string) $log['work_date']) ?>,
        czas: <?= $e(\App\Features\CleaningLogs\DurationCalculator::formatMinutes((int) $log['duration_minutes'])) ?>.
    </p>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Czas zmiany</th>
                <th>Autor zmiany</th>
                <th>Poprzednia wersja</th>
                <th>Nowa wersja</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($audits as $a): ?>
                <?php
                    $prev = json_decode((string) $a['previous_payload_json'], true);
                    $next = json_decode((string) $a['new_payload_json'], true);
                ?>
                <tr>
                    <td class="nowrap"><?= $e((string) $a['changed_at']) ?></td>
                    <td><?= $e((string) $a['changed_by_name']) ?></td>
                    <td>
                        <?php if (is_array($prev)): ?>
                            <div class="audit-diff">
                                <?php if (isset($prev['ambulance_code']) && $prev['ambulance_code'] !== ''): ?>
                                    <span>Pojazd: <?= $e((string) $prev['ambulance_code']) ?></span>
                                <?php endif; ?>
                                <span>
                                    Data: <?= $e((string) ($prev['work_date'] ?? '')) ?>,
                                    <?= $e((string) ($prev['started_at'] ?? '')) ?> - <?= $e((string) ($prev['ended_at'] ?? '')) ?>
                                    <?= ((bool) ($prev['ends_next_day'] ?? false)) ? '(+1 dzień)' : '' ?>
                                    (<?= (int) ($prev['duration_minutes'] ?? 0) ?> min)
                                </span>
                                <span>Uwagi: <?= $e((string) ($prev['notes'] ?? '')) ?></span>
                                <span>Czynności: <?= $e(implode('; ', is_array($prev['tasks'] ?? null) ? $prev['tasks'] : [])) ?></span>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (is_array($next)): ?>
                            <div class="audit-diff">
                                <?php if (isset($next['ambulance_code']) && $next['ambulance_code'] !== ''): ?>
                                    <span>Pojazd: <?= $e((string) $next['ambulance_code']) ?></span>
                                <?php endif; ?>
                                <span>
                                    Data: <?= $e((string) ($next['work_date'] ?? '')) ?>,
                                    <?= $e((string) ($next['started_at'] ?? '')) ?> - <?= $e((string) ($next['ended_at'] ?? '')) ?>
                                    <?= ((bool) ($next['ends_next_day'] ?? false)) ? '(+1 dzień)' : '' ?>
                                    (<?= (int) ($next['duration_minutes'] ?? 0) ?> min)
                                </span>
                                <span>Uwagi: <?= $e((string) ($next['notes'] ?? '')) ?></span>
                                <span>Czynności: <?= $e(implode('; ', is_array($next['tasks'] ?? null) ? $next['tasks'] : [])) ?></span>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="form-actions">
        <a class="btn-secondary" href="<?= $e($url('/cleaning')) ?>">Powrót do kart sprzątania</a>
    </div>
</section>