/* Parkini TN - interactions du backoffice
   menu mobile, compteurs animés, vidéo de fond,
   fenêtre d'ajout / modification d'une borne, fenêtre de confirmation de suppression */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var body = document.body, btn = document.getElementById('menu-btn'), overlay = document.getElementById('sidebar-overlay');

  /* ---------- Menu latéral (mobile) ---------- */
  function setOpen(open) {
    body.classList.toggle('sidebar-open', open);
    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (btn) btn.addEventListener('click', function () { setOpen(!body.classList.contains('sidebar-open')); });
  if (overlay) overlay.addEventListener('click', function () { setOpen(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 900) setOpen(false); });

  /* ---------- Vidéo de fond ---------- */
  var video = document.getElementById('bgvideo');
  if (video) {
    var saveData = navigator.connection && navigator.connection.saveData;
    if (reduce || saveData) { video.removeAttribute('autoplay'); video.pause(); video.style.display = 'none'; }
    else { var p = video.play(); if (p && p.catch) p.catch(function () {}); }
  }

  /* ---------- Compteurs animés : <div class="value" data-count="12"> ---------- */
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduce || target === 0) { el.textContent = target; return; }
    var start = null, dur = 1100;
    function step(ts) {
      if (start === null) start = ts;
      var pr = Math.min((ts - start) / dur, 1), eased = 1 - Math.pow(1 - pr, 3);
      el.textContent = Math.round(target * eased);
      if (pr < 1) requestAnimationFrame(step);
    }
    el.textContent = '0';
    requestAnimationFrame(step);
  });

  /* =========================================================
     Fenêtres modales : ouverture / fermeture
     ========================================================= */
  var lastFocus = null;
  function openModal(m) {
    lastFocus = document.activeElement;
    m.classList.add('open');
    m.setAttribute('aria-hidden', 'false');
    body.classList.add('modal-open');
    var f = m.querySelector('input:not([type=hidden]), select, button');
    if (f) setTimeout(function () { f.focus(); }, 60);
  }
  function closeModal(m) {
    m.classList.remove('open');
    m.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.modal.open')) body.classList.remove('modal-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  // Clic sur le fond sombre = fermer
  document.querySelectorAll('.modal').forEach(function (m) {
    m.addEventListener('mousedown', function (e) { if (e.target === m) closeModal(m); });
    if (m.classList.contains('open')) body.classList.add('modal-open');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var open = document.querySelectorAll('.modal.open');
    if (open.length) closeModal(open[open.length - 1]); else setOpen(false);
  });

  /* =========================================================
     Ajouter / Modifier une borne (même fenêtre, au milieu de la page)
     ========================================================= */
  var bm = document.getElementById('borne-modal');
  if (bm) {
    var form = document.getElementById('borne-form');
    var title = document.getElementById('borne-modal-title');
    var sub = document.getElementById('borne-modal-sub');
    var submit = document.getElementById('borne-submit');
    var today = new Date().toISOString().slice(0, 10);
    var defaults = { nom_parking: '', numero_borne: '', type_prise: 'Type 2', puissance_kw: '', tarif_kwh: '', date_mise_service: today, statut: 'disponible' };

    function clearErrors() {
      bm.querySelectorAll('.field-error, .alert').forEach(function (n) { n.parentNode.removeChild(n); });
      bm.querySelectorAll('.has-error').forEach(function (n) {
        n.classList.remove('has-error'); n.removeAttribute('aria-invalid'); n.removeAttribute('aria-describedby');
      });
    }
    function fill(data) {
      Object.keys(defaults).forEach(function (k) {
        var el = form.elements[k];
        if (el) el.value = data[k] !== undefined && data[k] !== null ? data[k] : defaults[k];
      });
    }

    // + Ajouter une borne
    document.querySelectorAll('.js-open-create').forEach(function (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        clearErrors(); fill(defaults);
        form.action = 'index.php?action=borne_create';
        title.textContent = 'Ajouter une borne';
        sub.textContent = 'Renseignez les informations de la nouvelle borne.';
        submit.textContent = 'Ajouter la borne';
        openModal(bm);
      });
    });

    // Modifier
    document.querySelectorAll('.js-open-edit').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var data;
        try { data = JSON.parse(a.getAttribute('data-borne')); } catch (err) { return; } // sans données : page normale
        e.preventDefault();
        clearErrors(); fill(data);
        form.action = 'index.php?action=borne_edit&id=' + encodeURIComponent(data.id);
        title.textContent = 'Modifier la borne #' + data.id;
        sub.textContent = 'Modifiez les informations puis enregistrez.';
        submit.textContent = 'Enregistrer';
        openModal(bm);
      });
    });

    // Annuler / ×
    bm.querySelectorAll('.js-close').forEach(function (a) {
      a.addEventListener('click', function (e) { e.preventDefault(); closeModal(bm); });
    });

    // Évite le double envoi
    form.addEventListener('submit', function () { submit.disabled = true; submit.style.opacity = '.7'; });
  }

  /* =========================================================
     Confirmation (suppression, clôture) au milieu de la page
     <form data-confirm="Message" data-confirm-name="..." data-confirm-title="..." data-confirm-btn="Supprimer">
     ========================================================= */
  var cm = document.getElementById('confirm-modal');
  var pending = null;
  if (cm) {
    var cTitle = document.getElementById('confirm-title');
    var cText = document.getElementById('confirm-text');
    var cOk = document.getElementById('confirm-ok');
    var cCancel = document.getElementById('confirm-cancel');

    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (f.dataset.confirmed === '1') return;   // déjà confirmé : on laisse partir
        e.preventDefault();
        pending = f;
        cTitle.textContent = f.getAttribute('data-confirm-title') || 'Supprimer la borne';
        cText.textContent = f.getAttribute('data-confirm');
        var name = f.getAttribute('data-confirm-name');
        if (name) {
          cText.appendChild(document.createElement('br'));
          var s = document.createElement('strong'); s.textContent = name; cText.appendChild(s);
        }
        cOk.textContent = f.getAttribute('data-confirm-btn') || 'Supprimer';
        openModal(cm);
        setTimeout(function () { cCancel.focus(); }, 60);
      });
    });
    cCancel.addEventListener('click', function () { pending = null; closeModal(cm); });
    cOk.addEventListener('click', function () {
      if (!pending) return;
      pending.dataset.confirmed = '1';
      cOk.disabled = true;
      pending.submit();
    });
  }
})();
