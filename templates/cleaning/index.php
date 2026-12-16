<section>
    <h2>Raporty i zestawienia</h2>
    <ul>
        <li><a href="<?= $e($url('/reports/monthly')) ?>">Raport miesięczny wydań do ambulansów</a></li>
        <li><a href="<?= $e($url('/reports/ambulances')) ?>">Raport dla ambulansów i porównanie pojazdów</a></li>
        <li><a href="<?= $e($url('/reports/issues')) ?>">Szczegółowy wykaz wydań do ambulansów (z filtrami)</a></li>
        <?php if ($currentUser !== null && $currentUser->isAdmin()): ?>
            <li><a href="<?= $e($url('/reports/cleaning')) ?>">Raport kart sprzątania i łącznego czasu pracy</a></li>
        <?php endif; ?>
    </ul>
</section>