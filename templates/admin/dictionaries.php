<section>
    <h2>Słowniki systemowe</h2>

    <h3>Kategorie produktów</h3>
    <form method="post" action="<?= $e($url('/admin/dictionaries/categories')) ?>">
        <?= $csrfField() ?>
        <label for="cat_name">Nowa kategoria *</label>
        <input id="cat_name" name="name" type="text" required>
        <button type="submit">Dodaj</button>
    </form>
    <table>
        <thead><tr><th>Nazwa</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <form method="post" action="<?= $e($url('/admin/dictionaries/categories/' . (int) $cat['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                    <td><input name="name" type="text" value="<?= $e((string) $cat['name']) ?>" required></td>
                    <td><input name="is_active" type="checkbox" value="1" <?= ((int) $cat['is_active'] === 1) ? 'checked' : '' ?>></td>
                    <td><button type="submit">Zapisz</button></td>
                </form>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Jednostki miary</h3>
    <form method="post" action="<?= $e($url('/admin/dictionaries/units')) ?>">
        <?= $csrfField() ?>
        <label for="unit_name">Nazwa (req)</label>
        <input id="unit_name" name="name" type="text" required>
        <label for="unit_symbol">Symbol (req)</label>
        <input id="unit_symbol" name="symbol" type="text" required>
        <button type="submit">Dodaj</button>
    </form>
    <table>
        <thead><tr><th>Nazwa</th><th>Symbol</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
        <tbody>
        <?php foreach ($units as $unit): ?>
            <tr>
                <form method="post" action="<?= $e($url('/admin/dictionaries/units/' . (int) $unit['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                    <td><input name="name" type="text" value="<?= $e((string) $unit['name']) ?>" required></td>
                    <td><input name="symbol" type="text" value="<?= $e((string) $unit['symbol']) ?>" required></td>
                    <td><input name="is_active" type="checkbox" value="1" <?= ((int) $unit['is_active'] === 1) ? 'checked' : '' ?>></td>
                    <td><button type="submit">Zapisz</button></td>
                </form>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Sekcje listy kontrolnej sprzatania</h3>
    <form method="post" action="<?= $e($url('/admin/dictionaries/sections')) ?>">
        <?= $csrfField() ?>
        <label for="sec_name">Nazwa sekcji (req)</label>
        <input id="sec_name" name="name" type="text" required>
        <label for="sec_desc">Opis</label>
        <input id="sec_desc" name="description" type="text">
        <label for="sec_sort">Kolejnosc</label>
        <input id="sec_sort" name="sort_order" type="number" value="100" min="1">
        <label><input type="checkbox" name="is_required" value="1" checked> Sekcja wymagana</label>
        <button type="submit">Dodaj</button>
    </form>
    <table>
        <thead><tr><th>Nazwa</th><th>Opis</th><th>Kolejnosc</th><th>Wymagana</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
        <tbody>
        <?php foreach ($sections as $sec): ?>
            <tr>
                <form method="post" action="<?= $e($url('/admin/dictionaries/sections/' . (int) $sec['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                    <td><input name="name" type="text" value="<?= $e((string) $sec['name']) ?>" required></td>
                    <td><input name="description" type="text" value="<?= $e((string) ($sec['description'] ?? '')) ?>"></td>
                    <td><input name="sort_order" type="number" value="<?= (int) $sec['sort_order'] ?>" min="1"></td>
                    <td><input name="is_required" type="checkbox" value="1" <?= ((int) $sec['is_required'] === 1) ? 'checked' : '' ?>></td>
                    <td><input name="is_active" type="checkbox" value="1" <?= ((int) $sec['is_active'] === 1) ? 'checked' : '' ?>></td>
                    <td><button type="submit">Zapisz</button></td>
                </form>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Czynnosci listy kontrolnej sprzatania</h3>
    <form method="post" action="<?= $e($url('/admin/dictionaries/tasks')) ?>">
        <?= $csrfField() ?>
        <label for="task_sec">Sekcja (req)</label>
        <select id="task_sec" name="section_id" required>
            <?php foreach ($sections as $sec): ?>
                <option value="<?= (int) $sec['id'] ?>"><?= $e((string) $sec['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="task_name">Nazwa czynności (req)</label>
        <input id="task_name" name="name" type="text" required>
        <label for="task_sort">Kolejnsc</label>
        <input id="task_sort" name="sort_order" type="number" value="100" min="1">
        <label><input type="checkbox" name="is_periodic" value="1"> &lt;&lt; Okresowa (raz w mies. / w razie koniecznoscci)</label>
        <button type="submit">Dodaj</button>
    </form>
    <table>
        <thead><tr><th>Sekcja</th><th>Czynność</th><th>Kolejnosc</th><th>Okresowa (&lt;&lt;)</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
        <tbody>
        <?php foreach ($tasks as $t): ?>
            <tr>
                <form method="post" action="<?= $e($url('/admin/dictionaries/tasks/' . (int) $t['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                    <td>
                        <select name="section_id" required>
                            <?php foreach ($sections as $sec): ?>
                                <option value="<?= (int) $sec['id'] ?>" <?= ((int) $t['section_id'] === (int) $sec['id']) ? 'selected' : '' ?>>
                                    <?= $e((string) $sec['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input name="name" type="text" value="<?= $e((string) $t['name']) ?>" required></td>
                    <td><input name="sort_order" type="number" value="<?= (int) $t['sort_order'] ?>" min="1"></td>
                    <td><input name="is_periodic" type="checkbox" value="1" <?= ((int) $t['is_periodic'] === 1) ? 'checked' : '' ?>></td>
                    <td><input name="is_active" type="checkbox" value="1" <?= ((int) $t['is_active'] === 1) ? 'checked' : '' ?>></td>
                    <td><button type="submit">Zapisz</button></td>
                </form>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>