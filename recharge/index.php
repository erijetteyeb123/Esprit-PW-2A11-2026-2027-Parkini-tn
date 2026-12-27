<?php
/** index.php (racine) - redirige vers le frontoffice. Le backoffice a sa propre adresse : backoffice/index.php */
$q = $_SERVER['QUERY_STRING'] ?? '';
header('Location: frontoffice/index.php' . ($q !== '' ? '?' . $q : ''));
exit;
