<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= $e($url('/assets/app.css')) ?>">
</head>
<body>
    <header>
        <h1><?= $e($appName) ?></h1>
        <?php if ($currentUser !== null): ?>
            <p>
                Zalogowano jako: <strong><?= $e($currentUser->fullName) ?></strong>
                (<?= $e($currentUser->username) ?>, <?= $e($currentUser->role->label()) ?>)
            </p>
            <nav>
                <ul>
                    <li><a href="<?= $e($url('/')) ?>">Pulpit</a></li>
                    <li><a href="<?= $e($url('/products')) ?>">Magazyn główny</a></li>
                    <li><a href="<?= $e($url('/issues')) ?>">Wydania do ambulansów</a></li>
                    <?php if ($currentUser->isAdmin() || $currentUser->isStorekeeper()): ?>
                        <li><a href="<?= $e($url('/receipts')) ?>">Przyjęcia magazynowe</a></li>
                        <li><a href="<?= $e($url('/inventory/history')) ?>">Historia magazynu</a></li>
                        <li><a href="<?= $e($url('/reports')) ?>">Raporty</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser->isAdmin() || $currentUser->isCleaner()): ?>
                        <li><a href="<?= $e($url('/cleaning')) ?>">Karty sprzątania</a></li>
                    <?php endif; ?>
                    <?php if ($currentUser->isAdmin()): ?>
                        <li><a href="<?= $e($url('/admin/users')) ?>">Użytkownicy</a></li>
                        <li><a href="<?= $e($url('/admin/ambulances')) ?>">Ambulanse</a></li>
                        <li><a href="<?= $e($url('/admin/dictionaries')) ?>">Słowniki</a></li>
                    <?php endif; ?>
                    <li><a href="<?= $e($url('/account/password')) ?>">Zmiana hasła</a></li>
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
            <div><strong>Sukces:</strong> <?= $e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError !== null): ?>
            <div><strong>Błąd:</strong> <?= $e($flashError) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</body>
</html>