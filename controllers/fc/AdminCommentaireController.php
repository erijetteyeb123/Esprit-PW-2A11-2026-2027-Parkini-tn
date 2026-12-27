<?php
require_once __DIR__ . '/ForumController.php';

// Back office : modération des commentaires
class AdminCommentaireController extends ForumController
{
    public function index(): void
    {
        $errors = [];
        $q = lireTexte($_GET, 'q');
        if (mb_strlen($q) > 100) { $errors['q'] = 'La recherche ne doit pas dépasser 100 caractères.'; $q = ''; }
        $idPub = validerId($_GET['publication'] ?? null) ?? 0;

        $sql = "SELECT c.*, u.username AS auteur, p.titre AS titre_publication
                FROM commentaire c
                JOIN users u ON u.id = c.id_user
                JOIN publication p ON p.id_publication = c.id_publication
                WHERE 1=1";
        $params = [];
        if ($q !== '')  { $sql .= " AND (c.contenu LIKE :q OR u.username LIKE :q)"; $params[':q'] = '%' . $q . '%'; }
        if ($idPub > 0) { $sql .= " AND c.id_publication = :p"; $params[':p'] = $idPub; }
        $stmt = $this->db->prepare($sql . " ORDER BY c.date_creation DESC, c.id_commentaire DESC");
        $stmt->execute($params);
        $commentaires = array_map(fn(array $r) => Commentaire::fromArray($r), $stmt->fetchAll());

        $pageTitle = 'Gestion des commentaires';
        $currentPage = 'commentaire';
        require __DIR__ . '/../../views/fc/back/commentaire/liste.php';
    }

    public function supprimer(): void
    {
        $id = validerId($_POST['id'] ?? null);
        $this->csrfOuRedirection('admin', 'commentaire', 'index');
        if ($id && $this->trouverCommentaire($id)) {
            $this->db->prepare("DELETE FROM commentaire WHERE id_commentaire = :id")->execute([':id' => $id]);
            setFlash('succes', 'Commentaire supprimé.');
        } else {
            setFlash('erreur', 'Commentaire introuvable.');
        }
        fcRedirect('admin', 'commentaire', 'index');
    }
}
