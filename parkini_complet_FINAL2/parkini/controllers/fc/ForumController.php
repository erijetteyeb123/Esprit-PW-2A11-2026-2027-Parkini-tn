<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/fc/Publication.php';
require_once __DIR__ . '/../../models/fc/Commentaire.php';

// Forum côté utilisateur : lire, publier, commenter. Chaque membre gère ses propres contenus ;
// l'administrateur peut aussi supprimer n'importe quel contenu.
// Les contrôleurs du back office héritent de celui-ci (requêtes et règles partagées).
class ForumController
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- Requêtes partagées ----------
    protected function userId(): int { return (int) ($_SESSION['user_id'] ?? 0); }
    protected function estAdmin(): bool { return ($_SESSION['role'] ?? '') === 'admin'; }

    private const SELECT_PUBLICATION =
        "SELECT p.*, u.username AS auteur,
                (SELECT COUNT(*) FROM commentaire c WHERE c.id_publication = p.id_publication) AS nb_commentaires,
                (SELECT COUNT(*) FROM reaction r WHERE r.id_publication = p.id_publication) AS nb_reactions
         FROM publication p JOIN users u ON u.id = p.id_user";

    /** @return Publication[] */
    protected function listerPublications(string $q = '', string $categorie = '', string $statut = ''): array
    {
        $sql = self::SELECT_PUBLICATION . " WHERE 1=1";
        $p = [];
        if ($q !== '')         { $sql .= " AND (p.titre LIKE :q OR p.contenu LIKE :q OR u.username LIKE :q)"; $p[':q'] = '%' . $q . '%'; }
        if ($categorie !== '') { $sql .= " AND p.categorie = :c"; $p[':c'] = $categorie; }
        if ($statut !== '')    { $sql .= " AND p.statut = :s"; $p[':s'] = $statut; }
        $stmt = $this->db->prepare($sql . " ORDER BY p.date_creation DESC, p.id_publication DESC");
        $stmt->execute($p);
        return array_map(fn(array $r) => Publication::fromArray($r), $stmt->fetchAll());
    }

    protected function trouverPublication(int $id): ?Publication
    {
        $stmt = $this->db->prepare(self::SELECT_PUBLICATION . " WHERE p.id_publication = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Publication::fromArray($row) : null;
    }

    /** @return Commentaire[] commentaires d'une publication (Commentaire.id_publication = Publication.id_publication) */
    protected function commentairesDe(int $idPublication): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.username AS auteur FROM commentaire c JOIN users u ON u.id = c.id_user
             WHERE c.id_publication = :id ORDER BY c.date_creation ASC, c.id_commentaire ASC"
        );
        $stmt->execute([':id' => $idPublication]);
        return array_map(fn(array $r) => Commentaire::fromArray($r), $stmt->fetchAll());
    }

    protected function trouverCommentaire(int $id): ?Commentaire
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.username AS auteur FROM commentaire c JOIN users u ON u.id = c.id_user WHERE c.id_commentaire = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Commentaire::fromArray($row) : null;
    }

    /** Résumé des réactions : id_publication => ['counts' => [type => n], 'total' => n, 'mine' => type|null] */
    protected function resumeReactions(array $ids): array
    {
        $res = [];
        if (empty($ids)) { return $res; }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id_publication, type, COUNT(*) AS n FROM reaction WHERE id_publication IN ($in) GROUP BY id_publication, type");
        $stmt->execute(array_values($ids));
        foreach ($stmt->fetchAll() as $r) {
            $res[(int) $r['id_publication']]['counts'][$r['type']] = (int) $r['n'];
            $res[(int) $r['id_publication']]['total'] = ($res[(int) $r['id_publication']]['total'] ?? 0) + (int) $r['n'];
        }
        $stmt = $this->db->prepare("SELECT id_publication, type FROM reaction WHERE id_user = ? AND id_publication IN ($in)");
        $stmt->execute(array_merge([$this->userId()], array_values($ids)));
        foreach ($stmt->fetchAll() as $r) {
            $res[(int) $r['id_publication']]['mine'] = $r['type'];
        }
        return $res;
    }

    protected function csrfOuRedirection(string $zone, string $c, string $a, array $params = []): void
    {
        if (!csrfValide()) {
            setFlash('erreur', 'Session expirée, veuillez réessayer.');
            fcRedirect($zone, $c, $a, $params);
        }
    }

    // ---------- Pages ----------
    public function index(): void
    {
        $errors = [];
        $q = lireTexte($_GET, 'q');
        if (mb_strlen($q) > 100) { $errors['q'] = 'La recherche ne doit pas dépasser 100 caractères.'; $q = ''; }
        $categorie = lireTexte($_GET, 'categorie');
        if ($categorie !== '' && !isset(FC_CATEGORIES[$categorie])) { $errors['categorie'] = 'Catégorie invalide.'; $categorie = ''; }

        $publications = $this->listerPublications($q, $categorie, 'publie');
        $reactions = $this->resumeReactions(array_map(fn(Publication $p) => $p->getIdPublication(), $publications));
        $pageTitle = 'Forum & Communauté - Parkini TN';
        require __DIR__ . '/../../views/fc/front/liste.php';
    }

    public function voir(): void
    {
        $id = validerId($_GET['id'] ?? null);
        $publication = $id ? $this->trouverPublication($id) : null;
        if (!$publication || ($publication->getStatut() !== 'publie' && !$this->estAdmin() && $publication->getIdUser() !== $this->userId())) {
            setFlash('erreur', 'Publication introuvable.');
            fcRedirect('front', 'forum', 'index');
        }
        $commentaires = $this->commentairesDe($publication->getIdPublication());
        $reactions = $this->resumeReactions([$publication->getIdPublication()]);
        $errC = $_SESSION['fc_err_commentaire'] ?? null;
        $oldC = $_SESSION['fc_old_commentaire'] ?? '';
        unset($_SESSION['fc_err_commentaire'], $_SESSION['fc_old_commentaire']);
        $pageTitle = $publication->getTitre() . ' - Forum';
        require __DIR__ . '/../../views/fc/front/detail.php';
    }

    public function ajouter(): void
    {
        $errors = [];
        $valeurs = ['titre' => '', 'categorie' => 'general', 'contenu' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfOuRedirection('front', 'forum', 'ajouter');
            [$errors, $valeurs] = validerPublication($_POST);
            if (empty($errors)) {
                $stmt = $this->db->prepare("INSERT INTO publication (id_user, titre, contenu, categorie) VALUES (:u, :t, :c, :k)");
                $stmt->execute([':u' => $this->userId(), ':t' => $valeurs['titre'], ':c' => $valeurs['contenu'], ':k' => $valeurs['categorie']]);
                setFlash('succes', 'Votre publication a été ajoutée.');
                fcRedirect('front', 'forum', 'voir', ['id' => (int) $this->db->lastInsertId()]);
            }
        }
        $mode = 'ajout'; $publication = null;
        $pageTitle = 'Nouvelle publication - Forum';
        require __DIR__ . '/../../views/fc/front/form.php';
    }

    public function modifier(): void
    {
        $id = validerId($_GET['id'] ?? $_POST['id'] ?? null);
        $publication = $id ? $this->trouverPublication($id) : null;
        if (!$publication || $publication->getIdUser() !== $this->userId()) {
            setFlash('erreur', 'Vous ne pouvez modifier que vos propres publications.');
            fcRedirect('front', 'forum', 'index');
        }
        $errors = [];
        $valeurs = ['titre' => $publication->getTitre(), 'categorie' => $publication->getCategorie(), 'contenu' => $publication->getContenu()];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrfOuRedirection('front', 'forum', 'modifier', ['id' => $id]);
            [$errors, $valeurs] = validerPublication($_POST);
            if (empty($errors)) {
                $stmt = $this->db->prepare("UPDATE publication SET titre = :t, contenu = :c, categorie = :k, date_modification = NOW() WHERE id_publication = :id AND id_user = :u");
                $stmt->execute([':t' => $valeurs['titre'], ':c' => $valeurs['contenu'], ':k' => $valeurs['categorie'], ':id' => $id, ':u' => $this->userId()]);
                setFlash('succes', 'Publication modifiée.');
                fcRedirect('front', 'forum', 'voir', ['id' => $id]);
            }
        }
        $mode = 'edition';
        $pageTitle = 'Modifier la publication - Forum';
        require __DIR__ . '/../../views/fc/front/form.php';
    }

    public function supprimer(): void
    {
        $id = validerId($_POST['id'] ?? null);
        $this->csrfOuRedirection('front', 'forum', 'index');
        $publication = $id ? $this->trouverPublication($id) : null;
        if ($publication && ($publication->getIdUser() === $this->userId() || $this->estAdmin())) {
            // les commentaires sont supprimés avec la publication (ON DELETE CASCADE)
            $this->db->prepare("DELETE FROM publication WHERE id_publication = :id")->execute([':id' => $id]);
            setFlash('succes', 'Publication supprimée.');
        } else {
            setFlash('erreur', 'Suppression non autorisée.');
        }
        fcRedirect('front', 'forum', 'index');
    }

    public function commenter(): void
    {
        $id = validerId($_POST['id_publication'] ?? null);
        $this->csrfOuRedirection('front', 'forum', 'index');
        $publication = $id ? $this->trouverPublication($id) : null;
        if (!$publication || $publication->getStatut() !== 'publie') {
            setFlash('erreur', 'Publication introuvable.');
            fcRedirect('front', 'forum', 'index');
        }
        $texte = trim((string) ($_POST['contenu'] ?? ''));
        $erreur = validerCommentaire($texte);
        if ($erreur === null) {
            $stmt = $this->db->prepare("INSERT INTO commentaire (id_publication, id_user, contenu) VALUES (:p, :u, :c)");
            $stmt->execute([':p' => $id, ':u' => $this->userId(), ':c' => $texte]);
            setFlash('succes', 'Commentaire ajouté.');
        } else {
            $_SESSION['fc_err_commentaire'] = $erreur;
            $_SESSION['fc_old_commentaire'] = $texte;
        }
        fcRedirect('front', 'forum', 'voir', ['id' => $id]);
    }

    public function supprimerCommentaire(): void
    {
        $id = validerId($_POST['id'] ?? null);
        $commentaire = $id ? $this->trouverCommentaire($id) : null;
        $idPub = $commentaire ? $commentaire->getIdPublication() : 0;
        $this->csrfOuRedirection('front', 'forum', $idPub ? 'voir' : 'index', $idPub ? ['id' => $idPub] : []);
        if ($commentaire && ($commentaire->getIdUser() === $this->userId() || $this->estAdmin())) {
            $this->db->prepare("DELETE FROM commentaire WHERE id_commentaire = :id")->execute([':id' => $id]);
            setFlash('succes', 'Commentaire supprimé.');
        } else {
            setFlash('erreur', 'Suppression non autorisée.');
        }
        if ($idPub) {
            fcRedirect('front', 'forum', 'voir', ['id' => $idPub]);
        }
        fcRedirect('front', 'forum', 'index');
    }

    /** Ajoute, change ou retire (même réaction cliquée deux fois) la réaction de l'utilisateur sur une publication. */
    public function reagir(): void
    {
        $id = validerId($_POST['id_publication'] ?? null);
        $retour = ($_POST['retour'] ?? '') === 'voir' ? 'voir' : 'index';
        $params = $retour === 'voir' && $id ? ['id' => $id] : [];
        $this->csrfOuRedirection('front', 'forum', $retour, $params);

        $type = (string) ($_POST['type'] ?? '');
        $publication = $id ? $this->trouverPublication($id) : null;
        if (!$publication || $publication->getStatut() !== 'publie' || !isset(FC_REACTIONS[$type])) {
            setFlash('erreur', 'Réaction impossible.');
            fcRedirect('front', 'forum', 'index');
        }
        $stmt = $this->db->prepare("SELECT type FROM reaction WHERE id_publication = :p AND id_user = :u");
        $stmt->execute([':p' => $id, ':u' => $this->userId()]);
        $actuelle = $stmt->fetchColumn();
        if ($actuelle === $type) {
            $this->db->prepare("DELETE FROM reaction WHERE id_publication = :p AND id_user = :u")->execute([':p' => $id, ':u' => $this->userId()]);
        } else {
            $this->db->prepare("INSERT INTO reaction (id_publication, id_user, type) VALUES (:p, :u, :t) ON DUPLICATE KEY UPDATE type = VALUES(type)")
                     ->execute([':p' => $id, ':u' => $this->userId(), ':t' => $type]);
        }
        fcRedirect('front', 'forum', $retour, $params);
    }
}
