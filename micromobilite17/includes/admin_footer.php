        </div>
    </div>
</div>
<?php
// Formulaire affiché dans une fenêtre modale par-dessus la page (défini par le contrôleur)
if (!empty($modal)) {
    extract($modal['vars']);
    require $modal['vue'];
}
?>
