<section>
    <h2>Rejestr przyjęć magazynowych</h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h3>Nowe przyjęcie lub korekta stanu</h3>
    <form method="post" action="<?= $e($url('/receipts')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="product_id">Produkt *</label><br>
            <select id="product_id" name="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= ((int) ($formInput['product_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $p['name']) ?> (stan: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $p['current_stock'])->toDisplayString()) ?> <?= $e((string) $p['unit_symbol']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="quantity">Ilość *</label><br>
            <input id="quantity" name="quantity" type="text" placeholder="np. 10 lub 2.5" value="<?= $e((string) ($formInput['quantity'] ?? '')) ?>" required>
        </p>
        <p>
            <label for="received_at">Data i godzina *</label><br>
            <input id="received_at" name="received_at" type="datetime-local" value="<?= $e($defaultDateTime) ?>" required>
        </p>
        <p>
            <label>
                <input type="checkbox" name="is_correction" value="1" <?= (($formInput['is_correction'] ?? false) === true) ? 'checked' : '' ?>>
                Wpis korygujący (pozwala także na korektę ujemną przy podaniu przyczyny w uwagach)
            </label>
        </p>
        <p>
            <label for="note">Uwagi / Nr dokumentu</label><br>
            <input id="note" name="note" type="text" maxlength="500" value="<?= $e((string) ($formInput['note'] ?? '')) ?>">
        </p>
        <p><button type="submit">Zapisz przyjęcie</button></p>
    </form>

    <h3>Ostatnie przyjęcia</h3>
    <table>
        <thead>
        <tr>
            <th>Data i godzina</th>
            <th>Produkt</th>
            <th>Ilość</th>
            <th>Typ</th>
            <th>Wykonał</th>
            <th>Uwagi</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($receipts as $r): ?>
            <tr>
                <td><?= $e((string) $r['received_at']) ?></td>
                <td><?= $e((string) $r['product_name']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $r['quantity'])->toDisplayString()) ?> <?= $e((string) $r['unit_symbol']) ?></td>
                <td><?= ((int) $r['is_correction'] === 1) ? 'Korekta' : 'Przyjęcie' ?></td>
                <td><?= $e((string) $r['user_name']) ?></td>
                <td><?= $e((string) ($r['note'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Strona <?= $page ?> z <?= $totalPages ?>
        <?php if ($page > 1): ?>| <a href="<?= $e($url('/receipts?page=' . ($page - 1))) ?>">Poprzednia</a><?php endif; ?>
        <?php if ($page < $totalPages): ?>| <a href="<?= $e($url('/receipts?page=' . ($page + 1))) ?>">Następna</a><?php endif; ?>
    </p>
</section>