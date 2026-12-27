/* Indicateur de force du mot de passe + vérification de la confirmation */
(function () {
  var pwd = document.getElementById('password') || document.getElementById('new_password');
  var confirmInput = document.getElementById('password_confirm') || document.getElementById('new_password_confirm');
  var bar = document.getElementById('pwd-bar');
  var label = document.getElementById('pwd-label');
  var tips = document.getElementById('pwd-tips');
  var match = document.getElementById('pwd-match');
  var pwdIcon = document.getElementById('pwd-icon');
  var confirmIcon = document.getElementById('confirm-icon');

  function setIcon(el, input, state) {
    if (!el) return;
    el.className = 'field-icon ' + state;
    el.textContent = state === 'ok' ? '\u2713' : (state === 'ko' ? '\u2717' : '');
    if (input) input.classList.toggle('is-valid', state === 'ok');
    if (input) input.classList.toggle('is-invalid', state === 'ko');
  }
  if (!pwd || !bar || !label) return;

  var LEVELS = [
    { text: '',         cls: '',        pct: 0 },
    { text: 'Faible',   cls: 'weak',    pct: 33 },
    { text: 'Moyen',    cls: 'medium',  pct: 66 },
    { text: 'Fort',     cls: 'strong',  pct: 100 }
  ];

  function evaluate(v) {
    var checks = {
      length: v.length >= 8,
      lower:  /[a-z]/.test(v),
      upper:  /[A-Z]/.test(v),
      digit:  /\d/.test(v),
      symbol: /[^A-Za-z0-9]/.test(v)
    };
    var score = 0;
    if (checks.length) score++;
    if (checks.lower && checks.upper) score++;
    if (checks.digit) score++;
    if (checks.symbol) score++;
    if (v.length >= 12) score++;

    var level = 0;
    if (v.length > 0) {
      if (!checks.length || score <= 2) level = 1;       // faible
      else if (score === 3) level = 2;                   // moyen
      else level = 3;                                    // fort
    }
    return { level: level, checks: checks };
  }

  function update() {
    var r = evaluate(pwd.value);
    var lv = LEVELS[r.level];
    bar.className = 'pwd-bar-fill ' + lv.cls;
    bar.style.width = lv.pct + '%';
    label.textContent = lv.text ? 'Force : ' + lv.text : '';
    label.className = 'pwd-label ' + lv.cls;

    if (tips) {
      var missing = [];
      if (pwd.value.length > 0) {
        if (!r.checks.length) missing.push('8 caractères minimum');
        if (!(r.checks.lower && r.checks.upper)) missing.push('majuscules et minuscules');
        if (!r.checks.digit) missing.push('un chiffre');
        if (!r.checks.symbol) missing.push('un symbole (!@#...)');
      }
      tips.textContent = (missing.length && r.level < 3) ? 'Ajoutez : ' + missing.join(', ') : '';
    }
    // Icône dans le champ : ✓ si accepté (8+ caractères), ✗ sinon
    setIcon(pwdIcon, pwd, pwd.value === '' ? '' : (r.checks.length ? 'ok' : 'ko'));
    checkMatch();
  }

  function checkMatch() {
    if (!confirmInput || !match) return;
    if (confirmInput.value === '') { match.textContent = ''; match.className = 'pwd-match'; setIcon(confirmIcon, confirmInput, ''); return; }
    if (confirmInput.value === pwd.value) {
      match.textContent = '✓ Les mots de passe correspondent';
      match.className = 'pwd-match ok';
      setIcon(confirmIcon, confirmInput, 'ok');
    } else {
      match.textContent = '✗ Les mots de passe ne correspondent pas';
      match.className = 'pwd-match ko';
      setIcon(confirmIcon, confirmInput, 'ko');
    }
  }

  pwd.addEventListener('input', update);
  if (confirmInput) confirmInput.addEventListener('input', checkMatch);
  update();
})();
