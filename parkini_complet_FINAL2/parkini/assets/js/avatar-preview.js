/* Aperçu immédiat de la photo choisie (avant l'envoi) */
(function () {
  var input = document.getElementById('avatar');
  var img = document.getElementById('avatar-preview');
  if (!input || !img) return;
  input.addEventListener('change', function () {
    var f = input.files && input.files[0];
    if (f && f.type.indexOf('image/') === 0) {
      img.src = URL.createObjectURL(f);
    }
  });
})();
