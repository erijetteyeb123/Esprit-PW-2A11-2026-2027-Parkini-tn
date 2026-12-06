/* Confirmation avant action sensible : fenêtre dans la page (plus de boîte "localhost indique").
   Usage : <form data-confirm="Supprimer ce parking ?"> ... (la CSP interdit les onsubmit="" inline) */
(function () {
  'use strict';
  var modal = null, titleEl, msgEl, okBtn, noBtn, pending = null, lastFocus = null;

  function build() {
    modal = document.createElement('div');
    modal.className = 'modal confirm-modal';
    modal.hidden = true;
    modal.setAttribute('role', 'alertdialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', 'cf-title');
    modal.setAttribute('aria-describedby', 'cf-msg');
    modal.innerHTML =
      '<div class="modal-box confirm-box">' +
      '<div class="cf-icon" aria-hidden="true">!</div>' +
      '<h2 id="cf-title"></h2><p id="cf-msg" class="cf-msg"></p>' +
      '<div class="cf-actions"><button type="button" class="cf-btn cf-no"></button><button type="button" class="cf-btn cf-ok"></button></div>' +
      '</div>';
    document.body.appendChild(modal);
    titleEl = modal.querySelector('#cf-title');
    msgEl = modal.querySelector('#cf-msg');
    okBtn = modal.querySelector('.cf-ok');
    noBtn = modal.querySelector('.cf-no');
    noBtn.addEventListener('click', close);
    okBtn.addEventListener('click', function () {
      var f = pending;
      close(true);
      if (f) f.submit(); // submit() ne redéclenche pas l'événement "submit" : pas de boucle
    });
    modal.addEventListener('mousedown', function (e) { if (e.target === modal) close(); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal && !modal.hidden) close();
    });
  }

  function close(keepFocus) {
    modal.hidden = true;
    pending = null;
    if (!document.querySelector('.modal:not([hidden])')) document.body.classList.remove('modal-open');
    if (keepFocus !== true && lastFocus && lastFocus.focus) lastFocus.focus();
  }

  function open(form) {
    if (!modal) build();
    var msg = form.getAttribute('data-confirm') || '';
    var isDelete = /^(supprimer|delete)/i.test(msg);
    var en = /^(delete|cancel)/i.test(msg) || /\?$/.test(msg) && !/[éèàç]|supprimer|annuler/i.test(msg);
    lastFocus = document.activeElement;
    pending = form;
    titleEl.textContent = isDelete ? (en ? 'Confirm deletion' : 'Confirmer la suppression') : (en ? 'Please confirm' : 'Confirmation');
    msgEl.textContent = msg;
    okBtn.textContent = isDelete ? (en ? 'Delete' : 'Supprimer') : (en ? 'Yes, confirm' : 'Oui, confirmer');
    okBtn.className = 'cf-btn cf-ok' + (isDelete ? ' danger' : '');
    noBtn.textContent = isDelete ? (en ? 'Cancel' : 'Annuler') : (en ? 'Back' : 'Retour');
    modal.className = 'modal confirm-modal';
    modal.hidden = false;
    document.body.classList.add('modal-open');
    noBtn.focus();
  }

  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      open(f);
    });
  });
})();
