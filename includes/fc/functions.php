<?php
// Fonctions du module Forum & Communauté (réutilise e(), flash et CSRF du module Micro-mobilité)
require_once __DIR__ . '/../mm/functions.php';

const FC_CATEGORIES = [
    'general'  => 'Général',
    'astuces'  => 'Astuces',
    'parking'  => 'Parkings',
    'recharge' => 'Recharge',
    'mobilite' => 'Mobilité',
    'annonces' => 'Annonces',
];

// Réactions façon Facebook : clé => [emoji, libellé]
const FC_REACTIONS = [
    'like'  => ['👍', 'J’aime'],
    'love'  => ['❤️', 'J’adore'],
    'haha'  => ['😂', 'Haha'],
    'wow'   => ['😮', 'Waouh'],
    'sad'   => ['😢', 'Triste'],
    'angry' => ['😡', 'Grrr'],
];

function fcRedirect(string $zone, string $controller, string $action, array $params = []): void
{
    $params = array_merge(['action' => $zone === 'admin' ? 'fc_admin' : 'fc', 'c' => $controller, 'a' => $action], $params);
    header('Location: index.php?' . http_build_query($params));
    exit;
}

function fcDate(string $date): string
{
    $t = strtotime($date);
    return $t ? date('d/m/Y H:i', $t) : '';
}

// Valide le formulaire d'une publication : [erreurs, valeurs nettoyées]
function validerPublication(array $src): array
{
    $v = ['titre' => lireTexte($src, 'titre'), 'categorie' => lireTexte($src, 'categorie'), 'contenu' => trim((string) ($src['contenu'] ?? ''))];
    $err = [];
    $l = mb_strlen($v['titre']);
    if ($l === 0) { $err['titre'] = 'Le titre est obligatoire.'; }
    elseif ($l < 5 || $l > 120) { $err['titre'] = 'Le titre doit contenir entre 5 et 120 caractères.'; }
    if (!isset(FC_CATEGORIES[$v['categorie']])) { $err['categorie'] = 'Catégorie invalide.'; }
    $l = mb_strlen($v['contenu']);
    if ($l === 0) { $err['contenu'] = 'Le contenu est obligatoire.'; }
    elseif ($l < 10 || $l > 2000) { $err['contenu'] = 'Le contenu doit contenir entre 10 et 2000 caractères.'; }
    return [$err, $v];
}

// Valide un commentaire : message d'erreur ou null
function validerCommentaire(string $texte): ?string
{
    $l = mb_strlen($texte);
    if ($l === 0) { return 'Le commentaire est obligatoire.'; }
    if ($l < 2 || $l > 500) { return 'Le commentaire doit contenir entre 2 et 500 caractères.'; }
    return null;
}
