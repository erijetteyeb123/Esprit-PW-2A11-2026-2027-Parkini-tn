<?php
// Entité : une publication du forum (écrite par un utilisateur).
// Attributs privés, getters/setters uniquement. Les champs après les colonnes viennent de jointures.
class Publication
{
    private int $id_publication = 0;
    private int $id_user = 0;
    private string $titre = '';
    private string $contenu = '';
    private string $categorie = 'general';
    private string $statut = 'publie';
    private string $date_creation = '';
    private ?string $date_modification = null;
    private string $auteur = '';
    private int $nb_commentaires = 0;
    private int $nb_reactions = 0;

    public function getIdPublication(): int { return $this->id_publication; }
    public function setIdPublication(int $v): self { $this->id_publication = $v; return $this; }
    public function getIdUser(): int { return $this->id_user; }
    public function setIdUser(int $v): self { $this->id_user = $v; return $this; }
    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $v): self { $this->titre = $v; return $this; }
    public function getContenu(): string { return $this->contenu; }
    public function setContenu(string $v): self { $this->contenu = $v; return $this; }
    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $v): self { $this->categorie = $v; return $this; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $v): self { $this->statut = $v; return $this; }
    public function getDateCreation(): string { return $this->date_creation; }
    public function setDateCreation(string $v): self { $this->date_creation = $v; return $this; }
    public function getDateModification(): ?string { return $this->date_modification; }
    public function setDateModification(?string $v): self { $this->date_modification = $v; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $v): self { $this->auteur = $v; return $this; }
    public function getNbCommentaires(): int { return $this->nb_commentaires; }
    public function setNbCommentaires(int $v): self { $this->nb_commentaires = $v; return $this; }

    public function getNbReactions(): int { return $this->nb_reactions; }
    public function setNbReactions(int $v): self { $this->nb_reactions = $v; return $this; }

    public static function fromArray(array $row): self
    {
        $o = new self();
        $o->id_publication = (int) ($row['id_publication'] ?? 0);
        $o->id_user = (int) ($row['id_user'] ?? 0);
        $o->titre = (string) ($row['titre'] ?? '');
        $o->contenu = (string) ($row['contenu'] ?? '');
        $o->categorie = (string) ($row['categorie'] ?? 'general');
        $o->statut = (string) ($row['statut'] ?? 'publie');
        $o->date_creation = (string) ($row['date_creation'] ?? '');
        $o->date_modification = isset($row['date_modification']) ? (string) $row['date_modification'] : null;
        $o->auteur = (string) ($row['auteur'] ?? '');
        $o->nb_commentaires = (int) ($row['nb_commentaires'] ?? 0);
        $o->nb_reactions = (int) ($row['nb_reactions'] ?? 0);
        return $o;
    }
}
