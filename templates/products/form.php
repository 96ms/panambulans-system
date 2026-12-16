<section>
    <h2><?= isset($product['id']) ? 'Edycja produktu' : 'Nowy produkt' ?></h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="post" action="<?= $e(isset($product['id']) ? $url('/products/' . (int) $product['id'] . '/edit') : $url('/products/create')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="name">Nazwa produktu *</label><br>
            <input id="name" name="name" type="text" value="<?= $e((string) ($product['name'] ?? '')) ?>" required>
        </p>
        <p>
            <label for="category_id">Kategoria *</label><br>
            <select id="category_id" name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($product['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $cat['name']) ?><?= ((int) ($cat['is_active'] ?? 1) === 0) ? ' (nieaktywna)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="unit_id">Jednostka miary *</label><br>
            <select id="unit_id" name="unit_id" required>
                <?php foreach ($units as $unit): ?>
                    <option value="<?= (int) $unit['id'] ?>" <?= ((int) ($product['unit_id'] ?? 0) === (int) $unit['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $unit['name']) ?> (<?= $e((string) $unit['symbol']) ?>)<?= ((int) ($unit['is_active'] ?? 1) === 0) ? ' (nieaktywna)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="description">Opis (opcjonalny)</label><br>
            <textarea id="description" name="description" rows="3"><?= $e((string) ($product['description'] ?? '')) ?></textarea>
        </p>
        <p>
            <label>
                <input type="checkbox" name="is_active" value="1" <?= ((int) ($product['is_active'] ?? 1) === 1) ? 'checked' : '' ?>>
                Produkt aktywny
            </label>
        </p>
        <p>
            <button type="submit">Zapisz produkt</button>
            <a href="<?= $e($url('/products')) ?>">Powrót</a>
        </p>
    </form>
</section>