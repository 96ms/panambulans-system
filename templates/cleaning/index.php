<section class="page-section">
    <div class="page-header">
        <h2>Raporty i zestawienia</h2>
    </div>
    <div class="report-grid">
        <a class="report-card" href="<?= $e($url('/reports/monthly')) ?>">
            <span>Raport miesięczny wydań do ambulansów</span>
            <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
        </a>
        <a class="report-card" href="<?= $e($url('/reports/ambulances')) ?>">
            <span>Raport dla ambulansów i porównanie pojazdów</span>
            <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
        </a>
        <a class="report-card" href="<?= $e($url('/reports/issues')) ?>">
            <span>Szczegółowy wykaz wydań do ambulansów (z filtrami)</span>
            <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
        </a>
        <?php if ($currentUser !== null && $currentUser->isAdmin()): ?>
            <a class="report-card" href="<?= $e($url('/reports/cleaning')) ?>">
                <span>Raport kart sprzątania i łącznego czasu pracy</span>
                <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
            </a>
        <?php endif; ?>
    </div>
</section>