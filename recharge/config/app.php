<?php
/** config/app.php - Réglages du module recharge */

const DEVISE = 'DT';
const NOM_MAX = 30;   // longueur maximale du nom du conducteur

const TYPES_PRISE = ['Type 1', 'Type 2', 'CCS Combo 2', 'CHAdeMO'];

const STATUTS_BORNE = [
    'disponible'   => 'Disponible',
    'occupee'      => 'Occupée',
    'maintenance'  => 'En maintenance',
    'hors_service' => 'Hors service',
];

const STATUTS_SESSION = [
    'en_cours' => 'En cours',
    'terminee' => 'Terminée',
];

// ================= RÈGLES MÉTIER AVANCÉES =================

// R2 - Cohérence de l'énergie : kWh <= puissance (kW) x durée (h) x marge
const CONTROLE_COHERENCE = true;   // mettre false pour une démonstration rapide
const COHERENCE_MARGE    = 1.10;

// R3 - Tarification horaire : l'énergie est facturée selon l'heure de la journée
const TARIF_TRANCHES = [
    ['debut' => 22, 'fin' => 6,  'coef' => 0.80, 'label' => 'Heures creuses (22h - 6h)'],
    ['debut' => 18, 'fin' => 22, 'coef' => 1.20, 'label' => 'Heures de pointe (18h - 22h)'],
];

// R4 - Remise fidélité : nombre de recharges terminées => % de remise (du seuil le plus haut au plus bas)
const REMISES_FIDELITE = [10 => 15, 5 => 10];

// R5 - Simulateur : rendement de la charge (pertes ~10 %)
const RENDEMENT_CHARGE = 0.90;

// R6 - Sessions oubliées : alerte après X heures, clôture administrative au forfait de Y heure(s) à pleine puissance
const SESSION_OUBLIEE_HEURES  = 12;
const CLOTURE_FORFAIT_HEURES  = 1;
