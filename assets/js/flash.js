/* Messages de succès : disparaissent tout seuls après 3 secondes.
   (Les erreurs restent affichées ; ajouter data-keep à une alerte pour qu'elle ne disparaisse pas.) */
(function () {
  'use strict';
  var DELAY = 3000;
  function hide(el) {
    el.classList.add('alert-hiding');
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 600);
  }
  function init() {
    document.querySelectorAll('.alert-success:not([data-keep])').forEach(function (el) {
      el.setAttribute('role', el.getAttribute('role') || 'status');
      el.style.maxHeight = el.scrollHeight + 'px';
      setTimeout(function () { hide(el); }, DELAY);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
