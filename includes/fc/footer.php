<script src="assets/js/form-errors.js"></script>
<?php
$content  = ob_get_clean();
$title    = $pageTitle ?? 'Forum & Communauté - Parkini TN';
$extraCss = ['micromobilite', 'forum'];
require __DIR__ . '/../../views/layout.php';
