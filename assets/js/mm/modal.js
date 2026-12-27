/* Parkini TN - fenêtres modales du back office.
   - lien [data-modal]  : charge la page du lien, en extrait le formulaire et l'affiche par-dessus la page actuelle
                          (sans JavaScript, le lien ouvre simplement la page avec le formulaire déjà ouvert)
   - lien [data-open=id] : ouvre une fenêtre déjà présente dans la page
   - [data-close], clic sur le fond, touche Échap : ferme la fenêtre
   La validation des champs reste faite en PHP : le formulaire est envoyé normalement au serveur. */
(function () {
  'use strict';
  var body = document.body;

  function ouvrir(m) {
    m.classList.add('ouvert');
    body.classList.add('mm-modal-ouvert');
    // Carte de choix de position (si le formulaire en contient une)
    if (window.initCartesPosition) window.initCartesPosition(m);
    var champ = m.querySelector('[aria-invalid="true"], input:not([type=hidden]), select, textarea');
    if (champ) champ.focus();
  }
  function fermer(m, href) {
    if (!m) return;
    m.classList.remove('ouvert');
    body.classList.remove('mm-modal-ouvert');
    if (m.getAttribute('data-dynamique')) m.parentNode.removeChild(m);
    if (href && window.history && history.replaceState) { try { history.replaceState(null, '', href); } catch (e) {} }
  }

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;

    var lien = e.target.closest('a[data-modal]');
    if (lien) {
      e.preventDefault();
      fetch(lien.href, { credentials: 'same-origin' })
        .then(function (r) { return r.text().then(function (html) { return { html: html, url: r.url }; }); })
        .then(function (rep) {
          var html = rep.html;
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var m = doc.querySelector('.mm-modal-overlay');
          if (!m) {
            // Pas de formulaire (ex. engin indisponible : le serveur redirige avec un message) :
            // on affiche la page reçue pour ne pas perdre le message
            if (window.history && history.pushState) { try { history.pushState(null, '', rep.url); } catch (e) {} }
            document.open(); document.write(html); document.close();
            return;
          }
          var ancien = document.getElementById(m.id);
          if (ancien) ancien.parentNode.removeChild(ancien);
          m = document.importNode(m, true);
          m.setAttribute('data-dynamique', '1');
          body.appendChild(m);
          ouvrir(m);
        })
        .catch(function () { window.location.href = lien.href; });
      return;
    }

    var ouvreur = e.target.closest('[data-open]');
    if (ouvreur) {
      var cible = document.getElementById(ouvreur.getAttribute('data-open'));
      if (cible) { e.preventDefault(); ouvrir(cible); }
      return;
    }

    var fermeur = e.target.closest('[data-close]');
    if (fermeur) {
      e.preventDefault();
      fermer(fermeur.closest('.mm-modal-overlay'), fermeur.getAttribute('href'));
      return;
    }
    if (e.target.classList && e.target.classList.contains('mm-modal-overlay')) fermer(e.target);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var m = document.querySelector('.mm-modal-overlay.ouvert');
    if (m) { var f = m.querySelector('[data-close][href]'); fermer(m, f ? f.getAttribute('href') : null); }
  });

  /* Fenêtre ouverte par le serveur (erreurs de saisie, lien sans JavaScript) */
  var deja = document.querySelector('.mm-modal-overlay.ouvert');
  if (deja) ouvrir(deja);
})();
