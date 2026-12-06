/* Bouton « Imprimer » du reçu (la CSP interdit les onclick inline) */
document.querySelectorAll('[data-print]').forEach(function (b) {
  b.addEventListener('click', function () { window.print(); });
});
