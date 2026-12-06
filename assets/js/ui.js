/* Parkini TN - interactions du frontoffice (navbar, animations au scroll, vidéo, chargement des boutons) */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* --- Navbar : effet au scroll + menu burger --- */
  var nav = document.querySelector('nav.topnav');
  function onScroll() { if (nav) nav.classList.toggle('scrolled', window.scrollY > 12); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  var toggle = document.getElementById('nav-toggle');
  var links = document.getElementById('nav-links');
  function closeMenu() { if (toggle) { toggle.setAttribute('aria-expanded', 'false'); links.classList.remove('open'); } }
  if (toggle && links) {
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      links.classList.toggle('open', open);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
    document.addEventListener('click', function (e) { if (!nav.contains(e.target)) closeMenu(); });
    window.addEventListener('resize', function () { if (window.innerWidth > 900) closeMenu(); });
  }

  /* --- Vidéo de fond : coupée si mouvement réduit ou économie de données --- */
  var video = document.getElementById('bgvideo');
  if (video) {
    var saveData = navigator.connection && navigator.connection.saveData;
    if (reduce || saveData) { video.removeAttribute('autoplay'); video.pause(); video.style.display = 'none'; }
    else { var p = video.play(); if (p && p.catch) p.catch(function () {}); }
  }

  /* --- Apparition progressive au scroll --- */
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function (el) { io.observe(el); });
  } else { items.forEach(function (el) { el.classList.add('in'); }); }

  /* --- Effet 3D léger sur les cartes (souris uniquement) --- */
  if (window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches && !reduce) {
    document.querySelectorAll('.feature-card').forEach(function (card) {
      card.addEventListener('mousemove', function (e) {
        var r = card.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
        card.style.setProperty('--ry', (x * 10).toFixed(2) + 'deg');
        card.style.setProperty('--rx', (-y * 10).toFixed(2) + 'deg');
      });
      card.addEventListener('mouseleave', function () { card.style.setProperty('--rx', '0deg'); card.style.setProperty('--ry', '0deg'); });
    });
  }

  /* --- Bouton "en cours" à l'envoi d'un formulaire (évite le double clic) --- */
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var btn = form.querySelector('button[type=submit]');
      if (btn) setTimeout(function () { if (!e.defaultPrevented) btn.classList.add('is-loading'); }, 0);
    });
  });
  window.addEventListener('pageshow', function (e) {   // retour arrière du navigateur
    if (e.persisted) document.querySelectorAll('button.is-loading').forEach(function (b) { b.classList.remove('is-loading'); });
  });
})();
