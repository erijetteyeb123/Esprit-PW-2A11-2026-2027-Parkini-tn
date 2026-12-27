<?php
/** includes/helpers.php - Petites fonctions d'affichage + messages flash */
require_once __DIR__ . '/config.php';

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function money($v): string
{
    return number_format((float) $v, 3, ',', ' ') . ' ' . DEVISE;
}

function date_fr(?string $date): string
{
    return $date ? date('d/m/Y H:i', strtotime($date)) : '—';
}

function statut_label(string $statut): string
{
    return STATUTS_BORNE[$statut] ?? STATUTS_SESSION[$statut] ?? $statut;
}

function badge_class(string $statut): string
{
    $classes = [
        'disponible' => 'badge-ok',   'terminee' => 'badge-ok',
        'occupee'    => 'badge-busy', 'en_cours' => 'badge-busy',
        'maintenance' => 'badge-warn',
        'hors_service' => 'badge-off',
    ];
    return $classes[$statut] ?? 'badge-user';
}

// ================= FLASH MESSAGES =================
function flash(string $type, string $message): void
{
    $_SESSION['rc_flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $f = $_SESSION['rc_flash'] ?? null;
    unset($_SESSION['rc_flash']);
    return $f;
}

/** 135 -> "2 h 15 min" */
function duree_fr(int $minutes): string
{
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h > 0 ? $h . ' h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . ' min' : $m . ' min';
}
