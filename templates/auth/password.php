<section>
    <h2>Zmiana hasla</h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p>Wymagania -> min 12 znakow. Popularne i latwe hasla są nieakceptowalne</p>
    <form method="post" action="<?= $e($url('/account/password')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="current_password">Aktualne haslo *</label><br>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
        </p>
        <p>
            <label for="new_password">Nowe haslo *</label><br>
            <input id="new_password" name="new_password" type="password" required autocomplete="new-password">
        </p>
        <p>
            <label for="confirm_password">Powtorz nowe haslo *</label><br>
            <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password">
        </p>
        <p>
            <button type="submit">Zapisz nowe haslo</button>
        </p>
    </form>
</section>