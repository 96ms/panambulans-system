<section>
    <h2>Zmiana hasła</h2>
    <?php if ($errors !== []): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= $e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p>Wymagania: minimum 12 znaków. Popularne, łatwe do odgadnięcia hasła oraz frazy zawierające dane użytkownika są niedozwolone.</p>
    <form method="post" action="<?= $e($url('/account/password')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="current_password">Aktualne hasło *</label><br>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
        </p>
        <p>
            <label for="new_password">Nowe hasło *</label><br>
            <input id="new_password" name="new_password" type="password" required autocomplete="new-password">
        </p>
        <p>
            <label for="confirm_password">Powtórz nowe hasło *</label><br>
            <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password">
        </p>
        <p>
            <button type="submit">Zapisz nowe hasło</button>
        </p>
    </form>
</section>