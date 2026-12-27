<?php
if (!empty($modal)) {
    extract($modal['vars']);
    require $modal['vue'];
}
?>
<script src="assets/js/form-errors.js"></script>
<?php if (!empty($avecCarte)): ?>
<script src="assets/vendor/leaflet/leaflet.js"></script>
<script src="assets/js/mm/carte-position.js"></script>
<script src="assets/js/mm/suivi-direct.js"></script>
<?php endif; ?>
<script src="assets/js/mm/modal.js"></script>
<?php
$content    = ob_get_clean();
$title      = $pageTitle ?? 'Micro-mobilité';
$activePage = 'mm_' . ($currentPage ?? 'dashboard');
$user       = (new AuthController())->findById((int) $_SESSION['user_id']);
$extraCss   = array_merge(['admin-micromobilite'], !empty($avecCarte) ? ['../vendor/leaflet/leaflet'] : []);
require __DIR__ . '/../../views/layout_admin.php';
