<section class="page-section">
    <div class="page-header">
        <h2>Słowniki systemowe</h2>
    </div>

    <div class="panel-card">
        <h3>Kategorie produktów</h3>
        <form class="filter-bar" method="post" action="<?= $e($url('/admin/dictionaries/categories')) ?>">
            <?= $csrfField() ?>
            <div class="filter-field">
                <label for="cat_name">Nowa kategoria *</label>
                <input id="cat_name" name="name" type="text" placeholder="Wpisz nazwę kategorii" required>
            </div>
            <div class="filter-actions">
                <button class="btn-primary" type="submit">Dodaj</button>
            </div>
        </form>
        <div class="dictionary-forms">
            <?php foreach ($categories as $cat): ?>
                <form id="cat-form-<?= (int) $cat['id'] ?>" method="post" action="<?= $e($url('/admin/dictionaries/categories/' . (int) $cat['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                </form>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="data-table data-table--editable">
                <thead><tr><th>Nazwa</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <?php $formId = 'cat-form-' . (int) $cat['id']; ?>
                    <tr>
                        <td><input form="<?= $formId ?>" name="name" type="text" value="<?= $e((string) $cat['name']) ?>" aria-label="Nazwa kategorii" required></td>
                        <td><input form="<?= $formId ?>" name="is_active" type="checkbox" value="1" aria-label="Aktywna" <?= ((int) $cat['is_active'] === 1) ? 'checked' : '' ?>></td>
                        <td><button class="btn-secondary btn-sm" form="<?= $formId ?>" type="submit">Zapisz</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <h3>Jednostki miary</h3>
        <form class="filter-bar" method="post" action="<?= $e($url('/admin/dictionaries/units')) ?>">
            <?= $csrfField() ?>
            <div class="filter-field">
                <label for="unit_name">Nazwa *</label>
                <input id="unit_name" name="name" type="text" placeholder="np. Sztuka" required>
            </div>
            <div class="filter-field">
                <label for="unit_symbol">Symbol *</label>
                <input id="unit_symbol" name="symbol" type="text" placeholder="np. szt." required>
            </div>
            <div class="filter-actions">
                <button class="btn-primary" type="submit">Dodaj</button>
            </div>
        </form>
        <div class="dictionary-forms">
            <?php foreach ($units as $unit): ?>
                <form id="unit-form-<?= (int) $unit['id'] ?>" method="post" action="<?= $e($url('/admin/dictionaries/units/' . (int) $unit['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                </form>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="data-table data-table--editable">
                <thead><tr><th>Nazwa</th><th>Symbol</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
                <tbody>
                <?php foreach ($units as $unit): ?>
                    <?php $formId = 'unit-form-' . (int) $unit['id']; ?>
                    <tr>
                        <td><input form="<?= $formId ?>" name="name" type="text" value="<?= $e((string) $unit['name']) ?>" aria-label="Nazwa jednostki" required></td>
                        <td><input form="<?= $formId ?>" name="symbol" type="text" value="<?= $e((string) $unit['symbol']) ?>" aria-label="Symbol jednostki" required></td>
                        <td><input form="<?= $formId ?>" name="is_active" type="checkbox" value="1" aria-label="Aktywna" <?= ((int) $unit['is_active'] === 1) ? 'checked' : '' ?>></td>
                        <td><button class="btn-secondary btn-sm" form="<?= $formId ?>" type="submit">Zapisz</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <h3>Sekcje listy kontrolnej sprzątania</h3>
        <form class="filter-bar" method="post" action="<?= $e($url('/admin/dictionaries/sections')) ?>">
            <?= $csrfField() ?>
            <div class="filter-field">
                <label for="sec_name">Nazwa sekcji *</label>
                <input id="sec_name" name="name" type="text" placeholder="Nazwa sekcji" required>
            </div>
            <div class="filter-field">
                <label for="sec_desc">Opis</label>
                <input id="sec_desc" name="description" type="text" placeholder="Opcjonalny opis sekcji">
            </div>
            <div class="filter-field">
                <label for="sec_sort">Kolejność</label>
                <input id="sec_sort" name="sort_order" type="number" value="100" min="1" max="999999">
            </div>
            <label class="check-field"><input type="checkbox" name="is_required" value="1" checked> Sekcja wymagana</label>
            <div class="filter-actions">
                <button class="btn-primary" type="submit">Dodaj</button>
            </div>
        </form>
        <div class="dictionary-forms">
            <?php foreach ($sections as $sec): ?>
                <form id="sec-form-<?= (int) $sec['id'] ?>" method="post" action="<?= $e($url('/admin/dictionaries/sections/' . (int) $sec['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                </form>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="data-table data-table--editable">
                <thead><tr><th>Nazwa</th><th>Opis</th><th>Kolejność</th><th>Wymagana</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
                <tbody>
                <?php foreach ($sections as $sec): ?>
                    <?php $formId = 'sec-form-' . (int) $sec['id']; ?>
                    <tr>
                        <td><input form="<?= $formId ?>" name="name" type="text" value="<?= $e((string) $sec['name']) ?>" aria-label="Nazwa sekcji" required></td>
                        <td><input form="<?= $formId ?>" name="description" type="text" value="<?= $e((string) ($sec['description'] ?? '')) ?>" aria-label="Opis sekcji"></td>
                        <td><input form="<?= $formId ?>" name="sort_order" type="number" value="<?= (int) $sec['sort_order'] ?>" min="1" max="999999" aria-label="Kolejność"></td>
                        <td><input form="<?= $formId ?>" name="is_required" type="checkbox" value="1" aria-label="Sekcja wymagana" <?= ((int) $sec['is_required'] === 1) ? 'checked' : '' ?>></td>
                        <td><input form="<?= $formId ?>" name="is_active" type="checkbox" value="1" aria-label="Aktywna" <?= ((int) $sec['is_active'] === 1) ? 'checked' : '' ?>></td>
                        <td><button class="btn-secondary btn-sm" form="<?= $formId ?>" type="submit">Zapisz</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <h3>Czynności listy kontrolnej sprzątania</h3>
        <form class="filter-bar" method="post" action="<?= $e($url('/admin/dictionaries/tasks')) ?>">
            <?= $csrfField() ?>
            <div class="filter-field">
                <label for="task_sec">Sekcja *</label>
                <select id="task_sec" name="section_id" required>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= (int) $sec['id'] ?>">
                            <?= $e((string) $sec['name']) ?><?= ((int) ($sec['is_active'] ?? 1) === 0) ? ' (nieaktywna)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="task_name">Nazwa czynności *</label>
                <input id="task_name" name="name" type="text" placeholder="Nazwa czynności" required>
            </div>
            <div class="filter-field">
                <label for="task_sort">Kolejność</label>
                <input id="task_sort" name="sort_order" type="number" value="100" min="1" max="999999">
            </div>
            <label class="check-field"><input type="checkbox" name="is_periodic" value="1"> &lt;&lt; Okresowa (raz w mies. / w razie konieczności)</label>
            <div class="filter-actions">
                <button class="btn-primary" type="submit">Dodaj</button>
            </div>
        </form>
        <div class="dictionary-forms">
            <?php foreach ($tasks as $t): ?>
                <form id="task-form-<?= (int) $t['id'] ?>" method="post" action="<?= $e($url('/admin/dictionaries/tasks/' . (int) $t['id'] . '/update')) ?>">
                    <?= $csrfField() ?>
                </form>
            <?php endforeach; ?>
        </div>
        <div class="table-wrap">
            <table class="data-table data-table--editable">
                <thead><tr><th>Sekcja</th><th>Czynność</th><th>Kolejność</th><th>Okresowa (&lt;&lt;)</th><th>Aktywna</th><th>Zapisz</th></tr></thead>
                <tbody>
                <?php foreach ($tasks as $t): ?>
                    <?php $formId = 'task-form-' . (int) $t['id']; ?>
                    <tr>
                        <td>
                            <select form="<?= $formId ?>" name="section_id" aria-label="Sekcja" required>
                                <?php foreach ($sections as $sec): ?>
                                    <option value="<?= (int) $sec['id'] ?>" <?= ((int) $t['section_id'] === (int) $sec['id']) ? 'selected' : '' ?>>
                                        <?= $e((string) $sec['name']) ?><?= ((int) ($sec['is_active'] ?? 1) === 0) ? ' (nieaktywna)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input form="<?= $formId ?>" name="name" type="text" value="<?= $e((string) $t['name']) ?>" aria-label="Nazwa czynności" required></td>
                        <td><input form="<?= $formId ?>" name="sort_order" type="number" value="<?= (int) $t['sort_order'] ?>" min="1" max="999999" aria-label="Kolejność"></td>
                        <td><input form="<?= $formId ?>" name="is_periodic" type="checkbox" value="1" aria-label="Okresowa" <?= ((int) $t['is_periodic'] === 1) ? 'checked' : '' ?>></td>
                        <td><input form="<?= $formId ?>" name="is_active" type="checkbox" value="1" aria-label="Aktywna" <?= ((int) $t['is_active'] === 1) ? 'checked' : '' ?>></td>
                        <td><button class="btn-secondary btn-sm" form="<?= $formId ?>" type="submit">Zapisz</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>