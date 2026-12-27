<?php
function subscription_status_label(?string $status): string
{
    return [
        'en_attente' => 'En attente', 'paye' => 'Payé', 'refuse' => 'Refusé', 'annule' => 'Annulé',
        'actif' => 'Actif', 'expire' => 'Expiré', 'annule' => 'Annulé',
        'active' => 'Active', 'inactive' => 'Inactive',
    ][$status ?? ''] ?? '—';
}

function subscription_method_label(?string $method): string
{
    return ['carte' => 'Carte bancaire', 'virement' => 'Virement bancaire', 'sur_place' => 'Paiement sur place'][$method ?? ''] ?? '—';
}
