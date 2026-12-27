/* assets/js/parking-preview.js - Aperçu du plan au survol d'une carte de parking (page Parkings).
 * Le popup est géré en CSS ; ce script ne fait que le repositionner s'il sortirait de l'écran :
 * sous la carte s'il n'y a pas assez de place au-dessus, et décalé horizontalement près des bords. */
(function () {
  'use strict';
  function place(card) {
    var pv = card.querySelector('.pk-preview');
    if (!pv) { return; }
    pv.classList.remove('pk-below');
    pv.style.setProperty('--pk-dx', '0px');
    var c = card.getBoundingClientRect(), h = pv.offsetHeight, w = pv.offsetWidth;
    var vw = document.documentElement.clientWidth, vh = window.innerHeight;
    pv.classList.toggle('pk-below', c.top < h + 20 && (vh - c.bottom) > c.top);   // pas assez de place au-dessus ET plus de place en dessous
    var left = c.left + c.width / 2 - w / 2, dx = 0;
    if (left < 8) { dx = 8 - left; } else if (left + w > vw - 8) { dx = vw - 8 - (left + w); }
    pv.style.setProperty('--pk-dx', Math.round(dx) + 'px');
  }
  document.querySelectorAll('.parking-card').forEach(function (card) {
    card.addEventListener('mouseenter', function () { place(card); });
    card.addEventListener('focusin', function () { place(card); });
  });
})();
