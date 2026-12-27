<?php
/** views/home.php - Page d'accueil (visiteurs non connectés) */
ob_start();
?>
<section class="hero">
  <div class="hero-text">
    <span class="hero-badge"><i></i> Smart parking in Tunisia</span>
    <h1>Find your place,<br><span class="grad-text">save your time.</span></h1>
    <p class="lead">Stop circling the block. Parkini TN helps you find a free parking spot quickly, so you arrive, park and go.</p>
    <div class="hero-cta">
      <a class="btn-cta green" href="index.php?action=register">Create a free account</a>
      <a class="btn-cta ghost" href="index.php?action=login">Log in</a>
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
  <h2 class="section-title reveal">Why Parkini TN?</h2>
  <p class="section-sub reveal d1">Everything you need to park without stress.</p>
  <div class="features">
    <article class="feature-card reveal">
      <img class="icon" src="assets/img/icon-search.svg" alt="">
      <h3>Find a spot fast</h3>
      <p>Locate a free place close to your destination in a few taps.</p>
    </article>
    <article class="feature-card reveal d1">
      <img class="icon" src="assets/img/icon-clock.svg" alt="">
      <h3>Save your time</h3>
      <p>No more driving in circles: spend your time where it matters.</p>
    </article>
    <article class="feature-card reveal d2">
      <img class="icon" src="assets/img/icon-shield.svg" alt="">
      <h3>Safe account</h3>
      <p>Hashed passwords, protected forms and secure sessions keep your data safe.</p>
    </article>
  </div>
</section>

<section class="section">
  <h2 class="section-title reveal">How it works</h2>
  <p class="section-sub reveal d1">Three simple steps.</p>
  <div class="steps">
    <div class="step reveal"><h3>Sign up</h3><p>Create your account in less than a minute.</p></div>
    <div class="step reveal d1"><h3>Find a place</h3><p>Choose the spot that suits you.</p></div>
    <div class="step reveal d2"><h3>Park and go</h3><p>Arrive, park and enjoy your day.</p></div>
  </div>
</section>

<section class="cta-band reveal">
  <h2>Ready to park smarter?</h2>
  <p>Join Parkini TN today.</p>
  <a class="btn-cta green" href="index.php?action=register">Get started</a>
</section>
<?php
$content = ob_get_clean();
$title = 'Parkini TN - Find your place, save your time';
$bodyClass = 'page-home';
require __DIR__ . '/layout.php';
