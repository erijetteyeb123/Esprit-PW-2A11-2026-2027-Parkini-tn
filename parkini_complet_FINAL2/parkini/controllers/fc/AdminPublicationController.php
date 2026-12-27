<?php
require_once __DIR__ . '/ForumController.php';

// Back office : modération des publications (masquer / afficher / supprimer)
class AdminPublicationController extends ForumController
{
    public function index(): void
    {
        $errors = [];
        $q = lireTexte($_GET, 'q');
        if (mb_strlen($q) > 100) { $errors['q'] = 'La recherche ne doit pas dépasser 100 caractères.'; $q = ''; }
        $categorie = lireTexte($_GET, 'categorie');
        if ($categorie !== '' && !isset(FC_CATEGORIES[$categorie])) { $errors['categorie'] = 'Catégorie invalide.'; $categorie = ''; }
        $statut = lireTexte($_GET, 'statut');
        if ($statut !== '' && !in_array($statut, ['publie', 'masque'], true)) { $errors['statut'] = 'Statut invalide.'; $statut = ''; }

        $publications = $this->listerPublications($q, $categorie, $statut);
        $stats = $this->db->query(
            "SELECT (SELECT COUNT(*) FROM publication) AS publications,
                    (SELECT COUNT(*) FROM publication WHERE statut = 'masque') AS masquees,
                    (SELECT COUNT(*) FROM commentaire) AS commentaires"
        )->fetch();
        $pageTitle = 'Gestion des publications';
        $currentPage = 'publication';
        require __DIR__ . '/../../views/fc/back/publication/liste.php';
    }

    public function statut(): void
    {
        $id = validerId($_POST['id'] ?? null);
        $this->csrfOuRedirection('admin', 'publication', 'index');
        $publication = $id ? $this->trouverPublication($id) : null;
        if ($publication) {
            $nouveau = $publication->getStatut() === 'publie' ? 'masque' : 'publie';
            $this->db->prepare("UPDATE publication SET statut = :s WHERE id_publication = :id")->execute([':s' => $nouveau, ':id' => $id]);
            setFlash('succes', $nouveau === 'masque' ? 'Publication masquée.' : 'Publication de nouveau visible.');
        } else {
            setFlash('erreur', 'Publication introuvable.');
        }
        fcRedirect('admin', 'publication', 'index');
    }

    public function supprimer(): void
    {
        $id = validerId($_POST['id'] ?? null);
        $this->csrfOuRedirection('admin', 'publication', 'index');
        if ($id && $this->trouverPublication($id)) {
            $this->db->prepare("DELETE FROM publication WHERE id_publication = :id")->execute([':id' => $id]);
            setFlash('succes', 'Publication supprimée avec ses commentaires.');
        } else {
            setFlash('erreur', 'Publication introuvable.');
        }
        fcRedirect('admin', 'publication', 'index');
    }
}
