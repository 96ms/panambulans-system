<section class="page-section">
    <div class="page-header">
        <h2>Zmiana hasła</h2>
    </div>
    <div class="panel-card panel-card--narrow">
        <?php if ($errors !== []): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <p class="form-hint">Wymagania: minimum 12 znaków. Popularne, łatwe do odgadnięcia hasła oraz frazy zawierające dane użytkownika są niedozwolone.</p>
        <form class="form-stack" method="post" action="<?= $e($url('/account/password')) ?>">
            <?= $csrfField() ?>
            <div class="form-field">
                <label for="current_password">Aktualne hasło *</label>
                <div class="input-password-wrap">
                    <input id="current_password" name="current_password" type="password" placeholder="Wpisz aktualne hasło" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Pokaż hasło" aria-pressed="false">
                        <img class="icon-show" src="<?= $e($url('/assets/icons/eye.svg')) ?>" alt="" width="20" height="20">
                        <img class="icon-hide" src="<?= $e($url('/assets/icons/eye-off.svg')) ?>" alt="" width="20" height="20">
                    </button>
                </div>
            </div>
            <div class="form-field">
                <label for="new_password">Nowe hasło *</label>
                <div class="input-password-wrap">
                    <input id="new_password" name="new_password" type="password" placeholder="Minimum 12 znaków" required autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Pokaż hasło" aria-pressed="false">
                        <img class="icon-show" src="<?= $e($url('/assets/icons/eye.svg')) ?>" alt="" width="20" height="20">
                        <img class="icon-hide" src="<?= $e($url('/assets/icons/eye-off.svg')) ?>" alt="" width="20" height="20">
                    </button>
                </div>
            </div>
            <div class="form-field">
                <label for="confirm_password">Powtórz nowe hasło *</label>
                <div class="input-password-wrap">
                    <input id="confirm_password" name="confirm_password" type="password" placeholder="Powtórz nowe hasło" required autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Pokaż hasło" aria-pressed="false">
                        <img class="icon-show" src="<?= $e($url('/assets/icons/eye.svg')) ?>" alt="" width="20" height="20">
                        <img class="icon-hide" src="<?= $e($url('/assets/icons/eye-off.svg')) ?>" alt="" width="20" height="20">
                    </button>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn-primary" type="submit">Zapisz nowe hasło</button>
            </div>
        </form>
    </div>
</section>