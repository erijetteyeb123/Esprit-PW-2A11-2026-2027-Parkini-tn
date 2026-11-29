/* Contrôle de saisie côté client (sans HTML5 natif : novalidate) – le serveur revalide toujours. */
(function () {
  var NAME = /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ '\-]{1,59}$/;
  var rules = {
    required: function (v) { return v.trim() !== '' || 'Champ obligatoire.'; },
    name: function (v) { return NAME.test(v.trim()) || 'Seulement des lettres (2 à 60 caractères).'; },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Adresse e-mail invalide.'; },
    phone: function (v) { return /^(\+216)?[0-9]{8}$/.test(v.replace(/\s+/g, '')) || 'Téléphone invalide (8 chiffres).'; },
    text3: function (v) { v = v.trim(); return (v.length >= 3 && v.length <= 100) || 'Entre 3 et 100 caractères.'; },
    positive: function (v) { return (v !== '' && !isNaN(v) && parseFloat(v) >= 0) || 'Nombre positif requis.'; },
    pastdate: function (v) {
      if (!v) return 'Date obligatoire.';
      return new Date(v) <= new Date() || 'La date ne peut pas être dans le futur.';
    }
  };

  function check(input, form) {
    var rule = input.getAttribute('data-rule');
    if (!rule) return true;
    var res;
    if (rule.indexOf('after:') === 0) {
      var other = form.elements[rule.split(':')[1]];
      res = input.value === '' ? 'Champ obligatoire.' :
            (other && other.value && input.value <= other.value ? 'Doit être après l\'heure de début.' : true);
    } else {
      res = rules[rule](input.value);
    }
    var holder = input.parentNode, old = holder.querySelector('.field-error.js');
    if (old) old.remove();
    input.classList.remove('has-error');
    if (res !== true) {
      input.classList.add('has-error');
      var d = document.createElement('div');
      d.className = 'field-error js'; d.textContent = res;
      holder.appendChild(d);
      return false;
    }
    return true;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var inputs = form.querySelectorAll('[data-rule]');
    inputs.forEach(function (i) { i.addEventListener('blur', function () { check(i, form); }); });
    form.addEventListener('submit', function (ev) {
      var ok = true, first = null;
      inputs.forEach(function (i) { if (!check(i, form)) { ok = false; first = first || i; } });
      if (!ok) { ev.preventDefault(); first.focus(); }
    });
  });
})();
