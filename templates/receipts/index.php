<section class="page-section">
    <div class="page-header">
        <h2>Rejestr przyjęć magazynowych</h2>
    </div>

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
        <h3>Nowe przyjęcie lub korekta stanu</h3>
        <form class="form-stack" method="post" action="<?= $e($url('/receipts')) ?>">
            <?= $csrfField() ?>
            <div class="form-grid">
                <div class="form-field">
                    <label for="product_id">Produkt *</label>
                    <select id="product_id" name="product_id" required>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= ((int) ($formInput['product_id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                                <?= $e((string) $p['name']) ?> (stan: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $p['current_stock'])->toDisplayString()) ?> <?= $e((string) $p['unit_symbol']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="quantity">Ilość *</label>
                    <input id="quantity" name="quantity" type="text" placeholder="np. 10 lub 2.5" value="<?= $e((string) ($formInput['quantity'] ?? '')) ?>" required>
                </div>
                <div class="form-field">
                    <label for="received_at">Data i godzina *</label>
                    <input id="received_at" name="received_at" type="datetime-local" value="<?= $e($defaultDateTime) ?>" required>
                </div>
                <div class="form-field">
                    <label for="note">Uwagi / Nr dokumentu</label>
                    <input id="note" name="note" type="text" maxlength="500" placeholder="Numer dokumentu lub przyczyna korekty" value="<?= $e((string) ($formInput['note'] ?? '')) ?>">
                </div>
            </div>
            <label class="check-field">
                <input type="checkbox" name="is_correction" value="1" <?= (($formInput['is_correction'] ?? false) === true) ? 'checked' : '' ?>>
                Wpis korygujący (pozwala także na korektę ujemną przy podaniu przyczyny w uwagach)
            </label>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Zapisz przyjęcie</button>
            </div>
        </form>
    </div>

    <div class="panel-card">
        <h3>Ostatnie przyjęcia</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Data i godzina</th>
                    <th>Produkt</th>
                    <th class="num">Ilość</th>
                    <th>Typ</th>
                    <th>Wykonał</th>
                    <th>Uwagi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($receipts as $r): ?>
                    <tr>
                        <td class="nowrap"><?= $e((string) $r['received_at']) ?></td>
                        <td><?= $e((string) $r['product_name']) ?></td>
                        <td class="num"><?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $r['quantity'])->toDisplayString()) ?> <?= $e((string) $r['unit_symbol']) ?></td>
                        <td>
                            <span class="status-badge <?= ((int) $r['is_correction'] === 1) ? 'status-badge--warning' : 'status-badge--active' ?>">
                                <?= ((int) $r['is_correction'] === 1) ? 'Korekta' : 'Przyjęcie' ?>
                            </span>
                        </td>
                        <td><?= $e((string) $r['user_name']) ?></td>
                        <td><?= $e((string) ($r['note'] ?? '')) ?></td>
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
                <a class="btn-secondary btn-sm" href="<?= $e($url('/receipts?page=' . ($page - 1))) ?>">Poprzednia</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn-secondary btn-sm" href="<?= $e($url('/receipts?page=' . ($page + 1))) ?>">Następna</a>
            <?php endif; ?>
        </div>
    </nav>
</section>