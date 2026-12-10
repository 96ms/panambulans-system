<section>
    <h2>Magazyn główny: lista produktów</h2>
    <?php if ($currentUser !== null && ($currentUser->isAdmin() || $currentUser->isStorekeeper())): ?>
        <p><a href="<?= $e($url('/products/create')) ?>">Dodaj nowy produkt</a></p>
    <?php endif; ?>

    <form method="get" action="<?= $e($url('/products')) ?>">
        <label for="q">Szukaj:</label>
        <input id="q" name="q" type="text" value="<?= $e($q) ?>">
        <label for="category_id">Kategoria:</label>
        <select id="category_id" name="category_id">
            <option value="0">Wszystkie</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= ($categoryId === (int) $cat['id']) ? 'selected' : '' ?>>
                    <?= $e((string) $cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="status">Status:</label>
        <select id="status" name="status">
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktywne</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Nieaktywne</option>
            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Wszystkie</option>
        </select>
        <button type="submit">Filtruj</button>
    </form>

    <table>
        <thead>
        <tr>
            <th>Nazwa</th>
            <th>Kategoria</th>
            <th>Stan bieżący</th>
            <th>Jednostka</th>
            <th>Opis</th>
            <th>Status</th>
            <?php if ($currentUser !== null && ($currentUser->isAdmin() || $currentUser->isStorekeeper())): ?>
                <th>Akcje</th>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $e((string) $item['name']) ?></td>
                <td><?= $e((string) $item['category_name']) ?></td>
                <td><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $item['current_stock'])->toDisplayString()) ?></td>
                <td><?= $e((string) $item['unit_symbol']) ?></td>
                <td><?= $e((string) ($item['description'] ?? '')) ?></td>
                <td><?= ((int) $item['is_active'] === 1) ? 'Aktywny' : 'Nieaktywny' ?></td>
                <?php if ($currentUser !== null && ($currentUser->isAdmin() || $currentUser->isStorekeeper())): ?>
                    <td><a href="<?= $e($url('/products/' . (int) $item['id'] . '/edit')) ?>">Edytuj</a></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p>
        Strona <?= $page ?> z <?= $totalPages ?>
        <?php if ($page > 1): ?>
            | <a href="<?= $e($url('/products?q=' . urlencode($q) . '&category_id=' . $categoryId . '&status=' . urlencode($status) . '&page=' . ($page - 1))) ?>">Poprzednia</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            | <a href="<?= $e($url('/products?q=' . urlencode($q) . '&category_id=' . $categoryId . '&status=' . urlencode($status) . '&page=' . ($page + 1))) ?>">Następna</a>
        <?php endif; ?>
    </p>
</section>