<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkini TN - Micro-mobilité</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <link rel="stylesheet" href="assets/css/front.css">
    <link rel="stylesheet" href="assets/css/micromobilite.css">
    <script src="assets/js/pre.js"></script>
</head>
<body>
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
        <a href="index.php?controller=engin&amp;action=index">Engins</a>
        <a class="btn-primary" href="index.php?controller=location&amp;action=historique">Locations</a>
    </div>
</nav>

<main id="contenu">
