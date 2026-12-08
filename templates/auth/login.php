<section>
    <h2>Logowanie do systemu</h2>
    <?php if ($error !== null): ?>
        <p><strong><?= $e($error) ?></strong></p>
    <?php endif; ?>
    <form method="post" action="<?= $e($url('/login')) ?>">
        <?= $csrfField() ?>
        <p>
            <label for="identifier">Login lub adres email *</label><br>
            <input id="identifier" name="identifier" type="text" value="<?= $e($identifier) ?>" required autocomplete="username">
        </p>
        <p>
            <label for="password">Haslo (req)</label><br>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </p>
        <p>
            <button type="submit">Zaloguj sie</button>
        </p>
    </form>
</section>