<?php
/**
 * includes/avatar_helper.php - Photo de profil SANS colonne en base de données.
 * La photo d'un utilisateur est un fichier uploads/avatars/u{ID}_{aléatoire}.{ext}
 * (le plus récent est utilisé). S'il n'y en a pas : image par défaut.
 */
require_once __DIR__ . '/../config/app.php';

const AVATAR_EXTENSIONS = ['jpg', 'png', 'webp', 'gif'];

/** Dossier des photos (avec "/" final). */
function avatar_dir(): string
{
    return __DIR__ . '/../uploads/avatars/';
}

/** Tous les fichiers photo de cet utilisateur (noms de fichiers), du plus récent au plus ancien. */
function avatar_files_for_user(int $userId): array
{
    $dir = avatar_dir();
    if (!is_dir($dir)) {
        return [];
    }
    $found = [];
    foreach (scandir($dir) as $f) {
        if (preg_match('/^u' . $userId . '_[a-f0-9]{16}\.(' . implode('|', AVATAR_EXTENSIONS) . ')$/', $f)) {
            $found[$f] = filemtime($dir . $f);
        }
    }
    arsort($found);
    return array_keys($found);
}

function has_custom_avatar(int $userId): bool
{
    return !empty(avatar_files_for_user($userId));
}

/** URL de la photo de l'utilisateur, ou de l'image par défaut. */
function avatar_url_for_user(int $userId): string
{
    $files = avatar_files_for_user($userId);
    if ($files) {
        return 'uploads/avatars/' . $files[0] . '?v=' . filemtime(avatar_dir() . $files[0]); // ?v= : évite le cache
    }
    return DEFAULT_AVATAR;
}

/** Taille max réellement acceptée : la plus petite entre notre limite et celle de php.ini (upload_max_filesize). */
function avatar_max_bytes(): int
{
    $ini = trim((string) ini_get('upload_max_filesize'));
    $n = (int) $ini;
    switch (strtolower(substr($ini, -1))) {
        case 'g': $n *= 1024; // no break
        case 'm': $n *= 1024; // no break
        case 'k': $n *= 1024;
    }
    return ($n > 0) ? min(AVATAR_MAX_SIZE, $n) : AVATAR_MAX_SIZE;
}

/** Taille max en Mo, pour les messages (ex. "5" ou "2"). */
function avatar_max_mb(): string
{
    return rtrim(rtrim(number_format(avatar_max_bytes() / 1048576, 1, '.', ''), '0'), '.');
}
