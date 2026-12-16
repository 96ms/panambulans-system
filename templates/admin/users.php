<section class="page-section">
    <div class="page-header">
        <h2>Zarządzanie użytkownikami</h2>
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

    <?php if ($editUser !== null): ?>
        <div class="panel-card panel-card--narrow">
            <h3>Edycja konta: <?= $e((string) $editUser['username']) ?></h3>
            <form class="form-stack" method="post" action="<?= $e($url('/admin/users/' . (int) $editUser['id'] . '/update')) ?>">
                <?= $csrfField() ?>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="edit_username">Login *</label>
                        <input id="edit_username" name="username" type="text" value="<?= $e((string) $editUser['username']) ?>" placeholder="np. jan.kowalski" required>
                    </div>
                    <div class="form-field">
                        <label for="edit_email">Adres e-mail *</label>
                        <input id="edit_email" name="email" type="email" value="<?= $e((string) $editUser['email']) ?>" placeholder="jan.kowalski@domena.pl" required>
                    </div>
                    <div class="form-field">
                        <label for="edit_full_name">Imię i nazwisko *</label>
                        <input id="edit_full_name" name="full_name" type="text" value="<?= $e((string) $editUser['full_name']) ?>" placeholder="Imię i nazwisko" required>
                    </div>
                    <div class="form-field">
                        <label for="edit_role">Rola *</label>
                        <select id="edit_role" name="role" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= $e($role->value) ?>" <?= ((string) $editUser['role'] === $role->value) ? 'selected' : '' ?>>
                                    <?= $e($role->label()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <label class="check-field">
                    <input type="checkbox" name="is_active" value="1" <?= ((int) $editUser['is_active'] === 1) ? 'checked' : '' ?>>
                    Konto aktywne
                </label>
                <div class="form-actions">
                    <button class="btn-primary" type="submit">Zapisz zmiany</button>
                    <a class="btn-secondary" href="<?= $e($url('/admin/users')) ?>">Anuluj</a>
                </div>
            </form>
        </div>

        <div class="panel-card panel-card--narrow">
            <h4>Reset hasła (ustawienie hasła tymczasowego)</h4>
            <form class="form-stack" method="post" action="<?= $e($url('/admin/users/' . (int) $editUser['id'] . '/reset-password')) ?>">
                <?= $csrfField() ?>
                <div class="form-field">
                    <label for="temporary_password">Hasło tymczasowe (min. 12 znaków) *</label>
                    <div class="input-password-wrap">
                        <input id="temporary_password" name="temporary_password" type="password" placeholder="Minimum 12 znaków" required>
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Pokaż hasło" aria-pressed="false">
                            <img class="icon-show" src="<?= $e($url('/assets/icons/eye.svg')) ?>" alt="" width="20" height="20">
                            <img class="icon-hide" src="<?= $e($url('/assets/icons/eye-off.svg')) ?>" alt="" width="20" height="20">
                        </button>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn-danger" type="submit">Zresetuj hasło i wymuś zmianę</button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="panel-card panel-card--narrow">
            <h3>Nowe konto użytkownika</h3>
            <form class="form-stack" method="post" action="<?= $e($url('/admin/users')) ?>">
                <?= $csrfField() ?>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="username">Login *</label>
                        <input id="username" name="username" type="text" value="<?= $e((string) ($createInput['username'] ?? '')) ?>" placeholder="np. jan.kowalski" required>
                    </div>
                    <div class="form-field">
                        <label for="email">Adres e-mail *</label>
                        <input id="email" name="email" type="email" value="<?= $e((string) ($createInput['email'] ?? '')) ?>" placeholder="jan.kowalski@domena.pl" required>
                    </div>
                    <div class="form-field">
                        <label for="full_name">Imię i nazwisko *</label>
                        <input id="full_name" name="full_name" type="text" value="<?= $e((string) ($createInput['full_name'] ?? '')) ?>" placeholder="Imię i nazwisko" required>
                    </div>
                    <div class="form-field">
                        <label for="role">Rola *</label>
                        <select id="role" name="role" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= $e($role->value) ?>" <?= ((string) ($createInput['role'] ?? '') === $role->value) ? 'selected' : '' ?>>
                                    <?= $e($role->label()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-field">
                    <label for="password">Hasło początkowe (min. 12 znaków) *</label>
                    <div class="input-password-wrap">
                        <input id="password" name="password" type="password" placeholder="Minimum 12 znaków" required>
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Pokaż hasło" aria-pressed="false">
                            <img class="icon-show" src="<?= $e($url('/assets/icons/eye.svg')) ?>" alt="" width="20" height="20">
                            <img class="icon-hide" src="<?= $e($url('/assets/icons/eye-off.svg')) ?>" alt="" width="20" height="20">
                        </button>
                    </div>
                </div>
                <label class="check-field">
                    <input type="checkbox" name="must_change_password" value="1" <?= (($createInput['must_change_password'] ?? true) === true) ? 'checked' : '' ?>>
                    Wymuś zmianę hasła przy pierwszym logowaniu
                </label>
                <div class="form-actions">
                    <button class="btn-primary" type="submit">Utwórz konto</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="panel-card">
        <h3>Lista kont</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Login</th>
                    <th>Imię i nazwisko</th>
                    <th>Adres e-mail</th>
                    <th>Rola</th>
                    <th>Status</th>
                    <th>Wymagana zmiana hasła</th>
                    <th>Akcje</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $e((string) $u['username']) ?></td>
                        <td><?= $e((string) $u['full_name']) ?></td>
                        <td><?= $e((string) $u['email']) ?></td>
                        <td><?= $e(\App\Shared\Config\UserRole::from((string) $u['role'])->label()) ?></td>
                        <td>
                            <span class="status-badge <?= ((int) $u['is_active'] === 1) ? 'status-badge--active' : 'status-badge--inactive' ?>">
                                <?= ((int) $u['is_active'] === 1) ? 'Aktywne' : 'Nieaktywne' ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?= ((int) $u['must_change_password'] === 1) ? 'status-badge--warning' : '' ?>">
                                <?= ((int) $u['must_change_password'] === 1) ? 'Tak' : 'Nie' ?>
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="table-action-link" href="<?= $e($url('/admin/users?edit=' . (int) $u['id'])) ?>">Edytuj / Reset hasła</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>