<?php
// Formulaire affiché dans une fenêtre modale par-dessus la page (défini par le contrôleur)
if (!empty($modal)) {
    extract($modal['vars']);
    require $modal['vue'];
}
?>
<script src="assets/js/form-errors.js"></script>
<script src="assets/js/mm/modal.js"></script>
<script src="assets/js/mm/suivi-position.js"></script>
<?php
$content  = ob_get_clean();
$title    = $pageTitle ?? 'Micro-mobilité - Parkini TN';
$extraCss = ['micromobilite'];
require __DIR__ . '/../../views/layout.php';
