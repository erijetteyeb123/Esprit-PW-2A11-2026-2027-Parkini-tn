<?php
/** views/layout.php - Frontoffice. Expects: $title, $content */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php $css = 'front'; include __DIR__ . '/../includes/head.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<main>
<?= $content ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
