<section class="page-section">
    <div class="page-header">
        <h2>Wydania do ambulansów</h2>
    </div>
    <p class="notice-banner">Wydanie oznacza ilość przekazaną z magazynu głównego do wybranego ambulansu i nie jest równoznaczne z faktycznym zużyciem.</p>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="panel-card">
        <h3>Nowe wydanie do ambulansu</h3>
        <form class="form-stack" method="post" action="<?= $e($url('/issues')) ?>">
            <?= $csrfField() ?>
            <div class="form-grid">
                <div class="form-field">
                    <label for="ambulance_id">Ambulans *</label>
                    <select id="ambulance_id" name="ambulance_id" required data-vehicle-select>
                        <?php foreach ($ambulances as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" data-reg="<?= $e((string) ($a['registration_number'] ?? '')) ?>" <?= ((int) ($formInput['ambulance_id'] ?? 0) === (int) $a['id']) ? 'selected' : '' ?>>
                                <?= $e((string) $a['code']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="product_id">Produkt *</label>
                    <select id="product_id" name="product_id" required>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= ((int) ($formInput['product_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                                <?= $e((string) $p['name']) ?> (dostępne: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $p['current_stock'])->toDisplayString()) ?> <?= $e((string) $p['unit_symbol']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="quantity">Ilość *</label>
                    <input id="quantity" name="quantity" type="text" placeholder="np. 2 lub 0.5" value="<?= $e((string) ($formInput['quantity'] ?? '')) ?>" required>
                </div>
                <div class="form-field">
                    <label for="issued_at">Data i godzina wydania *</label>
                    <input id="issued_at" name="issued_at" type="datetime-local" value="<?= $e($defaultDateTime) ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Zarejestruj wydanie</button>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h3>Rejestr wydań</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Data i godzina</th>
                    <th>Ambulans</th>
                    <th>Produkt</th>
                    <th class="num">Ilość</th>
                    <th>Pracownik</th>
                    <th>Status</th>
                    <th>Akcje</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($issues as $i): ?>
                    <?php $canEdit = $currentUser !== null && ($currentUser->isAdmin() || (int) $i['user_id'] === $currentUser->id); ?>
                    <tr>
                        <td class="nowrap">#<?= (int) $i['id'] ?></td>
                        <td class="nowrap"><?= $e((string) $i['issued_at']) ?></td>
                        <td><?= $e((string) $i['ambulance_code']) ?></td>
                        <td><?= $e((string) $i['product_name']) ?></td>
                        <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $i['quantity'])->toDisplayString()) ?> <?= $e((string) $i['unit_symbol']) ?></td>
                        <td><?= $e((string) $i['user_name']) ?></td>
                        <td>
                            <span class="status-badge <?= ((int) $i['is_cancelled'] === 1) ? 'status-badge--inactive' : 'status-badge--active' ?>">
                                <?= ((int) $i['is_cancelled'] === 1) ? 'Anulowane' : 'Aktywne' ?>
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="table-action-link" href="<?= $e($url('/issues/' . (int) $i['id'] . '/audit')) ?>">Historia zmian</a>
                                <?php if ($canEdit && (int) $i['is_cancelled'] === 0): ?>
                                    <a class="table-action-link" href="<?= $e($url('/issues/' . (int) $i['id'] . '/edit')) ?>">Edytuj</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <nav class="pagination" aria-label="Paginacja">
        <span class="pagination-info">Strona <?= $page ?> z <?= $totalPages ?></span>
        <div class="pagination-actions">
            <?php if ($page > 1): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/issues?page=' . ($page - 1))) ?>">Poprzednia</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/issues?page=' . ($page + 1))) ?>">Następna</a>
            <?php endif; ?>
        </div>
    </nav>
</section>