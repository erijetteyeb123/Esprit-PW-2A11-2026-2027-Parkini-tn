/* Parkini TN - son de clic sur les boutons (assets/audio/click.mp3)
   Chargé dans <head> via includes/head.php : actif sur le front office ET le back office. */
(function () {
  'use strict';

  var SHOW_TOGGLE = true;   // false = pas de bouton « son on/off » en bas à droite
  var VOLUME = 0.5;         // 0 (muet) à 1 (max)
  var KEY = 'parkini_click_sound';
  var LINK_DELAY = 180;     // ms d'attente avant de changer de page, pour entendre le son (0 = pas d'attente)
  // Boutons, champs de type bouton, role="button" et TOUS les liens <a href>
  var SELECTOR = 'button, input[type="submit"], input[type="button"], input[type="reset"], [role="button"], a[href], a[class*="btn"]';

  var script = document.currentScript;
  var base = script && script.src ? script.src.replace(/js\/click-sound\.js.*$/, '') : 'assets/';

  var enabled = true;
  try { enabled = window.localStorage.getItem(KEY) !== 'off'; } catch (e) {}

  // 3 lecteurs en rotation : les clics rapides ne se coupent pas entre eux
  var pool = [], idx = 0, i, a;
  for (i = 0; i < 3; i++) {
    a = new Audio(base + 'audio/click.mp3');
    a.preload = 'auto';
    a.volume = VOLUME;
    pool.push(a);
  }

  function play() {
    if (!enabled) { return; }
    var p, audio = pool[idx++ % pool.length];
    try {
      audio.currentTime = 0;
      p = audio.play();
      if (p && p.catch) { p.catch(function () {}); }   // lecture refusée par le navigateur : on ignore
    } catch (e) {}
  }

  function soundTarget(e) {
    var el = e.target && e.target.closest ? e.target.closest(SELECTOR) : null;
    if (!el || el.disabled || el.getAttribute('aria-disabled') === 'true' || el.hasAttribute('data-no-sound')) { return null; }
    return el;
  }

  // Souris / stylet : le son part dès l'appui (avant le changement de page).
  // Tactile et clavier : le son part au « click ». pointerPlayed évite le double son.
  var pointerPlayed = false, resetTimer;
  document.addEventListener('pointerdown', function (e) {
    if (e.pointerType === 'touch' || (e.button !== undefined && e.button !== 0)) { return; }
    if (!soundTarget(e)) { return; }
    pointerPlayed = true;
    clearTimeout(resetTimer);
    resetTimer = setTimeout(function () { pointerPlayed = false; }, 700);
    play();
  }, true);
  document.addEventListener('keydown', function () { pointerPlayed = false; }, true);
  document.addEventListener('click', function (e) {
    if (!soundTarget(e)) { return; }
    if (pointerPlayed) { pointerPlayed = false; return; }
    play();
  }, true);

  // Liens : on retarde légèrement le changement de page pour que le son soit audible.
  // Pas d'attente pour : Ctrl/Cmd/Maj/Alt + clic, clic molette/droit, target=_blank, download,
  // ancres (#), mailto:/tel:/javascript:, autre site, ou si le son est coupé / le clic déjà géré ailleurs.
  var navigating = false;
  document.addEventListener('click', function (e) {
    var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!link || !enabled || LINK_DELAY <= 0 || navigating || e.defaultPrevented || !soundTarget(e)) { return; }
    if (e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
    if ((link.target && link.target !== '_self') || link.hasAttribute('download')) { return; }
    var href = link.getAttribute('href');
    if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) { return; }
    if (link.origin && link.origin !== window.location.origin) { return; }
    e.preventDefault();
    navigating = true;
    setTimeout(function () { window.location.href = link.href; }, LINK_DELAY);
    setTimeout(function () { navigating = false; }, 2000);   // sécurité : si la page reste (bfcache, erreur)
  }, false);

  // Petit bouton pour couper / remettre le son (mémorisé dans le navigateur)
  if (SHOW_TOGGLE) {
    var ICON_ON = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5L6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>';
    var ICON_OFF = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5L6 9H2v6h4l5 4V5z"/><path d="M22 9l-6 6M16 9l6 6"/></svg>';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'sound-toggle';
    btn.setAttribute('data-no-sound', '');
    var paint = function () {
      var label = enabled ? 'Désactiver le son des boutons' : 'Activer le son des boutons';
      btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
      btn.setAttribute('aria-label', label);
      btn.title = label;
      btn.innerHTML = enabled ? ICON_ON : ICON_OFF;
    };
    btn.addEventListener('click', function () {
      enabled = !enabled;
      try { window.localStorage.setItem(KEY, enabled ? 'on' : 'off'); } catch (e) {}
      paint();
      if (enabled) { play(); }   // petit retour sonore quand on le réactive
    });
    paint();
    document.body.appendChild(btn);
  }
})();
