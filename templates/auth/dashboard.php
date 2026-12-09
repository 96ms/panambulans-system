<section>
    <h2>Panel głowny</h2>
    <p>Witaj, <strong><?= $e($user->fullName) ?></strong> (<?= $e($user->role->label()) ?>).</p>
    <ul>
        <?php if ($user->isAdmin()): ?>
            <li><a href="<?= $e($url('/admin/users')) ?>">Zarzadzaj użytkownikami</a></li>
            <li><a href="<?= $e($url('/admin/ambulances')) ?>">Zarzadzaj ambulansami</a></li>
            <li><a href="<?= $e($url('/admin/dictionaries')) ?>">Zarzadzaj słownikami</a></li>
        <?php endif; ?>
        <li><a href="<?= $e($url('/account/password')) ?>">Zmien swoje haslo</a></li>
    </ul>
</section>