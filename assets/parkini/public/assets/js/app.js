(function () {
  // Backoffice : menu latéral
  var btn = document.getElementById('menuBtn'), overlay = document.getElementById('overlay');
  if (btn) {
    btn.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
    overlay.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
  }
  // Frontoffice : navbar
  var nav = document.getElementById('topnav'), tg = document.getElementById('navToggle'), links = document.getElementById('navLinks');
  if (tg) {
    tg.addEventListener('click', function () {
      var open = links.classList.toggle('open');
      tg.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    window.addEventListener('scroll', function () { nav.classList.toggle('scrolled', window.scrollY > 20); });
  }
})();
