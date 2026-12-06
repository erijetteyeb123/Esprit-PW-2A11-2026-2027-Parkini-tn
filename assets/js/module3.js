/* Date et Heure : deux champs indépendants (date_debut_d / date_debut_h, date_fin_d / date_fin_h) recomposés dans les champs
   cachés date_debut / date_fin (« AAAA-MM-JJTHH:MM »), lus ensuite par la validation, l'estimation, le plan et le PHP. */
(function () {
  'use strict';
  var form = document.getElementById('reservation-form');
  if (!form) return;
  ['date_debut', 'date_fin'].forEach(function (k) {
    var hidden = form.elements[k], d = form.elements[k + '_d'], h = form.elements[k + '_h'];
    if (!hidden || !d || !h) return;
    function sync(fire) {
      var v = d.value && h.value ? d.value + 'T' + h.value : '';
      if (hidden.value === v) return;
      hidden.value = v;
      if (fire) { hidden.dispatchEvent(new Event('input', { bubbles: true })); hidden.dispatchEvent(new Event('change', { bubbles: true })); }
    }
    [d, h].forEach(function (el) {
      el.addEventListener('input', function () { sync(true); });
      el.addEventListener('change', function () { sync(true); });
    });
    form.addEventListener('submit', function () { sync(false); });   // enregistré avant la validation : la valeur est toujours à jour
    sync(false);
  });
})();

/* Module 3 - Parkings & Réservations : validation JavaScript des formulaires + estimation du montant.
   (La validation PHP côté serveur reste l'autorité ; ce script améliore l'expérience utilisateur.) */
(function () {
  'use strict';

  function markGroup(input, on) {                       // champ caché date_debut / date_fin : on surligne la Date et l'Heure visibles
    var g = input.getAttribute && input.getAttribute('data-group');
    if (!g || !input.form) return;
    ['_d', '_h'].forEach(function (sfx) {
      var el = input.form.elements[g + sfx];
      if (!el) return;
      el.classList.toggle('has-error', on);
      if (on) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
    });
  }
  function showError(input, msg) {
    clearError(input);
    input.classList.add('has-error');
    input.setAttribute('aria-invalid', 'true');
    markGroup(input, true);
    var box = document.createElement('div');
    box.className = 'field-error';
    box.id = input.id + '-error';
    box.setAttribute('role', 'alert');
    box.textContent = msg;
    input.parentNode.insertBefore(box, input.nextSibling);
  }
  function clearError(input) {
    input.classList.remove('has-error');
    input.removeAttribute('aria-invalid');
    markGroup(input, false);
    var old = document.getElementById(input.id + '-error');
    if (old && old.parentNode) old.parentNode.removeChild(old);
  }
  function val(form, name) { var el = form.elements[name]; return el ? el.value.trim() : ''; }
  function field(form, name) { return form.elements[name]; }

  /* ---------- Règles de validation ---------- */
  var validators = {
    parking: function (f) {
      var errs = [];
      var nom = val(f, 'nom'), adr = val(f, 'adresse'), pl = val(f, 'nombre_places'),
          tarif = val(f, 'tarif_horaire').replace(',', '.');
      if (nom.length < 3 || nom.length > 100) errs.push(['nom', 'Le nom doit contenir entre 3 et 100 caractères.']);
      if (adr.length < 5 || adr.length > 255) errs.push(['adresse', "L'adresse doit contenir entre 5 et 255 caractères."]);
      if (!/^\d+$/.test(pl) || +pl < 1 || +pl > 1000) errs.push(['nombre_places', 'Le nombre de places doit être un entier entre 1 et 1000.']);
      if (tarif === '' || isNaN(tarif) || +tarif <= 0 || +tarif > 100) errs.push(['tarif_horaire', 'Le tarif horaire doit être compris entre 0.001 et 100 DT.']);
      return errs;
    },
    reservation: function (f) {
      var errs = [];
      var p = field(f, 'id_parking'), place = val(f, 'numero_place');
      if (!p.value) errs.push(['id_parking', 'Veuillez choisir un parking.']);
      var nc = field(f, 'nom_client');
      if (nc && !/^[A-Za-zÀ-ÿ0-9 _.\-']{3,100}$/.test(nc.value.trim())) errs.push(['nom_client', 'Nom invalide (3 à 100 caractères).']);
      var optPlaces = p.options[p.selectedIndex] ? parseInt(p.options[p.selectedIndex].getAttribute('data-places'), 10) : 0;
      if (place !== '') {
        if (!/^\d+$/.test(place) || +place < 1) errs.push(['numero_place', 'Le numéro de place doit être un entier positif.']);
        else if (optPlaces && +place > optPlaces) errs.push(['numero_place', 'Ce parking possède seulement ' + optPlaces + ' places.']);
      } else if (nc) {
        errs.push(['numero_place', 'Le numéro de place est obligatoire.']);
      }
      var d1 = val(f, 'date_debut'), d2 = val(f, 'date_fin');
      if (!d1) errs.push(['date_debut', 'La date de début est obligatoire.']);
      if (!d2) errs.push(['date_fin', 'La date de fin est obligatoire.']);
      if (d1 && d2) {
        var a = new Date(d1), b = new Date(d2), hours = (b - a) / 3600000;
        if (b <= a) errs.push(['date_fin', 'La date de fin doit être postérieure à la date de début.']);
        else if (hours < 1) errs.push(['date_fin', 'Durée minimale : 1 heure.']);
        else if (hours > 24) errs.push(['date_fin', 'Durée maximale : 24 heures.']);
        var isCreate = /action=(reservation_new|reservation_create)/.test(f.getAttribute('action'));
        if (isCreate && a < new Date(Date.now() - 5 * 60000)) errs.push(['date_debut', 'La date de début ne peut pas être dans le passé.']);
      }
      return errs;
    },
    review: function (f) {
      var errs = [];
      var n = val(f, 'avis_note'), c = val(f, 'avis_commentaire');
      if (!/^[1-5]$/.test(n)) errs.push(['avis_note', 'Choisissez une note de 1 à 5.']);
      if (c.length > 500) errs.push(['avis_commentaire', '500 caractères maximum.']);
      else if (c !== '' && c.length < 3) errs.push(['avis_commentaire', 'Commentaire trop court (3 caractères min.).']);
      return errs;
    }
  };

  function ensureId(form, name, idx) {
    var el = field(form, name);
    if (el && !el.id) el.id = name + '-' + idx; // formulaires d'avis répétés dans le tableau
    return el;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form, idx) {
    var type = form.getAttribute('data-validate');
    if (!validators[type]) return;
    Array.prototype.forEach.call(form.elements, function (el) { if (el.name) ensureId(form, el.name, idx); });
    form.addEventListener('submit', function (e) {
      Array.prototype.forEach.call(form.elements, function (el) { if (el.id) clearError(el); });
      var errs = validators[type](form);
      if (errs.length) {
        e.preventDefault();
        errs.forEach(function (er) { var el = field(form, er[0]); if (el) showError(el, er[1]); });
        var first = field(form, errs[0][0]);
        if (first && first.type === 'hidden') first = field(form, errs[0][0] + '_d') || first;   // date/heure : focus sur la Date
        if (first && first.focus) first.focus();
      }
    });
  });

  /* ---------- Estimation du montant (réservation) ---------- */
  var form = document.getElementById('reservation-form');
  var out = document.getElementById('estimate');
  if (form && out) {
    var discount = parseInt(form.getAttribute('data-discount') || '0', 10);
    function update() {
      var p = form.elements['id_parking'], d1 = form.elements['date_debut'].value, d2 = form.elements['date_fin'].value;
      var opt = p.options[p.selectedIndex];
      var tarif = opt ? parseFloat(opt.getAttribute('data-tarif')) : NaN;
      if (!d1 || !d2 || isNaN(tarif)) { out.textContent = ''; return; }
      var minutes = (new Date(d2) - new Date(d1)) / 60000;
      if (!(minutes >= 60 && minutes <= 1440)) { out.textContent = ''; return; }
      var hours = Math.ceil(minutes / 60), total = hours * tarif;
      var txt = 'Estimation : ' + hours + ' h x ' + tarif.toFixed(3) + ' DT';
      if (discount) { total = total * (1 - discount / 100); txt += ' - ' + discount + '% fidélité'; }
      out.textContent = txt + ' = ' + total.toFixed(3) + ' DT';
    }
    ['id_parking', 'date_debut', 'date_fin'].forEach(function (n) {
      form.elements[n].addEventListener('input', update);
      form.elements[n].addEventListener('change', update);
    });
    update();
  }
})();

/* ============================================================================================
   Plan graphique du parking (page de réservation) :
   - image de fond du parking + images de places (normal / bleu / rouge) posées en SVG aux coordonnées du plan
   - état des places lu dans MySQL (action=parking_places) : normal = libre, rouge = réservée (visible par tous les utilisateurs)
   - bleu = place que CE client vient de sélectionner (état local au navigateur : jamais enregistré en base tant que la réservation n'est pas confirmée)
   - clic sur une place libre = sélection (remplit le champ « numéro de place ») + chemin ENTRÉE -> place
   - mode guidage (après confirmation) : même plan, chemin vers la place réservée
   ============================================================================================ */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var IMG = 'assets/img/parking/';
  var SW = 60, SH = 102;                 // taille d'une image de place (px du plan)
  var PATH_COLOR = '#009DFF';             // bleu azur du chemin ENTRÉE -> place

  function svgEl(name, attrs, parent) {
    var n = document.createElementNS(NS, name);
    Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (parent) parent.appendChild(n);
    return n;
  }
  function zoneOf(label) { return label ? label.charAt(0) : ''; }

  /* ---------- Plan : dessin, états, sélection, chemin ---------- */
  function Plan(container, plan, opts) {
    var self = this;
    this.plan = plan;
    this.opts = opts || {};
    this.slots = {};                       // n -> {data, g, sprite, ring, text, status}
    this.selected = null;
    container.innerHTML = '';

    var svg = this.svg = svgEl('svg', { 'class': 'plan-svg', viewBox: '0 0 ' + plan.w + ' ' + plan.h, role: 'group',
      'aria-label': 'Plan du parking ' + plan.label });
    svgEl('image', { href: plan.bg, x: 0, y: 0, width: plan.w, height: plan.h, 'class': 'plan-bg' }, svg);
    var gSlots = svgEl('g', { 'class': 'plan-slots' }, svg);
    this.gPath = svgEl('g', { 'class': 'plan-route', 'pointer-events': 'none' }, svg);

    plan.slots.forEach(function (s) {
      var g = svgEl('g', { 'class': 'plan-slot is-free', transform: 'translate(' + s.x + ' ' + s.y + ') rotate(' + s.r + ')',
        'data-n': s.n, role: 'button', tabindex: 0 }, gSlots);
      var title = svgEl('title', {}, g);
      var sprite = svgEl('image', { href: IMG + 'normal.png', x: -SW / 2, y: -SH / 2, width: SW, height: SH, 'class': 'plan-sprite' }, g);
      var ring = svgEl('rect', { x: -SW / 2 - 4, y: -SH / 2 - 4, width: SW + 8, height: SH + 8, rx: 5, 'class': 'plan-ring' }, g);
      var text = svgEl('text', { x: 0, y: 1, 'text-anchor': 'middle', 'dominant-baseline': 'central', 'class': 'plan-label' }, g);
      text.textContent = s.l;
      var o = { data: s, g: g, sprite: sprite, ring: ring, text: text, title: title, status: 'normal' };
      self.slots[s.n] = o;
      self.paint(o);
      if (self.opts.interactive) {
        g.addEventListener('click', function () { self.pick(s.n); });
        g.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); self.pick(s.n); }
        });
      } else {
        g.removeAttribute('tabindex'); g.removeAttribute('role');
      }
    });
    container.appendChild(svg);
  }

  var STATUS_LABEL = { normal: 'Libre', rouge: 'Réservée', bleu: 'Sélectionnée' };

  /* Couleurs : place libre = normal ; place que CE client vient de choisir = BLEU (sélection locale, jamais enregistrée en base) ;
     place réservée (enregistrée dans MySQL, visible par tous) = ROUGE et non sélectionnable. */
  Plan.prototype.paint = function (o) {
    var shown = (o.status === 'normal' && this.selected === o.data.n) ? 'bleu' : o.status;
    o.sprite.setAttribute('href', IMG + shown + '.png');
    o.g.setAttribute('class', 'plan-slot ' + (o.status === 'normal' ? 'is-free' : 'is-taken') +
      (this.selected === o.data.n ? ' is-selected' : '') + (this.opts.guideSlot === o.data.n ? ' is-guide' : ''));
    o.text.setAttribute('class', 'plan-label' + (shown === 'normal' ? '' : ' on-color'));
    o.title.textContent = o.data.l + ' - ' + STATUS_LABEL[shown];
    o.g.setAttribute('aria-label', o.data.l + ' - ' + STATUS_LABEL[shown]);
    if (this.opts.interactive) {
      o.g.setAttribute('aria-disabled', o.status === 'normal' ? 'false' : 'true');
      o.g.setAttribute('tabindex', o.status === 'normal' ? '0' : '-1');
    }
  };

  /** map : { numero_place: 'rouge' } = places réservées en base (les autres sont libres). Retourne le nombre de places libres. */
  Plan.prototype.setStates = function (map) {
    var self = this, free = 0;
    Object.keys(this.slots).forEach(function (n) {
      var o = self.slots[n], st = (map && map[n]) ? 'rouge' : 'normal';
      o.status = st;
      if (st === 'normal') free++;
      self.paint(o);
    });
    return free;
  };

  Plan.prototype.pick = function (n) {
    var o = this.slots[n];
    if (!o || o.status !== 'normal') return false;           // rouge (réservée) : non sélectionnable
    this.select(n);
    if (this.opts.onSelect) this.opts.onSelect(o.data);
    return true;
  };

  Plan.prototype.select = function (n) {
    var prev = this.selected && this.slots[this.selected];
    this.selected = n;
    if (prev) this.paint(prev);
    var o = this.slots[n];
    if (o) { this.paint(o); this.showPath(o.data); }
  };

  Plan.prototype.clear = function () {
    var prev = this.selected && this.slots[this.selected];
    this.selected = null;
    if (prev) this.paint(prev);
    this.clearPath();
  };

  Plan.prototype.clearPath = function () { while (this.gPath.firstChild) this.gPath.removeChild(this.gPath.firstChild); };

  /** Chemin ENTRÉE -> place : simple ligne bleu azur statique, dessinée PAR-DESSUS l'image (le fond n'est pas modifié). */
  Plan.prototype.showPath = function (slot) {
    this.clearPath();
    var pts = slot.p;
    if (!pts || pts.length < 2) return;
    // Un seul trait continu, bleu azur, statique : de l'ENTRÉE (premier point) jusqu'à la place (dernier point).
    var d = 'M' + pts.map(function (q) { return q[0] + ' ' + q[1]; }).join(' L');
    svgEl('path', { d: d, 'class': 'route-line', fill: 'none', stroke: PATH_COLOR, 'stroke-width': 6,
      'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, this.gPath);
  };

  /* ---------- Lecture de l'état des places (MySQL) ---------- */
  function fetchStates(url, idParking, debut, fin) {
    var q = url + '&id_parking=' + encodeURIComponent(idParking);
    if (debut && fin) q += '&debut=' + encodeURIComponent(debut) + '&fin=' + encodeURIComponent(fin);
    return fetch(q, { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); });
  }

  /* ---------- Mode guidage (après confirmation de la réservation) ---------- */
  var guide = document.getElementById('plan-guide');
  if (guide) {
    var gplans = JSON.parse(guide.getAttribute('data-plans') || '{}');
    var gid = guide.getAttribute('data-id-parking'), gn = parseInt(guide.getAttribute('data-guide-place'), 10);
    var gplan = gplans[gid];
    if (gplan) {
      var gp = new Plan(document.getElementById('plan-canvas'), gplan, { interactive: false, guideSlot: gn });
      var gs = gp.slots[gn];
      if (gs) {
        gp.select(gn);
        var info = document.getElementById('plan-info');
        if (info) info.textContent = 'Votre place : ' + gs.data.l + ' (zone ' + zoneOf(gs.data.l) + '). Le chemin part de l\'ENTRÉE du parking ' + gplan.label + ' et se termine devant la place ' + gs.data.l + '.';
      }
      fetchStates(guide.getAttribute('data-status-url'), gid, guide.getAttribute('data-debut'), guide.getAttribute('data-fin'))
        .then(function (data) { gp.setStates(data.places); }).catch(function () {});
    }
  }

  /* ---------- Page de réservation : plan intégré au formulaire ---------- */
  var section = document.getElementById('plan-section');
  var form = document.getElementById('reservation-form');
  if (section && form) {
    var plans = JSON.parse(section.getAttribute('data-plans') || '{}');
    var statusUrl = section.getAttribute('data-status-url');
    var canvas = document.getElementById('plan-canvas'), infoBox = document.getElementById('plan-info');
    var selP = form.elements['id_parking'], inPlace = form.elements['numero_place'];
    var inDeb = form.elements['date_debut'], inFin = form.elements['date_fin'];
    var current = null, planObj = null, token = 0, timer = null, notice = '';

    function parkingName() {
      var o = selP.options[selP.selectedIndex];
      return o ? o.textContent.split(' - ')[0].replace(/\s+/g, ' ').trim() : '';
    }
    function tarif() {
      var o = selP.options[selP.selectedIndex], t = o ? parseFloat(o.getAttribute('data-tarif')) : NaN;
      return isNaN(t) ? null : t;
    }
    function renderInfo(freeCount) {
      infoBox.textContent = '';
      if (notice) { var w = document.createElement('span'); w.className = 'plan-notice'; w.textContent = notice + ' '; infoBox.appendChild(w); }
      var sel = planObj && planObj.selected && planObj.slots[planObj.selected];
      if (sel) {
        var t = tarif(), b = document.createElement('strong');
        b.textContent = 'Place ' + sel.data.l;
        infoBox.appendChild(b);
        infoBox.appendChild(document.createTextNode(' (n° ' + sel.data.n + ', zone ' + zoneOf(sel.data.l) + ') - ' + parkingName() +
          ' - Sélectionnée (bleue)' + (t !== null ? ' - ' + t.toFixed(3) + ' DT/h' : '') + '. Le chemin depuis l\'ENTRÉE est affiché sur le plan. '));
        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'btn-mini'; btn.textContent = 'Désélectionner';
        btn.addEventListener('click', function () { inPlace.value = ''; planObj.clear(); notice = ''; renderInfo(); });
        infoBox.appendChild(btn);
      } else {
        infoBox.appendChild(document.createTextNode('Aucune place sélectionnée : cliquez sur une place libre, ou laissez vide pour une attribution automatique.' +
          (typeof freeCount === 'number' ? ' ' + freeCount + ' place(s) libre(s) sur ' + Object.keys(planObj.slots).length + (inDeb.value && inFin.value ? ' pour ce créneau.' : '.') : '')));
      }
    }

    function build() {
      var id = selP.value, plan = plans[id] || null;
      if (!plan) { current = null; planObj = null; section.hidden = true; return; }
      section.hidden = false;
      if (current !== id) {
        var switching = current !== null;                                 // changement de parking (pas le 1er affichage)
        current = id;
        planObj = new Plan(canvas, plan, {
          interactive: true,
          onSelect: function (s) {
            inPlace.value = String(s.n);
            inPlace.dispatchEvent(new Event('input', { bubbles: true }));   // efface une éventuelle erreur affichée
            notice = ''; renderInfo();
          }
        });
        if (switching) inPlace.value = '';                                // une place d'un autre parking n'a plus de sens
      }
    }

    function refresh() {
      if (!planObj || !current) return;
      var my = ++token, id = current;
      fetchStates(statusUrl, id, inDeb.value, inFin.value).then(function (data) {
        if (my !== token || !planObj || current !== id) return;           // réponse périmée
        var free = planObj.setStates(data.places);
        var sel = planObj.selected;
        if (sel && planObj.slots[sel] && planObj.slots[sel].status !== 'normal') {   // la place vient d'être prise
          notice = 'La place ' + planObj.slots[sel].data.l + ' vient d\'être réservée par un autre utilisateur : choisissez-en une autre.';
          planObj.clear(); inPlace.value = '';
        }
        renderInfo(free);
      }).catch(function () { /* hors ligne : on garde l'affichage actuel, le serveur revalide à l'envoi */ });
    }

    function syncFromInput() {                                            // saisie manuelle du numéro de place
      if (!planObj) return;
      var v = inPlace.value.trim();
      if (/^\d+$/.test(v) && planObj.slots[parseInt(v, 10)] && planObj.slots[parseInt(v, 10)].status === 'normal') {
        if (planObj.selected === parseInt(v, 10)) return;                // déjà sélectionnée (clic sur le plan)
        planObj.select(parseInt(v, 10)); notice = ''; renderInfo();
      } else if (planObj.selected) { planObj.clear(); renderInfo(); }
    }

    selP.addEventListener('change', function () { build(); refresh(); renderInfo(); });
    [inDeb, inFin].forEach(function (i) {
      i.addEventListener('change', function () { clearTimeout(timer); timer = setTimeout(refresh, 250); });
    });
    inPlace.addEventListener('input', syncFromInput);
    setInterval(function () { if (!document.hidden) refresh(); }, 15000);      // synchronisation périodique avec MySQL
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });

    build();
    if (planObj) {
      renderInfo();
      var firstLoad = inPlace.value.trim();                                    // retour après erreur de validation : on restaure la place
      refresh();
      if (firstLoad) setTimeout(syncFromInput, 400);
    }
  }
})();

/* Anti double clic : une fois le formulaire de réservation valide et envoyé, le bouton est bloqué (une seule réservation créée). */
(function () {
  'use strict';
  var f = document.getElementById('reservation-form');
  if (!f) return;
  var sent = false;
  function lock(on) { Array.prototype.forEach.call(f.querySelectorAll('button[type=submit]'), function (b) { b.disabled = on; }); }
  f.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;                 // validation JavaScript en erreur : on laisse corriger
    if (sent) { e.preventDefault(); return; }
    sent = true;
    setTimeout(function () { lock(true); }, 0);     // après l'envoi, sinon le navigateur n'enverrait pas le formulaire
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) { sent = false; lock(false); } });
})();
