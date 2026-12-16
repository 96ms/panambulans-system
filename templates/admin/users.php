<section>
    <h2>Zarządzanie użytkownikami</h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($editUser !== null): ?>
        <h3>Edycja konta: <?= $e((string) $editUser['username']) ?></h3>
        <form method="post" action="<?= $e($url('/admin/users/' . (int) $editUser['id'] . '/update')) ?>">
            <?= $csrfField() ?>
            <p>
                <label for="edit_username">Login *</label><br>
                <input id="edit_username" name="username" type="text" value="<?= $e((string) $editUser['username']) ?>" required>
            </p>
            <p>
                <label for="edit_email">Adres e-mail *</label><br>
                <input id="edit_email" name="email" type="email" value="<?= $e((string) $editUser['email']) ?>" required>
            </p>
            <p>
                <label for="edit_full_name">Imię i nazwisko *</label><br>
                <input id="edit_full_name" name="full_name" type="text" value="<?= $e((string) $editUser['full_name']) ?>" required>
            </p>
            <p>
                <label for="edit_role">Rola *</label><br>
                <select id="edit_role" name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $e($role->value) ?>" <?= ((string) $editUser['role'] === $role->value) ? 'selected' : '' ?>>
                            <?= $e($role->label()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= ((int) $editUser['is_active'] === 1) ? 'checked' : '' ?>>
                    Konto aktywne
                </label>
            </p>
            <p>
                <button type="submit">Zapisz zmiany</button>
                <a href="<?= $e($url('/admin/users')) ?>">Anuluj</a>
            </p>
        </form>

        <h4>Reset hasła (ustawienie hasła tymczasowego)</h4>
        <form method="post" action="<?= $e($url('/admin/users/' . (int) $editUser['id'] . '/reset-password')) ?>">
            <?= $csrfField() ?>
            <p>
                <label for="temporary_password">Hasło tymczasowe (min. 12 znaków) *</label><br>
                <input id="temporary_password" name="temporary_password" type="password" required>
            </p>
            <p><button type="submit">Zresetuj hasło i wymuś zmianę</button></p>
        </form>
    <?php else: ?>
        <h3>Nowe konto użytkownika</h3>
        <form method="post" action="<?= $e($url('/admin/users')) ?>">
            <?= $csrfField() ?>
            <p>
                <label for="username">Login *</label><br>
                <input id="username" name="username" type="text" value="<?= $e((string) ($createInput['username'] ?? '')) ?>" required>
            </p>
            <p>
                <label for="email">Adres e-mail *</label><br>
                <input id="email" name="email" type="email" value="<?= $e((string) ($createInput['email'] ?? '')) ?>" required>
            </p>
            <p>
                <label for="full_name">Imię i nazwisko *</label><br>
                <input id="full_name" name="full_name" type="text" value="<?= $e((string) ($createInput['full_name'] ?? '')) ?>" required>
            </p>
            <p>
                <label for="role">Rola *</label><br>
                <select id="role" name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= $e($role->value) ?>" <?= ((string) ($createInput['role'] ?? '') === $role->value) ? 'selected' : '' ?>>
                            <?= $e($role->label()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p>
                <label for="password">Hasło początkowe (min. 12 znaków) *</label><br>
                <input id="password" name="password" type="password" required>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="must_change_password" value="1" <?= (($createInput['must_change_password'] ?? true) === true) ? 'checked' : '' ?>>
                    Wymuś zmianę hasła przy pierwszym logowaniu
                </label>
            </p>
            <p><button type="submit">Utwórz konto</button></p>
        </form>
    <?php endif; ?>

    <h3>Lista kont</h3>
    <table>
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
                <td><?= ((int) $u['is_active'] === 1) ? 'Aktywne' : 'Nieaktywne' ?></td>
                <td><?= ((int) $u['must_change_password'] === 1) ? 'Tak' : 'Nie' ?></td>
                <td><a href="<?= $e($url('/admin/users?edit=' . (int) $u['id'])) ?>">Edytuj / Reset hasła</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>