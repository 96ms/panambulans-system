<div class="login-shell">
    <div class="login-brand-panel">
        <div class="login-brand-content">
            <img class="login-logo" src="<?= $e($url('/assets/images/logo.svg')) ?>" alt="Panambulans" width="240" height="72">
            <p class="login-system-name">Internetowy System Ewidencji</p>
            <img class="login-mockup" src="<?= $e($url('/assets/images/mockup.png')) ?>" alt="Podgląd systemu na laptopie i telefonie" width="540" height="360">
        </div>
    </div>
    <section class="login-form-panel" aria-labelledby="login-heading">
        <div class="login-card">
            <h2 id="login-heading" class="login-title">Zaloguj się do panelu ISE</h2>
            <?php if ($error !== null): ?>
                <div class="alert alert-error" role="alert"><strong><?= $e($error) ?></strong></div>
            <?php endif; ?>
            <form class="login-form" method="post" action="<?= $e($url('/login')) ?>">
                <?= $csrfField() ?>
                <div class="form-field">
                    <label for="identifier">Login lub adres e-mail *</label>
                    <input id="identifier" name="identifier" type="text" value="<?= $e($identifier) ?>" placeholder="Wpisz login lub adres e-mail" required autocomplete="username">
                </div>
                <div class="form-field">
                    <label for="password">Hasło *</label>
                    <div class="input-password-wrap">
                        <input id="password" name="password" type="password" placeholder="Wpisz hasło" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Pokaż hasło" aria-pressed="false">
                            <img class="icon-show" src="<?= $e($url('/assets/icons/eye.svg')) ?>" alt="" width="20" height="20">
                            <img class="icon-hide" src="<?= $e($url('/assets/icons/eye-off.svg')) ?>" alt="" width="20" height="20">
                        </button>
                    </div>
                </div>
                <button class="btn-primary btn-block" type="submit">Zaloguj się</button>
            </form>
        </div>
    </section>
</div>