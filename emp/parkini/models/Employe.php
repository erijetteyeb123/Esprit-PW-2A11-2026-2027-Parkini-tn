<?php
class Employe
{
    public const STATUTS = ['actif', 'conge', 'inactif'];

    private static function db(): PDO { return Database::get(); }

    public static function all(string $search = ''): array
    {
        $sql = 'SELECT * FROM employe';
        $p = [];
        if ($search !== '') {
            $sql .= ' WHERE nom LIKE :s OR prenom LIKE :s OR email LIKE :s OR fonction LIKE :s';
            $p['s'] = "%$search%";
        }
        $st = self::db()->prepare($sql . ' ORDER BY nom, prenom');
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = self::db()->prepare('SELECT * FROM employe WHERE id_employe = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function emailExists(string $email, int $exceptId = 0): bool
    {
        $st = self::db()->prepare('SELECT COUNT(*) FROM employe WHERE email = ? AND id_employe <> ?');
        $st->execute([$email, $exceptId]);
        return (int)$st->fetchColumn() > 0;
    }

    private static function params(array $d): array
    {
        return [$d['nom'], $d['prenom'], $d['email'], $d['telephone'], $d['fonction'],
                $d['salaire'], $d['date_embauche'], $d['statut']];
    }

    public static function create(array $d): int
    {
        $st = self::db()->prepare('INSERT INTO employe (nom,prenom,email,telephone,fonction,salaire,date_embauche,statut) VALUES (?,?,?,?,?,?,?,?)');
        $st->execute(self::params($d));
        return (int)self::db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $st = self::db()->prepare('UPDATE employe SET nom=?,prenom=?,email=?,telephone=?,fonction=?,salaire=?,date_embauche=?,statut=? WHERE id_employe=?');
        $st->execute(array_merge(self::params($d), [$id]));
    }

    public static function delete(int $id): void
    {
        self::db()->prepare('DELETE FROM employe WHERE id_employe = ?')->execute([$id]);
    }

    public static function count(): int
    {
        return (int)self::db()->query('SELECT COUNT(*) FROM employe')->fetchColumn();
    }

    public static function validate(array $d, int $id = 0): array
    {
        $err = [];
        $name = '/^[\p{L}][\p{L} \'\-]{1,59}$/u';
        if (!preg_match($name, $d['nom'] ?? ''))    $err['nom'] = 'Nom invalide (2 à 60 lettres).';
        if (!preg_match($name, $d['prenom'] ?? '')) $err['prenom'] = 'Prénom invalide (2 à 60 lettres).';

        $email = $d['email'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = 'Adresse e-mail invalide.';
        elseif (self::emailExists($email, $id))         $err['email'] = 'Cet e-mail est déjà utilisé.';

        if (!preg_match('/^(\+216)?[0-9]{8}$/', preg_replace('/\s+/', '', $d['telephone'] ?? '')))
            $err['telephone'] = 'Téléphone tunisien invalide (8 chiffres, +216 optionnel).';

        $f = trim($d['fonction'] ?? '');
        if (mb_strlen($f) < 3 || mb_strlen($f) > 80) $err['fonction'] = 'Fonction requise (3 à 80 caractères).';

        $s = $d['salaire'] ?? '';
        if (!is_numeric($s) || (float)$s < 0 || (float)$s > 100000) $err['salaire'] = 'Salaire invalide (nombre positif).';

        $dt = DateTime::createFromFormat('Y-m-d', $d['date_embauche'] ?? '');
        if (!$dt || $dt->format('Y-m-d') !== $d['date_embauche']) $err['date_embauche'] = 'Date invalide.';
        elseif ($dt > new DateTime('today')) $err['date_embauche'] = 'La date d\'embauche ne peut pas être dans le futur.';

        if (!in_array($d['statut'] ?? '', self::STATUTS, true)) $err['statut'] = 'Statut invalide.';
        return $err;
    }

    public static function clean(array $in): array
    {
        return [
            'nom' => trim($in['nom'] ?? ''), 'prenom' => trim($in['prenom'] ?? ''),
            'email' => strtolower(trim($in['email'] ?? '')),
            'telephone' => preg_replace('/\s+/', '', $in['telephone'] ?? ''),
            'fonction' => trim($in['fonction'] ?? ''), 'salaire' => trim($in['salaire'] ?? ''),
            'date_embauche' => trim($in['date_embauche'] ?? ''), 'statut' => $in['statut'] ?? '',
        ];
    }
}
