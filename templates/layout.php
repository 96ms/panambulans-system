<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= $e($url('/assets/app.css')) ?>">
    <script src="<?= $e($url('/assets/app.js')) ?>" defer></script>
</head>
<body data-assets-url="<?= $e($url('/assets')) ?>">
    <a class="skip-link" href="#main-content">Przejdź do treści</a>
    <header class="site-header">
        <div class="top-bar">
            <div class="top-bar-inner">
                <div class="top-bar-start">
                    <?php if ($currentUser !== null): ?>
                        <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Otwórz menu nawigacji">
                            <img src="<?= $e($url('/assets/icons/menu.svg')) ?>" alt="" width="24" height="24">
                        </button>
                    <?php endif; ?>
                    <a class="top-bar-brand" href="<?= $e($url('/')) ?>">
                        <img class="top-bar-logo" src="<?= $e($url('/assets/images/logo.svg')) ?>" alt="<?= $e($appName) ?>" width="144" height="32">
                        <span class="sr-only"><?= $e($appName) ?></span>
                    </a>
                </div>
                <?php if ($currentUser !== null): ?>
                    <div class="user-menu" data-user-menu>
                        <button type="button" class="user-menu-trigger" data-user-menu-trigger aria-expanded="false" aria-controls="user-menu-panel">
                            <img src="<?= $e($url('/assets/icons/user.svg')) ?>" alt="" width="20" height="20">
                            <span class="user-menu-name"><?= $e($currentUser->fullName) ?></span>
                            <img class="user-menu-chevron" src="<?= $e($url('/assets/icons/chevron-down.svg')) ?>" alt="" width="16" height="16">
                        </button>
                        <div id="user-menu-panel" class="user-menu-panel" data-user-menu-panel hidden>
                            <div class="user-menu-header">
                                <div class="user-menu-avatar">
                                    <img src="<?= $e($url('/assets/icons/user.svg')) ?>" alt="" width="22" height="22">
                                </div>
                                <div class="user-menu-meta">
                                    <span class="sr-only">Zalogowano jako:</span>
                                    <div class="user-menu-fullname"><?= $e($currentUser->fullName) ?></div>
                                    <div class="user-menu-login"><?= $e($currentUser->username) ?></div>
                                    <div class="user-menu-role"><?= $e($currentUser->role->label()) ?></div>
                                </div>
                            </div>
                            <div class="user-menu-actions">
                                <a class="user-menu-link" href="<?= $e($url('/account/password')) ?>">Zmień hasło</a>
                                <form class="user-menu-logout-form" method="post" action="<?= $e($url('/logout')) ?>">
                                    <?= $csrfField() ?>
                                    <button class="user-menu-logout" type="submit">Wyloguj</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($currentUser !== null): ?>
            <div class="nav-backdrop" data-nav-backdrop hidden></div>
            <nav id="main-nav" class="sub-nav" data-nav-drawer aria-label="Nawigacja główna">
                <div class="sub-nav-mobile-head">
                    <span class="sub-nav-mobile-title">Nawigacja</span>
                    <button type="button" class="nav-close" data-nav-close aria-label="Zamknij menu">
                        <img src="<?= $e($url('/assets/icons/close.svg')) ?>" alt="" width="22" height="22">
                    </button>
                </div>
                <ul class="nav-list">
                    <li><a class="nav-link" href="<?= $e($url('/')) ?>">Pulpit</a></li>
                    <li><a class="nav-link" href="<?= $e($url('/products')) ?>">Magazyn główny</a></li>
                    <li><a class="nav-link" href="<?= $e($url('/issues')) ?>">Wydania do ambulansów</a></li>
                    <?php if ($currentUser->isAdmin() || $currentUser->isStorekeeper()): ?>
                        <li><a class="nav-link" href="<?= $e($url('/receipts')) ?>">Przyjęcia magazynowe</a></li>
                        <li><a class="nav-link" href="<?= $e($url('/inventory/history')) ?>">Historia magazynu</a></li>
                        <li><a class="nav-link" href="<?= $e($url('/reports')) ?>">Raporty</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser->isAdmin() || $currentUser->isCleaner()): ?>
                        <li><a class="nav-link" href="<?= $e($url('/cleaning')) ?>">Karty sprzątania</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser->isAdmin()): ?>
                        <li><a class="nav-link" href="<?= $e($url('/admin/users')) ?>">Użytkownicy</a></li>
                        <li><a class="nav-link" href="<?= $e($url('/admin/ambulances')) ?>">Ambulanse</a></li>
                        <li><a class="nav-link" href="<?= $e($url('/admin/dictionaries')) ?>">Słowniki</a></li>
                    <?php endif; ?>
                    <li><a class="nav-link" href="<?= $e($url('/account/password')) ?>">Zmiana hasła</a></li>
                </ul>
            </nav>
        <?php endif; ?>
    </header>
    <main id="main-content" class="page-main">
        <?php if ($flashSuccess !== null || $flashError !== null): ?>
            <div class="flash-stack">
                <?php if ($flashSuccess !== null): ?>
                    <div class="alert alert-success" role="status"><strong>Sukces:</strong> <?= $e($flashSuccess) ?></div>
                <?php endif; ?>
                <?php if ($flashError !== null): ?>
                    <div class="alert alert-error" role="alert"><strong>Błąd:</strong> <?= $e($flashError) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>