<section>
    <h2>Wydania do ambulansow</h2>
    <p>Wydanie oznacza ilosc przekazaną z magazynu glownego do wybranego ambulansu (nie jest rownoznaczne ze zuzyciem)</p>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h3>Nowe wydanie do ambulansu</h3>
    <form method="post" action="<?= $e($url('/issues')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="ambulance_id">Ambulans (req)</label><br>
            <select id="ambulance_id" name="ambulance_id" required>
                <?php foreach ($ambulances as $a): ?>
                    <option value="<?= (int) $a['id'] ?>"><?= $e((string) $a['code']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="product_id">Produkt (req)</label><br>
            <select id="product_id" name="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>">
                        <?= $e((string) $p['name']) ?> (dostępne: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $p['current_stock'])->toDisplayString()) ?> <?= $e((string) $p['unit_symbol']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="quantity">Ilość *</label><br>
            <input id="quantity" name="quantity" type="text" placeholder="np. 2 lub 0.5" required>
        </p>
        <p>
            <label for="issued_at">Data i godzina wydania *</label><br>
            <input id="issued_at" name="issued_at" type="datetime-local" value="<?= $e($defaultDateTime) ?>" required>
        </p>
        <p><button type="submit">Zarejestruj wydanie</button></p>
    </form>

    <h3>Rejestr wydań</h3>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Data i godzina</th>
            <th>Ambulans</th>
            <th>Produkt</th>
            <th>Ilość</th>
            <th>Pracownik</th>
            <th>Status</th>
            <th>Akcje</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($issues as $i): ?>
            <?php $canEdit = $currentUser !== null && ($currentUser->isAdmin() || (int) $i['user_id'] === $currentUser->id); ?>
            <tr>
                <td>#<?= (int) $i['id'] ?></td>
                <td><?= $e((string) $i['issued_at']) ?></td>
                <td><?= $e((string) $i['ambulance_code']) ?></td>
                <td><?= $e((string) $i['product_name']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $i['quantity'])->toDisplayString()) ?> <?= $e((string) $i['unit_symbol']) ?></td>
                <td><?= $e((string) $i['user_name']) ?></td>
                <td><?= ((int) $i['is_cancelled'] === 1) ? 'Anulowane' : 'Aktywne' ?></td>
                <td>
                    <a href="<?= $e($url('/issues/' . (int) $i['id'] . '/audit')) ?>">Historia zmian</a>
                    <?php if ($canEdit && (int) $i['is_cancelled'] === 0): ?>
                        | <a href="<?= $e($url('/issues/' . (int) $i['id'] . '/edit')) ?>">Edytuj</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Strona <?= $page ?> z <?= $totalPages ?>
        <?php if ($page > 1): ?>| <a href="<?= $e($url('/issues?page=' . ($page - 1))) ?>">Poprzednia</a><?php endif; ?>
        <?php if ($page < $totalPages): ?>| <a href="<?= $e($url('/issues?page=' . ($page + 1))) ?>">Następna</a><?php endif; ?>
    </p>
</section>