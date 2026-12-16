<section class="page-section">
    <div class="page-header">
        <h2>Lista pojazdów</h2>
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

    <?php if ($editAmbulance !== null): ?>
        <div class="panel-card panel-card--narrow">
            <h3>Edycja pojazdu</h3>
            <form class="form-stack" method="post" action="<?= $e($url('/admin/ambulances/' . (int) $editAmbulance['id'] . '/update')) ?>">
                <?= $csrfField() ?>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="code">Nazwa / Kryptonim *</label>
                        <input id="code" name="code" type="text" value="<?= $e((string) $editAmbulance['code']) ?>" placeholder="np. Ambulans S-01" required>
                    </div>
                    <div class="form-field">
                        <label for="registration_number">Numer rejestracyjny</label>
                        <input id="registration_number" name="registration_number" type="text" value="<?= $e((string) ($editAmbulance['registration_number'] ?? '')) ?>" placeholder="np. WX 1234A">
                    </div>
                </div>
                <label class="check-field">
                    <input type="checkbox" name="is_active" value="1" <?= ((int) $editAmbulance['is_active'] === 1) ? 'checked' : '' ?>>
                    Aktywny
                </label>
                <div class="form-actions">
                    <button class="btn-primary" type="submit">Zapisz</button>
                    <a class="btn-secondary" href="<?= $e($url('/admin/ambulances')) ?>">Anuluj</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="panel-card panel-card--narrow">
            <h3>Dodaj ambulans</h3>
            <form class="form-stack" method="post" action="<?= $e($url('/admin/ambulances')) ?>">
                <?= $csrfField() ?>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="code">Nazwa / Kryptonim *</label>
                        <input id="code" name="code" type="text" value="<?= $e((string) ($createInput['code'] ?? '')) ?>" placeholder="np. Ambulans S-01" required>
                    </div>
                    <div class="form-field">
                        <label for="registration_number">Numer rejestracyjny</label>
                        <input id="registration_number" name="registration_number" type="text" value="<?= $e((string) ($createInput['registration_number'] ?? '')) ?>" placeholder="np. WX 1234A">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-primary" type="submit">Dodaj ambulans</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
            <tr>
                <th>Nazwa / Kryptonim</th>
                <th>Numer rejestracyjny</th>
                <th>Status</th>
                <th>Akcje</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($ambulances as $a): ?>
                <tr>
                    <td><?= $e((string) $a['code']) ?></td>
                    <td>
                        <span class="eu-plate-cell" data-plate="<?= $e((string) ($a['registration_number'] ?? '')) ?>">
                            <span class="eu-plate"><span class="eu-plate-strip">PL</span><span class="eu-plate-code"><?= $e((string) ($a['registration_number'] ?? '')) ?></span></span>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge <?= ((int) $a['is_active'] === 1) ? 'status-badge--active' : 'status-badge--inactive' ?>">
                            <?= ((int) $a['is_active'] === 1) ? 'Aktywny' : 'Nieaktywny' ?>
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <a class="table-action-link" href="<?= $e($url('/admin/ambulances?edit=' . (int) $a['id'])) ?>">Edytuj</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>