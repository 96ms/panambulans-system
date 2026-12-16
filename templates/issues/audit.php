<section>
    <h2>Historia zmian wydania #<?= (int) $issue['id'] ?></h2>
    <p>
        Aktualnie: <strong><?= $e((string) $issue['product_name']) ?></strong>,
        ilość: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $issue['quantity'])->toDisplayString()) ?> <?= $e((string) $issue['unit_symbol']) ?>,
        ambulans: <?= $e((string) $issue['ambulance_code']) ?>,
        status: <?= ((int) $issue['is_cancelled'] === 1) ? 'Anulowane' : 'Aktywne' ?>.
    </p>
    <table>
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
                <td><?= $e((string) $a['changed_at']) ?></td>
                <td><?= $e((string) $a['changed_by_name']) ?></td>
                <td><?= $e($actionEnum?->label() ?? (string) $a['action']) ?></td>
                <td>
                    Ambulans: <?= $e((string) $a['old_ambulance_code']) ?><br>
                    Produkt: <?= $e((string) $a['old_product_name']) ?><br>
                    Ilość: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $a['old_quantity'])->toDisplayString()) ?><br>
                    Data: <?= $e((string) $a['old_issued_at']) ?>
                </td>
                <td>
                    Ambulans: <?= $e((string) $a['new_ambulance_code']) ?><br>
                    Produkt: <?= $e((string) $a['new_product_name']) ?><br>
                    Ilość: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $a['new_quantity'])->toDisplayString()) ?><br>
                    Data: <?= $e((string) $a['new_issued_at']) ?>
                </td>
                <td><?= $e((string) ($a['reason'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="<?= $e($url('/issues')) ?>">Powrót do wydań</a></p>
</section>