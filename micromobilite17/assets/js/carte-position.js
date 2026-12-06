/* Parkini TN - carte pour choisir la position d'un engin (back office).
   Cliquer sur la carte ou glisser le marqueur remplit la latitude et la longitude du formulaire.
   Les champs restent visibles et modifiables (taper des coordonnées déplace le marqueur).
   Choisir un parking déjà utilisé place le marqueur à ses coordonnées.
   Sans Leaflet (hors ligne), un message l'indique : les champs texte suffisent. La validation reste faite en PHP. */
(function () {
  'use strict';
  var CENTRE = [36.8065, 10.1815];   // Tunis

  function nombre(texte) {
    var t = String(texte || '').trim().replace(',', '.');
    if (!/^-?\d{1,3}(\.\d+)?$/.test(t)) return null;
    return parseFloat(t);
  }
  function valide(la, ln) { return la !== null && ln !== null && Math.abs(la) <= 90 && Math.abs(ln) <= 180; }

  function init(boite) {
    if (boite.__carte) { boite.__carte.invalidateSize(); return; }
    var zone = boite.querySelector('.carte-choix');
    var message = boite.querySelector('.carte-message');
    if (typeof window.L === 'undefined') {
      zone.className += ' carte-hors-ligne';
      zone.textContent = "Carte indisponible (connexion internet nécessaire) : saisissez la latitude et la longitude à la main.";
      boite.__carte = { invalidateSize: function () {} };
      return;
    }
    var champLat = document.getElementById(boite.getAttribute('data-champ-lat'));
    var champLng = document.getElementById(boite.getAttribute('data-champ-lng'));
    var champParking = document.getElementById(boite.getAttribute('data-champ-parking'));
    var parkings = {};
    try { parkings = JSON.parse(boite.getAttribute('data-parkings') || '{}'); } catch (e) {}

    var carte = L.map(zone).setView(CENTRE, 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(carte);
    var marqueur = null;

    function dire(t) { if (message) message.textContent = t || ''; }
    function ecrire(la, ln) {
      champLat.value = la.toFixed(6); champLng.value = ln.toFixed(6);
      ['input', 'change'].forEach(function (nom) {   // efface d'éventuels messages d'erreur (form-errors.js)
        champLat.dispatchEvent(new Event(nom, { bubbles: true })); champLng.dispatchEvent(new Event(nom, { bubbles: true }));
      });
    }
    function placer(la, ln, centrer) {
      if (marqueur === null) {
        marqueur = L.marker([la, ln], { draggable: true }).addTo(carte);
        marqueur.on('dragend', function () { var p = marqueur.getLatLng(); ecrire(p.lat, p.lng); dire(''); });
      } else {
        marqueur.setLatLng([la, ln]);
      }
      if (centrer) carte.setView([la, ln], Math.max(carte.getZoom(), 16));
    }

    carte.on('click', function (e) { placer(e.latlng.lat, e.latlng.lng, false); ecrire(e.latlng.lat, e.latlng.lng); dire(''); });

    function depuisChamps() {
      var la = nombre(champLat.value), ln = nombre(champLng.value);
      if (valide(la, ln)) { placer(la, ln, true); dire(''); }
    }
    champLat.addEventListener('change', depuisChamps);
    champLng.addEventListener('change', depuisChamps);

    function depuisParking() {
      var c = champParking ? parkings[champParking.value.trim()] : null;
      if (c) { placer(c[0], c[1], true); ecrire(c[0], c[1]); dire('Carte placée sur « ' + champParking.value.trim() + ' » : ajustez le marqueur si besoin.'); }
    }
    if (champParking) { champParking.addEventListener('change', depuisParking); champParking.addEventListener('input', depuisParking); }

    var bouton = boite.querySelector('[data-carte-ma-position]');
    if (bouton) bouton.addEventListener('click', function () {
      if (!window.isSecureContext || !navigator.geolocation) { dire("La géolocalisation demande HTTPS ou localhost et un navigateur compatible."); return; }
      dire('Recherche de votre position...');
      navigator.geolocation.getCurrentPosition(function (p) {
        placer(p.coords.latitude, p.coords.longitude, true); ecrire(p.coords.latitude, p.coords.longitude); dire('Position trouvée.');
      }, function (err) {
        dire(err.code === 1 ? "Autorisation refusée : autorisez la localisation dans le navigateur."
           : err.code === 2 ? "Position indisponible pour le moment." : "Délai dépassé pour obtenir la position.");
      }, { enableHighAccuracy: true, timeout: 15000 });
    });

    boite.__carte = carte;
    var la0 = nombre(champLat.value), ln0 = nombre(champLng.value);
    if (valide(la0, ln0)) placer(la0, ln0, true);
    setTimeout(function () { carte.invalidateSize(); }, 60);   // la carte était dans une fenêtre cachée
  }

  window.initCartesPosition = function (racine) {
    (racine || document).querySelectorAll('.carte-selecteur').forEach(init);
  };
})();
