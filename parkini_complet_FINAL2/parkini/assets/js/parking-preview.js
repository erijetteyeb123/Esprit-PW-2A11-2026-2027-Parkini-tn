/* assets/js/parking-preview.js - Aperçu du plan au survol d'une carte de parking (page Parkings).
 * L'aperçu est sorti de la carte et affiché en position fixe dans la fenêtre : il n'est donc jamais
 * coupé par la barre de navigation ni par l'inclinaison 3D de la carte. Il se place au-dessus de la carte,
 * sinon en dessous, sinon dans la zone visible la plus proche, et se réduit s'il est trop grand. */
(function () {
  'use strict';
  var GAP = 12, MARGIN = 8, open = null;

  function minTop() {
    return 0;   /* l'aperçu passe AU-DESSUS de la barre de navigation : seul le haut de la fenêtre le limite */
  }
  function place(card, pv) {
    var vw = document.documentElement.clientWidth, vh = window.innerHeight, top0 = minTop() + MARGIN;
    var svg = pv.querySelector('svg');
    pv.style.width = '';
    var w = pv.offsetWidth, h = pv.offsetHeight, c = card.getBoundingClientRect();
    var availAbove = c.top - GAP - top0;                 /* place disponible entre la barre de navigation et la carte */
    var svgH = svg ? svg.offsetHeight : 0, svgW = svg ? svg.offsetWidth : 0, fixed = h - svgH;
    var MIN_SVG = 110;                                   /* hauteur minimale lisible du plan */
    if (svg && h > availAbove && availAbove - fixed >= MIN_SVG) {
      /* on garde l'aperçu AU-DESSUS de la carte et on le réduit pour qu'il tienne en entier */
      var k = (availAbove - fixed) / svgH;
      pv.style.width = Math.floor(svgW * k + (w - svgW)) + 'px';
      w = pv.offsetWidth; h = pv.offsetHeight;
    }
    var y;
    if (h <= availAbove) { y = c.top - GAP - h; }        /* au-dessus (cas normal) */
    else {                                               /* vraiment pas de place au-dessus : dessous, sinon zone visible */
      var below = c.bottom + GAP;
      if (below + h <= vh - MARGIN) { y = below; }
      else {
        var avail = vh - top0 - MARGIN;
        if (h > avail && svg) { pv.style.width = Math.max(220, Math.floor(w * avail / h)) + 'px'; w = pv.offsetWidth; h = pv.offsetHeight; }
        y = Math.max(top0, Math.min(vh - h - MARGIN, c.top + c.height / 2 - h / 2));
      }
    }
    var x = Math.max(MARGIN, Math.min(vw - w - MARGIN, c.left + c.width / 2 - w / 2));
    pv.style.left = Math.round(x) + 'px';
    pv.style.top = Math.round(y) + 'px';
  }
  var timer = null;
  function show(card, pv) {                              /* petit délai : l'aperçu n'apparaît que si la souris s'arrête sur la carte */
    clearTimeout(timer);
    timer = setTimeout(function () { open = [card, pv]; place(card, pv); pv.classList.add('is-open'); }, 280);
  }
  function hide(pv) { clearTimeout(timer); pv.classList.remove('is-open'); if (open && open[1] === pv) { open = null; } }

  document.querySelectorAll('.parking-card').forEach(function (card) {
    var pv = card.querySelector('.pk-preview');
    if (!pv) { return; }
    document.body.appendChild(pv);                      /* hors de la carte : pas de transform parent, pas de coupure */
    card.addEventListener('mouseenter', function () { show(card, pv); });
    card.addEventListener('mouseleave', function () { hide(pv); });
    card.addEventListener('focusin', function () { show(card, pv); });
    card.addEventListener('focusout', function () { hide(pv); });
  });
  window.addEventListener('scroll', function () { if (open) { place(open[0], open[1]); } }, { passive: true });
  window.addEventListener('resize', function () { if (open) { place(open[0], open[1]); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && open) { hide(open[1]); } });
})();
