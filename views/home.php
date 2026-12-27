<?php
/** views/home.php - Page d'accueil (visiteurs non connectés) */
ob_start();
?>
<section class="hero">
  <div class="hero-text">
    <span class="hero-badge"><i></i> Stationnement intelligent en Tunisie</span>
    <h1>Trouvez votre place,<br><span class="grad-text">gagnez du temps.</span></h1>
    <p class="lead">Arrêtez de tourner en rond. Parkini TN vous aide à trouver vite une place libre.</p>
    <div class="hero-cta">
      <a class="btn-cta green" href="index.php?action=register">Créer un compte gratuit</a>
      <a class="btn-cta ghost" href="index.php?action=login">Se connecter</a>
    </div>
  </div>
  <div class="hero-visual" aria-hidden="true">
    <span class="ring"></span><span class="ring"></span><span class="ring"></span>
    <img class="sign" src="assets/img/logo-mark.svg" alt="">
    <img class="hero-car" src="assets/img/hero-car.png" alt="">
    <span class="hero-road"></span>
  </div>
</section>

<section class="section">
  <h2 class="section-title reveal">Pourquoi Parkini TN ?</h2>
  <p class="section-sub reveal d1">Tout pour vous garer sans stress.</p>
  <div class="features">
    <article class="feature-card reveal">
      <img class="icon" src="assets/img/icon-search.svg" alt="">
      <h3>Trouvez vite une place</h3>
      <p>Repérez une place libre près de votre destination en quelques clics.</p>
    </article>
    <article class="feature-card reveal d1">
      <img class="icon" src="assets/img/icon-clock.svg" alt="">
      <h3>Gagnez du temps</h3>
      <p>Fini de tourner en rond : consacrez votre temps à l'essentiel.</p>
    </article>
    <article class="feature-card reveal d2">
      <img class="icon" src="assets/img/icon-shield.svg" alt="">
      <h3>Compte sécurisé</h3>
      <p>Mots de passe hachés, formulaires protégés et sessions sécurisées.</p>
    </article>
  </div>
</section>

<section class="section">
  <h2 class="section-title reveal">Comment ça marche</h2>
  <p class="section-sub reveal d1">Trois étapes simples.</p>
  <div class="steps">
    <div class="step reveal"><h3>Inscrivez-vous</h3><p>Créez votre compte en moins d'une minute.</p></div>
    <div class="step reveal d1"><h3>Trouvez une place</h3><p>Choisissez celle qui vous convient.</p></div>
    <div class="step reveal d2"><h3>Garez-vous</h3><p>Arrivez, garez-vous et profitez.</p></div>
  </div>
</section>

<section class="cta-band reveal">
  <h2>Prêt à mieux vous garer ?</h2>
  <p>Rejoignez Parkini TN.</p>
  <a class="btn-cta green" href="index.php?action=register">Commencer</a>
</section>
<?php
$content = ob_get_clean();
$title = 'Parkini TN - Trouvez votre place, gagnez du temps';
$bodyClass = 'page-home';
require __DIR__ . '/layout.php';
