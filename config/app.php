<?php
/** config/app.php - Réglages de l'application */

// URL de base du site (sans "/" final), utilisée dans le lien de réinitialisation.
// Laisser '' pour la détecter automatiquement (pratique en local, quel que soit le nom du dossier).
// EN PRODUCTION : mettre l'URL exacte, ex. 'https://www.parkini.tn'
const BASE_URL = '';

// Expéditeur des emails
const MAIL_FROM = 'no-reply@parkini.tn';

// Durée de validité d'un lien "mot de passe oublié" (en secondes)
const RESET_TOKEN_TTL = 3600; // 1 heure

// MODE DEV : sur XAMPP/WAMP la fonction mail() n'envoie en général rien.
// true  => le lien est affiché sur la page + écrit dans storage/reset_links.log
// false => (PRODUCTION) le lien est envoyé uniquement par email
const MAIL_DEBUG = true;

// Photo de profil
const AVATAR_MAX_SIZE = 5 * 1024 * 1024;   // 5 Mo
const AVATAR_MAX_DIMENSION = 8000;         // largeur / hauteur max en pixels
const DEFAULT_AVATAR = 'assets/img/profilpicture.jpeg';

// MODE DEV : affiche les indices techniques (ex. migration oubliée). Mettre false en production.
const APP_DEBUG = true;

// ============================================================================
// PAIEMENT EN LIGNE : PAIEMENT VIRTUEL DE DÉMONSTRATION
// Aucun débit bancaire réel, aucune API de paiement externe : la carte est seulement CONTRÔLÉE (format, clé de Luhn, date, CVV).
// Le numéro complet de carte et le CVV ne sont jamais enregistrés (ni MySQL, ni session, ni logs) : seuls le type de carte et
// les 4 derniers chiffres sont conservés dans la table virtual_payments.
// ============================================================================
// Durée pendant laquelle une place reste réservée en attendant le paiement en ligne (minutes). Passé ce délai sans paiement,
// la réservation est annulée automatiquement et la place redevient libre.
const CARD_HOLD_MINUTES = 15;
// Devise affichée sur la facture et le reçu
const PAYMENT_CURRENCY = 'TND';

// Fuseau horaire (réservations)
date_default_timezone_set('Africa/Tunis');
