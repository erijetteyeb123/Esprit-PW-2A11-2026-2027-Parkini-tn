    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="assets/img/logo-mark.svg" alt="">
            <div>Parkini <span>TN</span></div>
        </div>

        <nav aria-label="Navigation administration">
            <a href="admin.php?controller=dashboard&amp;action=index" class="<?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                Tableau de bord
            </a>
            <a href="admin.php?controller=engin&amp;action=index" class="<?= ($currentPage ?? '') === 'engin' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M15 6h-3l-3.5 11.5M12 6l3.5 11.5M15 6h2"/></svg>
                Engins
            </a>
            <a href="admin.php?controller=maintenance&amp;action=index" class="<?= ($currentPage ?? '') === 'maintenance' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/></svg>
                Maintenance
            </a>
            <a href="admin.php?controller=suivi&amp;action=index" class="<?= ($currentPage ?? '') === 'suivi' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                Suivi / Localisation
            </a>
            <a href="admin.php?controller=location&amp;action=index" class="<?= ($currentPage ?? '') === 'location' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5h6M9 3h6a1 1 0 0 1 1 1v2H8V4a1 1 0 0 1 1-1z"/><path d="M8 5H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><path d="M8 12h8M8 16h5"/></svg>
                Locations
            </a>
            <a href="index.php?controller=engin&amp;action=index">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14L21 3"/></svg>
                Voir le site
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="me">
                <img src="assets/img/profilpicture.jpeg" alt="">
                <div>
                    <div class="who">Administrateur</div>
                    <div class="role-tag">Micro-mobilité</div>
                </div>
            </div>
        </div>
    </aside>
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <div class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-btn" id="menu-btn" type="button" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
                <h1><?= e($pageTitle ?? 'Administration') ?></h1>
            </div>
            <span class="env-tag">ADMIN</span>
        </header>

        <div class="content">
            <?php renderFlash(); ?>
