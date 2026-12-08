<section>
    <h2>Panel głowny</h2>
    <p>Witaj, <strong><?= $e($user->fullName) ?></strong> (<?= $e($user->role->label()) ?>).</p>
    <ul>
        <li><a href="<?= $e($url('/account/password')) ?>">Zmien swoje haslo</a></li>
    </ul>
</section>