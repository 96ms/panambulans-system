<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= $e($url('/assets/app.css')) ?>">
    <script src="<?= $e($url('/assets/app.js')) ?>" defer></script>
</head>
<body>
    <header>
        <h1><?= $e($appName) ?></h1>
        <?php if ($currentUser !== null): ?>
            <p>
                zalogowales sie jako: <strong><?= $e($currentUser->fullName) ?></strong>
                (<?= $e($currentUser->username) ?>, <?= $e($currentUser->role->label()) ?>)
            </p>
            <nav>
                <ul>
                    <li><a href="<?= $e($url('/')) ?>">Pulpit</a></li>
                    <li><a href="<?= $e($url('/products')) ?>">Magazyn główny</a></li>
                    <li><a href="<?= $e($url('/issues')) ?>">Wydania do ambulansów</a></li>
                    <?php if ($currentUser->isAdmin() || $currentUser->isStorekeeper()): ?>
                        <li><a href="<?= $e($url('/receipts')) ?>">Przyjecia magazynowe</a></li>
                        <li><a href="<?= $e($url('/inventory/history')) ?>">Historia magazynu</a></li>
                        <li><a href="<?= $e($url('/reports')) ?>">Raporty</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser->isAdmin() || $currentUser->isCleaner()): ?>
                        <li><a href="<?= $e($url('/cleaning')) ?>">Karty sprzątania</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser->isAdmin()): ?>
                        <li><a href="<?= $e($url('/admin/users')) ?>">Uzytkownicy</a></li>
                        <li><a href="<?= $e($url('/admin/ambulances')) ?>">Ambulanse</a></li>
                        <li><a href="<?= $e($url('/admin/dictionaries')) ?>">Slowniki</a></li>
                    <?php endif; ?>
                    <li><a href="<?= $e($url('/account/password')) ?>">Zmiana hasla</a></li>
                </ul>
                <form method="post" action="<?= $e($url('/logout')) ?>">
                    <?= $csrfField() ?>
                    <button type="submit">Wyloguj</button>
                </form>
            </nav>
        <?php endif; ?>
    </header>
    <main>
        <?php if ($flashSuccess !== null): ?>
            <div><strong>OK</strong> <?= $e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== null): ?>
            <div><strong>Nah:</strong> <?= $e($flashError) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>