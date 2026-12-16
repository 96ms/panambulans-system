<section class="page-section">
    <div class="page-header">
        <h2>Historia zmian wydania #<?= (int) $issue['id'] ?></h2>
    </div>
    <p class="summary-bar">
        Aktualnie: <strong><?= $e((string) $issue['product_name']) ?></strong>,
        ilość: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $issue['quantity'])->toDisplayString()) ?> <?= $e((string) $issue['unit_symbol']) ?>,
        ambulans: <?= $e((string) $issue['ambulance_code']) ?>,
        status: <?= ((int) $issue['is_cancelled'] === 1) ? 'Anulowane' : 'Aktywne' ?>.
    </p>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Czas zmiany</th>
                <th>Autor zmiany</th>
                <th>Akcja</th>
                <th>Poprzednie wartości</th>
                <th>Nowe wartości</th>
                <th>Powód</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($audits as $a): ?>
                <?php $actionEnum = \App\Shared\Config\IssueAuditAction::tryFrom((string) $a['action']); ?>
                <tr>
                    <td class="nowrap"><?= $e((string) $a['changed_at']) ?></td>
                    <td><?= $e((string) $a['changed_by_name']) ?></td>
                    <td>
                        <span class="status-badge <?= ((string) $a['action'] === 'cancelled') ? 'status-badge--inactive' : 'status-badge--warning' ?>">
                            <?= $e($actionEnum?->label() ?? (string) $a['action']) ?>
                        </span>
                    </td>
                    <td>
                        <div class="audit-diff">
                            <span>Ambulans: <?= $e((string) $a['old_ambulance_code']) ?></span>
                            <span>Produkt: <?= $e((string) $a['old_product_name']) ?></span>
                            <span>Ilość: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $a['old_quantity'])->toDisplayString()) ?></span>
                            <span>Data: <?= $e((string) $a['old_issued_at']) ?></span>
                        </div>
                    </td>
                    <td>
                        <div class="audit-diff">
                            <span>Ambulans: <?= $e((string) $a['new_ambulance_code']) ?></span>
                            <span>Produkt: <?= $e((string) $a['new_product_name']) ?></span>
                            <span>Ilość: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $a['new_quantity'])->toDisplayString()) ?></span>
                            <span>Data: <?= $e((string) $a['new_issued_at']) ?></span>
                        </div>
                    </td>
                    <td><?= $e((string) ($a['reason'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="form-actions">
        <a class="btn-secondary" href="<?= $e($url('/issues')) ?>">Powrót do wydań</a>
    </div>
</section>