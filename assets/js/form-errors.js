/* Efface le message d'erreur d'un champ dès que l'utilisateur recommence à le modifier */
(function () {
  function clear(e) {
    var el = e.target;
    if (!el || !el.getAttribute || el.getAttribute('aria-invalid') !== 'true') return;
    el.removeAttribute('aria-invalid');
    el.classList.remove('has-error');
    var box = document.getElementById(el.id + '-error');
    if (box && box.parentNode) box.parentNode.removeChild(box);
  }
  document.addEventListener('input', clear);
  document.addEventListener('change', clear);
})();
