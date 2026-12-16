<section class="page-section">
    <div class="page-header">
        <h2>Magazyn główny: lista produktów</h2>
        <?php if ($currentUser !== null && ($currentUser->isAdmin() || $currentUser->isStorekeeper())): ?>
            <a class="btn-primary" href="<?= $e($url('/products/create')) ?>">Dodaj nowy produkt</a>
        <?php endif; ?>
    </div>

    <form class="filter-bar" method="get" action="<?= $e($url('/products')) ?>">
        <div class="filter-field">
            <label for="q">Szukaj</label>
            <input id="q" name="q" type="text" value="<?= $e($q) ?>" placeholder="Nazwa lub opis produktu">
        </div>
        <div class="filter-field">
            <label for="category_id">Kategoria</label>
            <select id="category_id" name="category_id">
                <option value="0">Wszystkie</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= ($categoryId === (int) $cat['id']) ? 'selected' : '' ?>>
                        <?= $e((string) $cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktywne</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Nieaktywne</option>
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Wszystkie</option>
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn-primary" type="submit">Filtruj</button>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Nazwa</th>
                <th>Kategoria</th>
                <th class="num">Stan bieżący</th>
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
                    <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $item['current_stock'])->toDisplayString()) ?></td>
                    <td><?= $e((string) $item['unit_symbol']) ?></td>
                    <td><?= $e((string) ($item['description'] ?? '')) ?></td>
                    <td>
                        <span class="status-badge <?= ((int) $item['is_active'] === 1) ? 'status-badge--active' : 'status-badge--inactive' ?>">
                            <?= ((int) $item['is_active'] === 1) ? 'Aktywny' : 'Nieaktywny' ?>
                        </span>
                    </td>
                    <?php if ($currentUser !== null && ($currentUser->isAdmin() || $currentUser->isStorekeeper())): ?>
                        <td>
                            <div class="table-actions">
                                <a class="table-action-link" href="<?= $e($url('/products/' . (int) $item['id'] . '/edit')) ?>">Edytuj</a>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav class="pagination" aria-label="Paginacja">
        <span class="pagination-info">Strona <?= $page ?> z <?= $totalPages ?></span>
        <div class="pagination-actions">
            <?php if ($page > 1): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/products?q=' . urlencode($q) . '&category_id=' . $categoryId . '&status=' . urlencode($status) . '&page=' . ($page - 1))) ?>">Poprzednia</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/products?q=' . urlencode($q) . '&category_id=' . $categoryId . '&status=' . urlencode($status) . '&page=' . ($page + 1))) ?>">Następna</a>
            <?php endif; ?>
        </div>
    </nav>
</section>