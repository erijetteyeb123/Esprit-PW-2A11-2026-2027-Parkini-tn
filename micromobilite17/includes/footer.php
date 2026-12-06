</main>
<footer class="site-footer">
    Parkini TN - Module 6 : Micro-mobilité (solution du dernier kilomètre)
</footer>
<?php
// Formulaire affiché dans une fenêtre modale par-dessus la page (défini par le contrôleur)
if (!empty($modal)) {
    extract($modal['vars']);
    require $modal['vue'];
}
?>
