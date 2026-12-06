/* Parkini TN - suivi GPS en direct (site client).
   Pendant une location en cours, envoie la position du client au serveur :
   - "Activer le suivi GPS"  : position réelle du navigateur (géolocalisation, demande l'autorisation) ;
   - "Simuler un trajet"     : déplacement fictif (démo, sans GPS), à partir de la position de l'engin.
   Le serveur ne garde que la dernière position ; il refuse l'envoi si la location est terminée. */
(function () {
  'use strict';
  var boites = document.querySelectorAll('[data-suivi-location]');
  if (!boites.length) return;
  var INTERVALLE = 3000;   // une position toutes les 3 secondes au maximum

  boites.forEach(function (boite) {
    var id = boite.getAttribute('data-suivi-location');
    var client = boite.getAttribute('data-suivi-client');
    var etat = boite.querySelector('.suivi-etat');
    var btnReel = boite.querySelector('[data-suivi-action="reel"]');
    var btnDemo = boite.querySelector('[data-suivi-action="demo"]');
    var mode = null, watchId = null, timer = null, attente = null, differe = null, recent = null, dernier = 0, pas = 0;
    var lat = parseFloat(boite.getAttribute('data-suivi-lat'));
    var lng = parseFloat(boite.getAttribute('data-suivi-lng'));
    if (isNaN(lat) || isNaN(lng)) { lat = 36.8065; lng = 10.1815; }   // centre de Tunis par défaut

    function dire(texte, erreur) { etat.textContent = texte; etat.className = 'suivi-etat renter' + (erreur ? ' suivi-erreur' : ''); }
    function heure() { return new Date().toLocaleTimeString('fr-FR'); }

    function arreter(message) {
      if (watchId !== null && navigator.geolocation) navigator.geolocation.clearWatch(watchId);
      if (timer !== null) clearInterval(timer);
      if (attente !== null) clearTimeout(attente);
      if (differe !== null) clearTimeout(differe);
      attente = null; differe = null; recent = null;
      watchId = null; timer = null; mode = null;
      btnReel.textContent = 'Activer le suivi GPS'; btnDemo.textContent = 'Simuler un trajet (démo)';
      boite.classList.remove('actif');
      dire(message || 'Suivi GPS désactivé.', false);
    }

    function envoyer(latitude, longitude) {
      var corps = new URLSearchParams();
      corps.set('id_location', id); corps.set('nom_client', client);
      corps.set('latitude', latitude.toFixed(6)); corps.set('longitude', longitude.toFixed(6));
      fetch('index.php?controller=location&action=position', {
        method: 'POST', credentials: 'same-origin', body: corps,
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
      })
        .then(function (r) { return r.json(); })
        .then(function (rep) {
          if (!rep.ok) { arreter(rep.erreur || 'Envoi refusé.'); etat.className = 'suivi-etat renter suivi-erreur'; return; }
          dire('Position envoyée à ' + heure() + ' (' + latitude.toFixed(6) + ', ' + longitude.toFixed(6) + ')', false);
        })
        .catch(function () { dire('Envoi impossible : nouvel essai au prochain point.', true); });
    }

    function transmettre() {
      differe = null;
      if (mode !== 'reel' || recent === null) return;
      dernier = Date.now();
      envoyer(recent.latitude, recent.longitude);
    }

    function demarrerReel() {
      if (!window.isSecureContext) { dire("Le suivi GPS demande une connexion sécurisée (HTTPS ou localhost). Utilisez la simulation.", true); return; }
      if (!navigator.geolocation) { dire("La géolocalisation n'est pas disponible sur cet appareil.", true); return; }
      mode = 'reel'; boite.classList.add('actif'); btnReel.textContent = 'Arrêter le suivi GPS';
      dire('Recherche de votre position...', false);
      // Aucune réponse (autorisation jamais accordée ni refusée) : on guide le client
      attente = setTimeout(function () {
        if (mode === 'reel' && dernier === 0) {
          dire("Aucune position reçue : vérifiez que la localisation est autorisée pour ce site, ou utilisez la simulation.", true);
        }
      }, 20000);
      watchId = navigator.geolocation.watchPosition(function (p) {
        if (attente !== null) { clearTimeout(attente); attente = null; }
        recent = p.coords;   // dernière position connue
        var maintenant = Date.now();
        if (maintenant - dernier >= INTERVALLE) { transmettre(); return; }
        // Trop tôt : on garde la dernière position et on l'envoie à la fin de l'intervalle (rien n'est perdu)
        if (differe === null) differe = setTimeout(transmettre, INTERVALLE - (maintenant - dernier));
      }, function (err) {
        var m = err.code === 1 ? "Autorisation refusée : autorisez la localisation dans le navigateur."
              : err.code === 2 ? "Position indisponible pour le moment."
              : "Délai dépassé pour obtenir la position.";
        if (err.code === 1) { arreter(m); etat.className = 'suivi-etat renter suivi-erreur'; } else { dire(m, true); }
      }, { enableHighAccuracy: true, maximumAge: 2000, timeout: 15000 });
    }

    function demarrerDemo() {
      mode = 'demo'; boite.classList.add('actif'); btnDemo.textContent = 'Arrêter la simulation'; pas = 0;
      var tick = function () {
        pas += 1;
        // Petit parcours fictif : environ 10 à 15 m par point, vers le nord-est avec un léger zigzag
        lat += 0.00008; lng += 0.00010 + 0.00003 * Math.sin(pas / 2);
        envoyer(lat, lng);
      };
      tick(); timer = setInterval(tick, INTERVALLE);
    }

    btnReel.addEventListener('click', function () { if (mode === 'reel') arreter(); else { if (mode) arreter(); demarrerReel(); } });
    btnDemo.addEventListener('click', function () { if (mode === 'demo') arreter(); else { if (mode) arreter(); demarrerDemo(); } });
  });
})();
