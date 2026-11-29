<?php
class Planning
{
    public const STATUTS = ['prevu', 'realise', 'annule'];

    private static function db(): PDO { return Database::get(); }

    /** Jointure : Planning.id_employe = Employe.id_employe */
    private const SELECT = 'SELECT p.*, e.nom, e.prenom, e.fonction
                            FROM planning p
                            JOIN employe e ON p.id_employe = e.id_employe';

    public static function all(int $idEmploye = 0, string $date = ''): array
    {
        $w = []; $p = [];
        if ($idEmploye > 0) { $w[] = 'p.id_employe = ?'; $p[] = $idEmploye; }
        if ($date !== '')   { $w[] = 'p.date = ?';       $p[] = $date; }
        $sql = self::SELECT . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY p.date DESC, p.heure_debut';
        $st = self::db()->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function upcomingByEmploye(int $id): array
    {
        $st = self::db()->prepare(self::SELECT . ' WHERE p.id_employe = ? AND p.date >= CURDATE() AND p.statut <> "annule" ORDER BY p.date, p.heure_debut');
        $st->execute([$id]);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = self::db()->prepare(self::SELECT . ' WHERE p.id_planning = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function create(array $d): int
    {
        $st = self::db()->prepare('INSERT INTO planning (id_employe,nom_parking,date,heure_debut,heure_fin,statut) VALUES (?,?,?,?,?,?)');
        $st->execute([$d['id_employe'], $d['nom_parking'], $d['date'], $d['heure_debut'], $d['heure_fin'], $d['statut']]);
        return (int)self::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $st = self::db()->prepare('UPDATE planning SET id_employe=?,nom_parking=?,date=?,heure_debut=?,heure_fin=?,statut=? WHERE id_planning=?');
        $st->execute([$d['id_employe'], $d['nom_parking'], $d['date'], $d['heure_debut'], $d['heure_fin'], $d['statut'], $id]);
    }

    public static function delete(int $id): void
    {
        self::db()->prepare('DELETE FROM planning WHERE id_planning = ?')->execute([$id]);
    }

    public static function count(string $where = '1'): int
    {
        return (int)self::db()->query("SELECT COUNT(*) FROM planning WHERE $where")->fetchColumn();
    }

    /** Chevauchement d'horaires pour le même employé le même jour */
    public static function overlaps(array $d, int $exceptId = 0): bool
    {
        $st = self::db()->prepare('SELECT COUNT(*) FROM planning
            WHERE id_employe = ? AND date = ? AND statut <> "annule" AND id_planning <> ?
              AND heure_debut < ? AND heure_fin > ?');
        $st->execute([$d['id_employe'], $d['date'], $exceptId, $d['heure_fin'], $d['heure_debut']]);
        return (int)$st->fetchColumn() > 0;
    }

    public static function clean(array $in): array
    {
        return [
            'id_employe' => (int)($in['id_employe'] ?? 0),
            'nom_parking' => trim($in['nom_parking'] ?? ''),
            'date' => trim($in['date'] ?? ''),
            'heure_debut' => substr(trim($in['heure_debut'] ?? ''), 0, 5),
            'heure_fin' => substr(trim($in['heure_fin'] ?? ''), 0, 5),
            'statut' => $in['statut'] ?? '',
        ];
    }

    public static function validate(array $d, int $id = 0): array
    {
        $err = [];
        if ($d['id_employe'] <= 0 || !Employe::find($d['id_employe'])) $err['id_employe'] = 'Choisissez un employé valide.';

        $n = $d['nom_parking'];
        if (mb_strlen($n) < 3 || mb_strlen($n) > 100) $err['nom_parking'] = 'Nom du parking requis (3 à 100 caractères).';

        $dt = DateTime::createFromFormat('Y-m-d', $d['date']);
        if (!$dt || $dt->format('Y-m-d') !== $d['date']) $err['date'] = 'Date invalide.';

        $re = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/';
        if (!preg_match($re, $d['heure_debut'])) $err['heure_debut'] = 'Heure de début invalide.';
        if (!preg_match($re, $d['heure_fin']))   $err['heure_fin'] = 'Heure de fin invalide.';
        if (empty($err['heure_debut']) && empty($err['heure_fin']) && $d['heure_fin'] <= $d['heure_debut']) $err['heure_fin'] = 'L\'heure de fin doit être après l\'heure de début.';

        if (!in_array($d['statut'], self::STATUTS, true)) $err['statut'] = 'Statut invalide.';

        if (!$err && self::overlaps($d, $id)) $err['heure_debut'] = 'Cet employé a déjà un créneau qui chevauche cet horaire.';
        return $err;
    }
}
