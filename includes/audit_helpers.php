<?php
/** includes/audit_helpers.php - Aides d'affichage du module Audit Entretien */

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Classe CSS du badge selon le statut d'un entretien. */
function statut_badge_class(string $statut): string
{
    return ['planifie' => 'badge-planned', 'en_cours' => 'badge-progress', 'termine' => 'badge-ok', 'annule' => 'badge-ko'][$statut] ?? 'badge-user';
}

/** Classe CSS du badge selon la conformité d'un audit. */
function conformite_badge_class(string $c): string
{
    return ['conforme' => 'badge-ok', 'a_ameliorer' => 'badge-progress', 'non_conforme' => 'badge-ko'][$c] ?? 'badge-user';
}

function format_cout(float $v): string
{
    return number_format($v, 2, '.', ' ') . ' TND';
}
