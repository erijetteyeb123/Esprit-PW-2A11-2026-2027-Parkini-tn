<script src="assets/js/form-errors.js"></script>
<?php
$content    = ob_get_clean();
$title      = $pageTitle ?? 'Forum & Communauté';
$activePage = 'fc_' . ($currentPage ?? 'publication');
$user       = (new AuthController())->findById((int) $_SESSION['user_id']);
$extraCss   = ['admin-micromobilite', 'forum'];
require __DIR__ . '/../../views/layout_admin.php';
