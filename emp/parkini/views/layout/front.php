<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Parkini TN') ?></title>
<link rel="stylesheet" href="<?= asset('css/front.css') ?>">
<link rel="stylesheet" href="<?= asset('css/module-front.css') ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip-link" href="#main">Aller au contenu</a>
<div class="bg-video"><div class="bg-overlay"></div></div>
<nav class="topnav" id="topnav">
  <a class="brand" href="<?= front_url() ?>"><span class="brand-text">Parkini <span>TN</span></span></a>
  <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-label="Menu"><span></span><span></span><span></span></button>
  <div class="links" id="navLinks">
    <a href="<?= front_url() ?>">Accueil</a>
    <a href="<?= front_url('planning') ?>">Mon planning</a>
  </div>
</nav>
<main id="main"><?= $content ?></main>
<footer class="site-footer">© <?= date('Y') ?> Parkini TN – Find your place, save your time.</footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
