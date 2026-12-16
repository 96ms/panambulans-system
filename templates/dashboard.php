<section class="page-section">
    <div class="page-header">
        <div>
            <h2>Panel główny</h2>
            <p class="page-subtitle">Witaj, <strong><?= $e($user->fullName) ?></strong> (<?= $e($user->role->label()) ?>).</p>
        </div>
    </div>
    <div class="tile-grid">
        <a class="tile-card" href="<?= $e($url('/products')) ?>">
            <div class="tile-thumb">
                <img src="<?= $e($url('/assets/images/tiles/products.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
            </div>
            <div class="tile-footer">
                <span class="tile-label">Przeglądaj stan magazynu głównego</span>
                <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
            </div>
        </a>
        <a class="tile-card" href="<?= $e($url('/issues')) ?>">
            <div class="tile-thumb">
                <img src="<?= $e($url('/assets/images/tiles/issues.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
            </div>
            <div class="tile-footer">
                <span class="tile-label">Zarejestruj lub przeglądaj wydania do ambulansów</span>
                <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
            </div>
        </a>
        <?php if ($user->isAdmin() || $user->isStorekeeper()): ?>
            <a class="tile-card" href="<?= $e($url('/receipts')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/receipts.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Zarejestruj przyjęcie do magazynu</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
            <a class="tile-card" href="<?= $e($url('/inventory/history')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/history.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Historia operacji</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
            <a class="tile-card" href="<?= $e($url('/reports')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/reports.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Raporty i eksport CSV/PDF</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
        <?php endif; ?>
        <?php if ($user->isAdmin() || $user->isCleaner()): ?>
            <a class="tile-card" href="<?= $e($url('/cleaning/create')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/cleaning-create.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Wypełnij kartę sprzątania ambulansu</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
            <a class="tile-card" href="<?= $e($url('/cleaning')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/cleaning-list.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Lista kart sprzątania</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
        <?php endif; ?>
        <?php if ($user->isAdmin()): ?>
            <a class="tile-card" href="<?= $e($url('/admin/users')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/admin-users.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Zarządzaj użytkownikami</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
            <a class="tile-card" href="<?= $e($url('/admin/ambulances')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/admin-ambulances.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Zarządzaj ambulansami</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
            <a class="tile-card" href="<?= $e($url('/admin/dictionaries')) ?>">
                <div class="tile-thumb">
                    <img src="<?= $e($url('/assets/images/tiles/admin-dictionaries.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
                </div>
                <div class="tile-footer">
                    <span class="tile-label">Zarządzaj słownikami</span>
                    <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
                </div>
            </a>
        <?php endif; ?>
        <a class="tile-card" href="<?= $e($url('/account/password')) ?>">
            <div class="tile-thumb">
                <img src="<?= $e($url('/assets/images/tiles/password.png')) ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
            </div>
            <div class="tile-footer">
                <span class="tile-label">Zmień swoje hasło</span>
                <img class="tile-arrow" src="<?= $e($url('/assets/icons/arrow-right.svg')) ?>" alt="" width="18" height="18">
            </div>
        </a>
    </div>
</section>