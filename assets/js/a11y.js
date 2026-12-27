/* Accessibilité : compléments ARIA appliqués aux formulaires (champs obligatoires, erreurs, boutons icône) */
(function () {
  var OPTIONNEL = /facultatif|optionnel|optional|vide|inchang|keep the current/i;
  document.querySelectorAll('form').forEach(function (f) {
    if ((f.getAttribute('method') || '').toLowerCase() !== 'post') return;
    f.querySelectorAll('input,select,textarea').forEach(function (c) {
      if (/^(hidden|submit|button|checkbox|radio|file)$/.test(c.type)) return;
      var lab = c.id && f.querySelector('label[for="' + c.id + '"]');
      var txt = (lab ? lab.textContent : c.getAttribute('aria-label') || '') + ' ' + (c.getAttribute('placeholder') || '');
      if (!OPTIONNEL.test(txt) && !c.hasAttribute('aria-required')) c.setAttribute('aria-required', 'true');
    });
  });
  // un champ en erreur est relié à son message (aria-invalid + aria-describedby)
  document.querySelectorAll('.field-error').forEach(function (m) {
    var id = (m.id || '').replace(/-error$/, '');
    var c = id && (document.getElementById(id) || document.getElementsByName(id)[0]);
    if (c) { c.setAttribute('aria-invalid', 'true'); if (m.id) c.setAttribute('aria-describedby', m.id); }
  });
  // messages dynamiques annoncés par les lecteurs d'écran
  document.querySelectorAll('.alert:not([role])').forEach(function (a) { a.setAttribute('role', 'status'); });
  // boutons sans nom accessible : reprennent leur title
  document.querySelectorAll('button:not([aria-label]),a[href]:not([aria-label])').forEach(function (b) {
    if (!b.textContent.trim() && b.title) b.setAttribute('aria-label', b.title);
  });
})();
