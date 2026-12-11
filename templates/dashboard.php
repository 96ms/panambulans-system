<section>
    <h2>Panel głowny</h2>
    <p>Witaj, <strong><?= $e($user->fullName) ?></strong> (<?= $e($user->role->label()) ?>).</p>
    <ul>
        <li><a href="<?= $e($url('/products')) ?>">Przegladaj stan magazynu głównego</a></li>
        <li><a href="<?= $e($url('/issues')) ?>">Zarejestruj lub przeglądaj wydania do ambulansów</a></li>
        <?php if ($user->isAdmin() || $user->isStorekeeper()): ?>
            <li><a href="<?= $e($url('/receipts')) ?>">Zarejestruj przyjęecie do magazynu</a></li>
            <li><a href="<?= $e($url('/inventory/history')) ?>">Historia operacji</a></li>
        <?php endif; ?>
        <?php if ($user->isAdmin() || $user->isCleaner()): ?>
            <li><a href="<?= $e($url('/cleaning/create')) ?>">Wypełnij kartę sprzątania ambulansu</a></li>
            <li><a href="<?= $e($url('/cleaning')) ?>">Lista kart sprzątania</a></li>
            <li><a href="<?= $e($url('/reports')) ?>">Raporty i eksport CSV/PDF</a></li>
        <?php endif; ?>
        <?php if ($user->isAdmin()): ?>
            <li><a href="<?= $e($url('/admin/users')) ?>">Zarzadzaj użytkownikami</a></li>
            <li><a href="<?= $e($url('/admin/ambulances')) ?>">Zarzadzaj ambulansami</a></li>
            <li><a href="<?= $e($url('/admin/dictionaries')) ?>">Zarzadzaj słownikami</a></li>
        <?php endif; ?>
        <li><a href="<?= $e($url('/account/password')) ?>">Zmien swoje haslo</a></li>
    </ul>
</section>