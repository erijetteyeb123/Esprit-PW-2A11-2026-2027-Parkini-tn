<?php
// Entité : un commentaire, lié à une publication par id_publication (clé étrangère).
// Attributs privés, getters/setters uniquement. Les champs après les colonnes viennent de jointures.
class Commentaire
{
    private int $id_commentaire = 0;
    private int $id_publication = 0;
    private int $id_user = 0;
    private string $contenu = '';
    private string $date_creation = '';
    private string $auteur = '';
    private string $titre_publication = '';

    public function getIdCommentaire(): int { return $this->id_commentaire; }
    public function setIdCommentaire(int $v): self { $this->id_commentaire = $v; return $this; }
    public function getIdPublication(): int { return $this->id_publication; }
    public function setIdPublication(int $v): self { $this->id_publication = $v; return $this; }
    public function getIdUser(): int { return $this->id_user; }
    public function setIdUser(int $v): self { $this->id_user = $v; return $this; }
    public function getContenu(): string { return $this->contenu; }
    public function setContenu(string $v): self { $this->contenu = $v; return $this; }
    public function getDateCreation(): string { return $this->date_creation; }
    public function setDateCreation(string $v): self { $this->date_creation = $v; return $this; }
    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $v): self { $this->auteur = $v; return $this; }
    public function getTitrePublication(): string { return $this->titre_publication; }
    public function setTitrePublication(string $v): self { $this->titre_publication = $v; return $this; }

    public static function fromArray(array $row): self
    {
        $o = new self();
        $o->id_commentaire = (int) ($row['id_commentaire'] ?? 0);
        $o->id_publication = (int) ($row['id_publication'] ?? 0);
        $o->id_user = (int) ($row['id_user'] ?? 0);
        $o->contenu = (string) ($row['contenu'] ?? '');
        $o->date_creation = (string) ($row['date_creation'] ?? '');
        $o->auteur = (string) ($row['auteur'] ?? '');
        $o->titre_publication = (string) ($row['titre_publication'] ?? '');
        return $o;
    }
}
