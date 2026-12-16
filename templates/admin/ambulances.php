<section>
    <h2>Lista pojazdów</h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($editAmbulance !== null): ?>
        <h3>Edycja pojazdu</h3>
        <form method="post" action="<?= $e($url('/admin/ambulances/' . (int) $editAmbulance['id'] . '/update')) ?>">
            <?= $csrfField() ?>
            <p>
                <label for="code">Nazwa / Kryptonim *</label><br>
                <input id="code" name="code" type="text" value="<?= $e((string) $editAmbulance['code']) ?>" required>
            </p>
            <p>
                <label for="registration_number">Numer rejestracyjny</label><br>
                <input id="registration_number" name="registration_number" type="text" value="<?= $e((string) ($editAmbulance['registration_number'] ?? '')) ?>">
            </p>
            <p>
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= ((int) $editAmbulance['is_active'] === 1) ? 'checked' : '' ?>>
                    Aktywny
                </label>
            </p>
            <p>
                <button type="submit">Zapisz</button>
                <a href="<?= $e($url('/admin/ambulances')) ?>">Anuluj</a>
            </p>
        </form>
    <?php else: ?>
        <h3>Dodaj ambulans</h3>
        <form method="post" action="<?= $e($url('/admin/ambulances')) ?>">
            <?= $csrfField() ?>
            <p>
                <label for="code">Nazwa / Kryptonim *</label><br>
                <input id="code" name="code" type="text" value="<?= $e((string) ($createInput['code'] ?? '')) ?>" required>
            </p>
            <p>
                <label for="registration_number">Numer rejestracyjny</label><br>
                <input id="registration_number" name="registration_number" type="text" value="<?= $e((string) ($createInput['registration_number'] ?? '')) ?>">
            </p>
            <p><button type="submit">Dodaj ambulans</button></p>
        </form>
    <?php endif; ?>

    <table>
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
                <td><?= $e((string) ($a['registration_number'] ?? '')) ?></td>
                <td><?= ((int) $a['is_active'] === 1) ? 'Aktywny' : 'Nieaktywny' ?></td>
                <td><a href="<?= $e($url('/admin/ambulances?edit=' . (int) $a['id'])) ?>">Edytuj</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>