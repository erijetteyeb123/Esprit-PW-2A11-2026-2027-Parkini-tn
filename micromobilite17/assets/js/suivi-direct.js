/* Parkini TN - suivi en direct (back office).
   Interroge le serveur toutes les 4 secondes (JSON) et met à jour la carte Leaflet et le tableau.
   Sans Leaflet (hors ligne), les coordonnées affichées restent actualisées. */
(function () {
  'use strict';
  var boite = document.getElementById('carte-suivi');
  if (!boite) return;

  var url = boite.getAttribute('data-url');
  var mode = boite.getAttribute('data-mode');          // "tous" ou "un"
  var etat = document.getElementById('suivi-etat');
  var lecture = document.getElementById('suivi-lecture');
  var avecCarte = typeof window.L !== 'undefined';
  var carte = null, marqueurs = {}, premier = true;

  if (avecCarte) {
    carte = L.map(boite).setView([36.8065, 10.1815], 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(carte);
  } else {
    boite.className += ' carte-hors-ligne';
    boite.textContent = "Carte indisponible (connexion internet nécessaire). Les positions restent actualisées en direct dans le texte.";
  }

  function couleur(e) {
    if (e.en_direct) return '#16a34a';
    if (e.statut === 'loue') return '#d97706';
    if (e.statut === 'maintenance') return '#dc2626';
    return '#2475d0';
  }
  function texteGps(e) {
    return e.latitude !== null ? e.latitude.toFixed(6) + ', ' + e.longitude.toFixed(6) : 'Non renseigné';
  }
  function echapper(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }

  function appliquer(donnees) {
    var points = [];
    donnees.engins.forEach(function (e) {
      // Tableau (page d'ensemble)
      var ligne = document.querySelector('tr[data-engin="' + e.id_engin + '"]');
      if (ligne) {
        var g = ligne.querySelector('.js-gps'), m = ligne.querySelector('.js-maj');
        if (g) g.textContent = texteGps(e);
        if (m) m.innerHTML = echapper(e.date_position || '-') + (e.en_direct ? ' <span class="badge badge-direct">En direct</span>' : '');
      }
      // Fiche d'un engin
      if (lecture && mode === 'un') {
        lecture.innerHTML = 'GPS : <strong>' + echapper(texteGps(e)) + '</strong>'
          + (e.en_direct ? ' <span class="badge badge-direct">En direct</span>' : '')
          + (e.date_position ? ' &middot; mis à jour le ' + echapper(e.date_position) : '')
          + (e.locataire ? ' &middot; loué par ' + echapper(e.locataire) : '');
        lecture.setAttribute('data-latitude', e.latitude === null ? '' : e.latitude);
        lecture.setAttribute('data-longitude', e.longitude === null ? '' : e.longitude);
        lecture.setAttribute('data-direct', e.en_direct ? '1' : '0');
      }
      // Carte
      if (!avecCarte || e.latitude === null) return;
      var pos = [e.latitude, e.longitude];
      points.push(pos);
      var infos = '<strong>' + echapper(e.nom) + '</strong><br>' + echapper(e.type) + ' - ' + echapper(e.statut_libelle)
        + '<br>Batterie : ' + e.niveau_batterie + ' %<br>' + echapper(e.nom_parking)
        + (e.locataire ? '<br>Loué par ' + echapper(e.locataire) : '') + (e.en_direct ? '<br><strong>En direct</strong>' : '');
      if (!marqueurs[e.id_engin]) {
        marqueurs[e.id_engin] = L.circleMarker(pos, { radius: 9, weight: 2, color: '#ffffff', fillOpacity: 0.95, fillColor: couleur(e) }).addTo(carte);
        marqueurs[e.id_engin].bindPopup(infos);
      } else {
        marqueurs[e.id_engin].setLatLng(pos).setStyle({ fillColor: couleur(e) }).setPopupContent(infos);
      }
    });
    if (avecCarte && points.length) {
      if (premier) {
        if (mode === 'un') carte.setView(points[0], 17); else carte.fitBounds(points, { padding: [30, 30], maxZoom: 16 });
        premier = false;
      } else if (mode === 'un') {
        carte.panTo(points[0]);
      }
    }
    if (etat) etat.textContent = 'Dernière actualisation : ' + donnees.heure;
  }

  function actualiser() {
    if (document.hidden) return;
    fetch(url, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(appliquer)
      .catch(function () { if (etat) etat.textContent = 'Actualisation impossible (nouvel essai dans quelques secondes).'; });
  }
  actualiser();
  setInterval(actualiser, 4000);
})();
