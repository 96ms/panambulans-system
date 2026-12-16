<section class="page-section">
    <div class="page-header">
        <h2><?= isset($product['id']) ? 'Edycja produktu' : 'Nowy produkt' ?></h2>
    </div>
    <div class="panel-card panel-card--narrow">
        <?php if ($errors !== []): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form class="form-stack" method="post" action="<?= $e(isset($product['id']) ? $url('/products/' . (int) $product['id'] . '/edit') : $url('/products/create')) ?>">
            <?= $csrfField() ?>
            <div class="form-field">
                <label for="name">Nazwa produktu *</label>
                <input id="name" name="name" type="text" value="<?= $e((string) ($product['name'] ?? '')) ?>" placeholder="Wpisz nazwę produktu" required>
            </div>
            <div class="form-grid">
                <div class="form-field">
                    <label for="category_id">Kategoria *</label>
                    <select id="category_id" name="category_id" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($product['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : '' ?>>
                                <?= $e((string) $cat['name']) ?><?= ((int) ($cat['is_active'] ?? 1) === 0) ? ' (nieaktywna)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="unit_id">Jednostka miary *</label>
                    <select id="unit_id" name="unit_id" required>
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= (int) $unit['id'] ?>" <?= ((int) ($product['unit_id'] ?? 0) === (int) $unit['id']) ? 'selected' : '' ?>>
                                <?= $e((string) $unit['name']) ?> (<?= $e((string) $unit['symbol']) ?>)<?= ((int) ($unit['is_active'] ?? 1) === 0) ? ' (nieaktywna)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-field">
                <label for="description">Opis (opcjonalny)</label>
                <textarea id="description" name="description" rows="3" placeholder="Dodatkowe informacje o produkcie"><?= $e((string) ($product['description'] ?? '')) ?></textarea>
            </div>
            <label class="check-field">
                <input type="checkbox" name="is_active" value="1" <?= ((int) ($product['is_active'] ?? 1) === 1) ? 'checked' : '' ?>>
                Produkt aktywny
            </label>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Zapisz produkt</button>
                <a class="btn-secondary" href="<?= $e($url('/products')) ?>">Powrót</a>
            </div>
        </form>
    </div>
</section>