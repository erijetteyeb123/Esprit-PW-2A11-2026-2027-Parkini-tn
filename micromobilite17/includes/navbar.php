<a class="skip-link" href="#contenu">Aller au contenu</a>

<div class="bg-video" aria-hidden="true">
    <video id="bgvideo" autoplay muted loop playsinline preload="metadata" poster="assets/img/parking-poster.jpg">
        <source src="assets/video/parking.webm" type="video/webm">
        <source src="assets/video/parking.mp4" type="video/mp4">
    </video>
    <div class="bg-overlay"></div>
</div>

<nav class="topnav">
    <a class="brand" href="index.php?controller=engin&amp;action=index">
        <img src="assets/img/logo-mark.svg" alt="">
        <span class="brand-text">Parkini <span>TN</span></span>
    </a>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-links" aria-label="Menu">
        <span></span><span></span><span></span>
    </button>
    <div class="links" id="nav-links">
        <a href="index.php?controller=engin&amp;action=index" class="<?= ($currentPage ?? '') === 'engin' ? 'active' : '' ?>">Engins</a>
        <a class="btn-primary<?= ($currentPage ?? '') === 'location' ? ' active' : '' ?>" href="index.php?controller=location&amp;action=historique">Locations</a>
    </div>
</nav>

<main id="contenu">
