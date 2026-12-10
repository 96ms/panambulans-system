<section>
    <h2>Edycja wydania #<?= (int) $issue['id'] ?></h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php
        $dtValue = str_replace(' ', 'T', substr((string) $issue['issued_at'], 0, 16));
        $qtyDisplay = is_numeric((string) $issue['quantity'])
            ? \App\Shared\Value\Quantity::fromDatabaseValue((string) $issue['quantity'])->toDisplayString()
            : (string) $issue['quantity'];
    ?>
    <form method="post" action="<?= $e($url('/issues/' . (int) $issue['id'] . '/edit')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="ambulance_id">Ambulans *</label><br>
            <select id="ambulance_id" name="ambulance_id" required>
                <?php foreach ($ambulances as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= ((int) $issue['ambulance_id'] === (int) $a['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $a['code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="product_id">Produkt *</label><br>
            <select id="product_id" name="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ((int) $issue['product_id'] === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $p['name']) ?> (<?= $e((string) $p['unit_symbol']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="quantity">Ilość (req)</label><br>
            <input id="quantity" name="quantity" type="text" value="<?= $e($qtyDisplay) ?>" required>
        </p>
        <p>
            <label for="issued_at">Data i godzina (req)</label><br>
            <input id="issued_at" name="issued_at" type="datetime-local" value="<?= $e($dtValue) ?>" required>
        </p>
        <p>
            <label for="reason">Powod korekty (opcjonalnie)</label><br>
            <input id="reason" name="reason" type="text" maxlength="500">
        </p>
        <p>
            <button type="submit">Zapisz korekte wydania</button>
            <a href="<?= $e($url('/issues')) ?>">Powrót</a>
        </p>
    </form>

    <?php if ((int) $issue['is_cancelled'] === 0): ?>
        <h3>Anulowanie wydania (pelny zwrot do magazynu)</h3>
        <form method="post" action="<?= $e($url('/issues/' . (int) $issue['id'] . '/cancel')) ?>">
            <?= $csrfField() ?>
            <p>
                <label for="cancel_reason">Powod anulowania</label><br>
                <input id="cancel_reason" name="reason" type="text" maxlength="500">
            </p>
            <p><button type="submit">Anuluj wydanie i zwroc stan</button></p>
        </form>
    <?php endif; ?>
</section>