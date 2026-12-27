/* Inclinaison 3D des cartes selon la position de la souris (desktop uniquement) */
(function () {
  var SEL = '.parking-card,.plan-card,.feature-card,.forum-card:not(.forum-full)';
  var reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
  var fine = matchMedia('(hover:hover) and (pointer:fine)').matches;
  document.querySelectorAll(SEL).forEach(function (el, i) {
    el.classList.add('tilt3d');
    el.style.setProperty('--i', i % 6);
    if (reduce || !fine) return;
    el.addEventListener('pointermove', function (e) {
      var r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      el.style.transform = 'perspective(900px) rotateX(' + ((0.5 - y) * 12) + 'deg) rotateY(' + ((x - 0.5) * 14) + 'deg) translateZ(14px)';
      el.style.setProperty('--mx', x * 100 + '%'); el.style.setProperty('--my', y * 100 + '%');
      el.classList.add('is-tilting');
    });
    el.addEventListener('pointerleave', function () { el.style.transform = ''; el.classList.remove('is-tilting'); });
  });
})();
