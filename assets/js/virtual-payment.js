/* assets/js/virtual-payment.js - Facture : formulaire de PAIEMENT VIRTUEL (simulation, aucun débit réel).
 *
 * - Validation JavaScript (confort) : champs obligatoires, nom, numéro de 13 à 19 chiffres, clé de Luhn, date MM/YY, CVV 3 ou 4 chiffres.
 *   La validation PHP (PaymentController::validateCard) reste l'autorité : ce script ne peut jamais confirmer un paiement.
 * - Aucune donnée de carte n'est écrite nulle part (ni localStorage, ni cookie, ni console) : elle part uniquement dans le POST du formulaire.
 * - Anti double clic : le bouton « Pay Now » est bloqué dès que le formulaire est valide et envoyé.
 */
(function () {
  'use strict';

  /* ---------------- Fonctions pures (testables hors navigateur) ---------------- */

  function digitsOnly(v) { return String(v || '').replace(/\D+/g, ''); }

  /** Type de carte simulé d'après les premiers chiffres (même logique que PaymentController::detectBrand). */
  function detectBrand(d) {
    if (/^3[47]/.test(d)) return 'American Express';
    if (/^4/.test(d)) return 'Visa';
    if (/^(5[1-5]|2(2[2-9][1-9]|2[3-9]\d|[3-6]\d\d|7[01]\d|720))/.test(d)) return 'Mastercard';
    if (/^(6011|65|64[4-9]|622)/.test(d)) return 'Discover';
    return '';
  }

  /** CVV : 4 chiffres pour American Express, 3 pour les autres. */
  function cvvLength(brand) { return brand === 'American Express' ? 4 : 3; }

  /** Clé de Luhn : contrôle de cohérence du numéro (ne prouve PAS que la carte existe). */
  function luhn(d) {
    if (!/^\d+$/.test(d)) return false;
    var sum = 0, alt = false;
    for (var i = d.length - 1; i >= 0; i--) {
      var n = d.charCodeAt(i) - 48;
      if (alt) { n *= 2; if (n > 9) n -= 9; }
      sum += n;
      alt = !alt;
    }
    return sum % 10 === 0;
  }

  var NAME_RE;
  try { NAME_RE = new RegExp("^\\p{L}[\\p{L}\\p{M} .'’-]{1,59}$", 'u'); }
  catch (e) { NAME_RE = /^[A-Za-zÀ-ÿ\u0600-\u06FF][A-Za-zÀ-ÿ\u0600-\u06FF .'’-]{1,59}$/; }   // navigateur ancien sans \p{L}
  function letterCount(s) {
    try { return (s.match(new RegExp('\\p{L}', 'gu')) || []).length; }
    catch (e) { return (s.match(/[A-Za-zÀ-ÿ\u0600-\u06FF]/g) || []).length; }
  }

  /** Valide les 4 champs. @return {errors: {champ: message}} */
  function validate(v, now) {
    var errors = {};
    var name = String(v.card_name || '').replace(/\s+/g, ' ').trim();
    var num = String(v.card_number || '').replace(/[ \-]/g, '');
    var exp = String(v.card_expiry || '').trim();
    var cvv = String(v.card_cvv || '').trim();
    now = now || new Date();

    if (name === '') errors.card_name = 'Le nom du titulaire est obligatoire.';
    else if (!NAME_RE.test(name) || letterCount(name) < 2) errors.card_name = 'Nom invalide : lettres, espaces, apostrophes et tirets uniquement (2 à 60 caractères).';

    var numOk = false;
    if (num === '') errors.card_number = 'Le numéro de carte est obligatoire.';
    else if (!/^\d+$/.test(num)) errors.card_number = 'Le numéro de carte ne doit contenir que des chiffres.';
    else if (num.length < 13 || num.length > 19) errors.card_number = 'Le numéro de carte doit contenir de 13 à 19 chiffres.';
    else if (!luhn(num)) errors.card_number = 'Numéro de carte invalide (clé de contrôle incorrecte).';
    else numOk = true;
    var brand = numOk ? detectBrand(num) : null;

    if (exp === '') errors.card_expiry = "La date d'expiration est obligatoire.";
    else {
      var m = /^(0[1-9]|1[0-2])\s*\/\s*(\d{2})$/.exec(exp);
      if (!m) errors.card_expiry = 'Format de date invalide : MM/YY (ex. 08/29).';
      else {
        var month = parseInt(m[1], 10), year = 2000 + parseInt(m[2], 10);
        var endOfMonth = new Date(year, month, 0, 23, 59, 59);   // dernier jour du mois d'expiration
        if (endOfMonth.getTime() < now.getTime()) errors.card_expiry = 'Cette carte est expirée.';
        else if (year > now.getFullYear() + 20) errors.card_expiry = "Date d'expiration trop éloignée.";
      }
    }

    if (cvv === '') errors.card_cvv = 'Le CVV est obligatoire.';
    else if (!/^\d+$/.test(cvv) || (cvv.length !== 3 && cvv.length !== 4)) errors.card_cvv = 'Le CVV doit contenir 3 ou 4 chiffres.';
    else if (brand !== null && cvv.length !== cvvLength(brand)) {
      errors.card_cvv = brand === 'American Express'
        ? "Le CVV d'une carte American Express contient 4 chiffres."
        : 'Le CVV de ce type de carte contient 3 chiffres.';
    }
    return { errors: errors };
  }

  /** Met en forme le numéro saisi : groupes de 4 (4-6-5 pour American Express), 19 chiffres maximum. */
  function formatNumber(raw) {
    var d = digitsOnly(raw).slice(0, 19);
    if (/^3[47]/.test(d)) {
      return [d.slice(0, 4), d.slice(4, 10), d.slice(10, 15)].filter(Boolean).join(' ');
    }
    return d.replace(/(.{4})/g, '$1 ').trim();
  }

  window.ParkiniPay = { luhn: luhn, detectBrand: detectBrand, cvvLength: cvvLength, validate: validate, formatNumber: formatNumber };

  if (typeof document === 'undefined') return;

  /* ---------------- Interface ---------------- */

  function clearError(input) {
    input.classList.remove('has-error');
    input.removeAttribute('aria-invalid');
    var old = document.getElementById(input.id + '-error');
    if (old && old.parentNode) old.parentNode.removeChild(old);
  }
  function showError(input, msg) {
    clearError(input);
    input.classList.add('has-error');
    input.setAttribute('aria-invalid', 'true');
    var box = document.createElement('div');
    box.className = 'field-error';
    box.id = input.id + '-error';
    box.setAttribute('role', 'alert');
    box.textContent = msg;
    input.parentNode.insertBefore(box, input.nextSibling);
  }

  function initForm(form) {
    var fName = form.elements.card_name, fNum = form.elements.card_number, fExp = form.elements.card_expiry, fCvv = form.elements.card_cvv;
    var btn = document.getElementById('vp-submit');
    var brandEl = document.getElementById('vp-brand');
    var order = [fName, fNum, fExp, fCvv];
    var submitting = false;
    var label = btn ? btn.textContent : '';

    function updateBrand() {
      var d = digitsOnly(fNum.value);
      var b = detectBrand(d);
      if (brandEl) brandEl.textContent = b;
      fCvv.maxLength = b === 'American Express' ? 4 : (b ? 3 : 4);
      if (fCvv.value.length > fCvv.maxLength) fCvv.value = fCvv.value.slice(0, fCvv.maxLength);
    }

    fNum.addEventListener('input', function () { fNum.value = formatNumber(fNum.value); updateBrand(); });
    fExp.addEventListener('input', function (ev) {
      var d = digitsOnly(fExp.value).slice(0, 4);
      var deleting = ev && ev.inputType && ev.inputType.indexOf('delete') === 0;
      fExp.value = d.length >= 3 ? d.slice(0, 2) + '/' + d.slice(2) : (d.length === 2 && !deleting ? d + '/' : d);
    });
    fCvv.addEventListener('input', function () { fCvv.value = digitsOnly(fCvv.value).slice(0, fCvv.maxLength || 4); });
    order.forEach(function (el) { el.addEventListener('input', function () { clearError(el); }); });
    updateBrand();

    function release() {
      submitting = false;
      if (btn) { btn.disabled = false; btn.textContent = label; }
    }

    form.addEventListener('submit', function (ev) {
      if (submitting) { ev.preventDefault(); return; }   // double clic / Entrée répétée : une seule requête part
      var res = validate({ card_name: fName.value, card_number: fNum.value, card_expiry: fExp.value, card_cvv: fCvv.value });
      var first = null;
      order.forEach(function (el) {
        clearError(el);
        if (res.errors[el.name]) { showError(el, res.errors[el.name]); if (!first) first = el; }
      });
      if (first) { ev.preventDefault(); first.focus(); return; }
      submitting = true;
      if (btn) { btn.disabled = true; btn.textContent = 'Traitement…'; }
    });

    // Retour arrière du navigateur (page restaurée depuis le cache) : on réactive le bouton et on efface les champs sensibles
    window.addEventListener('pageshow', function (ev) {
      if (ev.persisted) { fNum.value = ''; fCvv.value = ''; updateBrand(); release(); }
    });
  }

  function init() {
    var form = document.getElementById('vp-form');
    if (form) initForm(form);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
