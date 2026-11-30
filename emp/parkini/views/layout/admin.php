<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Admin') ?> – Parkini TN</title>
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<link rel="stylesheet" href="<?= asset('css/module-admin.css') ?>">
</head>
<body>
<?php $c = $_GET['c'] ?? 'dashboard'; ?>
<div class="admin-wrapper">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url('dashboard') ?>" style="text-decoration:none">Parkini <span>TN</span></a>
    <nav>
      <a href="<?= url('dashboard') ?>" class="<?= $c === 'dashboard' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>Tableau de bord</a>
      <a href="<?= url('employe') ?>" class="<?= $c === 'employe' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>Employés</a>
      <a href="<?= url('planning') ?>" class="<?= $c === 'planning' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>Plannings</a>
      <a href="<?= front_url() ?>" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24"><path d="M15 3h6v6M10 14L21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>Voir le site</a>
    </nav>
    <div class="sidebar-footer">
      <div class="me"><div><div class="who">Administrateur</div><div class="role-tag">Module 6</div></div></div>
    </div>
  </aside>
  <div class="sidebar-overlay" id="overlay"></div>
  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button class="menu-btn" id="menuBtn" aria-label="Menu"><span></span><span></span><span></span></button>
        <h1><?= e($title ?? '') ?></h1>
      </div>
      <span class="env-tag">BACKOFFICE</span>
    </header>
    <main class="content">
      <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/validate.js') ?>"></script>
</body>
</html>
