<section class="page-section">
    <div class="page-header">
        <h2>Edycja wydania #<?= (int) $issue['id'] ?></h2>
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

    <?php
        $dtValue = str_replace(' ', 'T', substr((string) $issue['issued_at'], 0, 16));
        $rawQty = (string) $issue['quantity'];
        try {
            $qtyDisplay = \App\Shared\Value\Quantity::fromDatabaseValue($rawQty)->toDisplayString();
        } catch (\InvalidArgumentException) {
            $qtyDisplay = $rawQty;
        }
    ?>
    <div class="panel-card panel-card--narrow">
        <form class="form-stack" method="post" action="<?= $e($url('/issues/' . (int) $issue['id'] . '/edit')) ?>">
            <?= $csrfField() ?>
            <div class="form-field">
                <label for="ambulance_id">Ambulans *</label>
                <select id="ambulance_id" name="ambulance_id" required data-vehicle-select>
                    <?php foreach ($ambulances as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" data-reg="<?= $e((string) ($a['registration_number'] ?? '')) ?>" <?= ((int) $issue['ambulance_id'] === (int) $a['id']) ? 'selected' : '' ?>>
                            <?= $e((string) $a['code']) ?><?= ((int) ($a['is_active'] ?? 1) === 0) ? ' (nieaktywny)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="product_id">Produkt *</label>
                <select id="product_id" name="product_id" required>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= ((int) $issue['product_id'] === (int) $p['id']) ? 'selected' : '' ?>>
                            <?= $e((string) $p['name']) ?> (dostępne: <?= $e(\App\Shared\Value\Quantity::fromDatabaseValue((string) $p['current_stock'])->toDisplayString()) ?> <?= $e((string) $p['unit_symbol']) ?>)<?= ((int) ($p['is_active'] ?? 1) === 0) ? ' (nieaktywny)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-field">
                    <label for="quantity">Ilość *</label>
                    <input id="quantity" name="quantity" type="text" value="<?= $e($qtyDisplay) ?>" placeholder="np. 2 lub 0.5" required>
                </div>
                <div class="form-field">
                    <label for="issued_at">Data i godzina *</label>
                    <input id="issued_at" name="issued_at" type="datetime-local" value="<?= $e($dtValue) ?>" required>
                </div>
            </div>
            <div class="form-field">
                <label for="reason">Powód korekty (opcjonalnie)</label>
                <input id="reason" name="reason" type="text" maxlength="500" placeholder="Krótki opis przyczyny korekty" value="<?= $e((string) ($issue['reason'] ?? '')) ?>">
            </div>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Zapisz korektę wydania</button>
                <a class="btn-secondary" href="<?= $e($url('/issues')) ?>">Powrót</a>
            </div>
        </form>
    </div>

    <?php if ((int) $issue['is_cancelled'] === 0): ?>
        <div class="panel-card panel-card--narrow panel-card--danger">
            <h3>Anulowanie wydania (pełny zwrot do magazynu)</h3>
            <form class="form-stack" method="post" action="<?= $e($url('/issues/' . (int) $issue['id'] . '/cancel')) ?>">
                <?= $csrfField() ?>
                <div class="form-field">
                    <label for="cancel_reason">Powód anulowania</label>
                    <input id="cancel_reason" name="reason" type="text" maxlength="500" placeholder="Podaj powód anulowania wydania">
                </div>
                <div class="form-actions">
                    <button class="btn-danger" type="submit">Anuluj wydanie i zwróć stan</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</section>