<section>
    <h2>Panel główny</h2>
    <p>Witaj, <strong><?= $e($user->fullName) ?></strong> (<?= $e($user->role->label()) ?>).</p>
    <ul>
        <li><a href="<?= $e($url('/products')) ?>">Przeglądaj stan magazynu głównego</a></li>
        <li><a href="<?= $e($url('/issues')) ?>">Zarejestruj lub przeglądaj wydania do ambulansów</a></li>
        <?php if ($user->isAdmin() || $user->isStorekeeper()): ?>
            <li><a href="<?= $e($url('/receipts')) ?>">Zarejestruj przyjęcie do magazynu</a></li>
            <li><a href="<?= $e($url('/inventory/history')) ?>">Historia operacji</a></li>
            <li><a href="<?= $e($url('/reports')) ?>">Raporty i eksport CSV/PDF</a></li>
        <?php endif; ?>
        <?php if ($user->isAdmin() || $user->isCleaner()): ?>
            <li><a href="<?= $e($url('/cleaning/create')) ?>">Wypełnij kartę sprzątania ambulansu</a></li>
            <li><a href="<?= $e($url('/cleaning')) ?>">Lista kart sprzątania</a></li>
        <?php endif; ?>
        <?php if ($user->isAdmin()): ?>
            <li><a href="<?= $e($url('/admin/users')) ?>">Zarządzaj użytkownikami</a></li>
            <li><a href="<?= $e($url('/admin/ambulances')) ?>">Zarządzaj ambulansami</a></li>
            <li><a href="<?= $e($url('/admin/dictionaries')) ?>">Zarządzaj słownikami</a></li>
        <?php endif; ?>
        <li><a href="<?= $e($url('/account/password')) ?>">Zmień swoje hasło</a></li>
    </ul>
</section>