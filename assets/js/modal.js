/* Fenêtre modale : <button data-modal-open="id"> ouvre #id ; [data-modal-close], clic sur le fond ou Échap la ferment.
   Une modale avec data-open="1" s'ouvre au chargement (ex. erreurs de validation renvoyées par le serveur). */
(function () {
  'use strict';
  var lastFocus = null;

  function open(modal) {
    lastFocus = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('modal-open');
    var first = modal.querySelector('.has-error, input:not([type=hidden]), select, textarea');
    if (first) setTimeout(function () { first.focus(); }, 30);
  }
  function close(modal) {
    modal.hidden = true;
    document.body.classList.remove('modal-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      var m = document.getElementById(btn.getAttribute('data-modal-open'));
      if (m) { e.preventDefault(); open(m); }
    });
  });
  document.querySelectorAll('.modal').forEach(function (modal) {
    modal.querySelectorAll('[data-modal-close]').forEach(function (b) {
      b.addEventListener('click', function (e) { e.preventDefault(); close(modal); });
    });
    modal.addEventListener('mousedown', function (e) { if (e.target === modal) close(modal); });
    if (modal.getAttribute('data-open') === '1') open(modal);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.modal:not([hidden])').forEach(close);
  });
})();
