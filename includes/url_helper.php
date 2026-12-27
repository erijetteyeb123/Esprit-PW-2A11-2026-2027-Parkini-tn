<?php
/** includes/url_helper.php - URL du reçu encodée dans le QR code (+ ancien mode « texte » receipt_qr_text(), non utilisé).
 *
 *  MODE ACTUEL : le QR code contient le LIEN du reçu (ticket_url) : en le scannant, le téléphone ouvre la PAGE WEB du reçu.
 *  Le téléphone doit pouvoir joindre le serveur (même Wi-Fi, ou site publié sur internet : données mobiles possibles).
 *
 *  (Ancien mode, non utilisé) Le QR code ne contient PAS de lien : il contient le REÇU lui-même, en texte. Le scanner le lit donc sans Wi-Fi, sans internet
 *  et sans accès au PC (un lien vers localhost / une IP locale ne s'ouvre pas depuis un téléphone). Un QR code ne peut pas contenir
 *  d'image (limite d'environ 2 900 caractères) : le plan du parking reste visible dans le site (« Voir l'itinéraire vers ma place »).
 *  Aucune donnée bancaire : seulement le type de carte et ses 4 derniers chiffres.
 */
require_once __DIR__ . '/../config/app.php';

/** Texte du reçu pour le QR code. $slotLabel = nom de la place sur le plan (ex. A12), '' si inconnu ; $tx = transaction virtuelle réussie, ou null.
 *  Contenu VOLONTAIREMENT COMPACT (~190 octets) : moins de texte = QR code moins dense = modules plus gros = scan fiable avec n'importe quel téléphone,
 *  même depuis un écran. Un reçu de 290 octets donnait un QR de 61x61 modules (trop fin) ; celui-ci donne environ 49 à 53 modules. */
function receipt_qr_text(ReservationModel $r, ?TransactionModel $tx = null, string $slotLabel = ''): string
{
    $cur  = defined('PAYMENT_CURRENCY') ? PAYMENT_CURRENCY : 'TND';
    $d1   = strtotime($r->getDateDebut());
    $d2   = strtotime($r->getDateFin());
    $when = date('d/m/y H:i', $d1) . (date('Y-m-d', $d1) === date('Y-m-d', $d2) ? '-' . date('H:i', $d2) : ' > ' . date('d/m/y H:i', $d2));
    $paid = $r->getStatutPaiement() === 'paye';
    $name = $r->getParkingNom();
    if ($r->getVille() !== '' && stripos($name, $r->getVille()) === false) {
        $name .= ' - ' . $r->getVille();                      // la ville n'est ajoutée que si le nom du parking ne la contient pas déjà
    }
    $amount = $tx ? $tx->getMontant() : $r->getMontantTotal();
    $labels = ['en_attente' => 'EN ATTENTE', 'paye' => 'PAYE', 'rembourse' => 'REMBOURSE'];
    // 1re ligne = ce qu'affiche le scanner en premier : le résultat du paiement
    $headline = ['paye' => 'PAIEMENT REUSSI / PAYMENT SUCCESS', 'rembourse' => 'PAIEMENT REMBOURSE / REFUNDED'][$r->getStatutPaiement()] ?? 'PAIEMENT EN ATTENTE / PENDING';
    $lines = [
        $headline,
        'PARKINI TN - ' . $r->getReference(),
        'Client: ' . $r->getNomClient(),
        'Parking: ' . $name,
        'Place: ' . $r->getNumeroPlace() . ($slotLabel !== '' ? ' (' . $slotLabel . ')' : ''),
        $when,
        number_format($amount, 3, '.', '') . ' ' . $cur . ' ' . ($labels[$r->getStatutPaiement()] ?? $r->getStatutPaiement()),
    ];
    if ($paid) {
        $lines[] = 'Trans: ' . ($tx ? $tx->getReference() : ($r->getRefPaiement() ?? '-'));
        if ($tx && $tx->getCardLast4()) {
            $lines[] = trim(($tx->getCardBrand() ?? '') . ' ****' . $tx->getCardLast4());
        }
        $paidAt = $tx ? $tx->getCreatedAt() : $r->getPaidAt();
        if ($paidAt) {
            $lines[] = 'Paye: ' . date('d/m/y H:i', strtotime($paidAt));
        }
        $lines[] = '(demo, sans debit reel)';
    }
    return implode("\n", $lines);
}


// ============================================================================
// URL DU REÇU (contenu du QR code) : accessible depuis un téléphone, pas uniquement « localhost »
// ============================================================================

/** Adresse IP locale (réseau Wi-Fi/LAN) de ce serveur, ou '' si on ne la trouve pas. */
function app_lan_ip(): string
{
    $cands = [(string) ($_SERVER['SERVER_ADDR'] ?? '')];
    $h = @gethostname();
    if ($h) {
        $cands[] = (string) @gethostbyname($h);
    }
    foreach ($cands as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($ip, '127.') !== 0 && strpos($ip, '169.254.') !== 0) {
            return $ip;
        }
    }
    return '';
}

function app_host_is_local(string $host): bool
{
    $h = strtolower(preg_replace('/:\d+$/', '', $host));
    return $h === 'localhost' || $h === '::1' || $h === '[::1]' || strpos($h, '127.') === 0 || substr($h, -6) === '.local';
}

/** URL de base sans "/" final : BASE_URL si défini, sinon détectée depuis la requête.
 *  Sur localhost, l'adresse IP du réseau local est utilisée à la place : un téléphone sur le même Wi-Fi peut alors ouvrir le QR code. */
function app_base_url(): string
{
    if (BASE_URL !== '') {
        return rtrim(BASE_URL, '/');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (app_host_is_local($host)) {
        $ip = app_lan_ip();
        if ($ip !== '') {
            $port = preg_match('/:(\d+)$/', $host, $m) ? ':' . $m[1] : '';
            $host = $ip . $port;
        }
    }
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $folder;
}

/** Lien PUBLIC du reçu (page « ticket »), protégé par le jeton secret de 128 bits : c'est ce lien qui est encodé dans le QR code. */
function ticket_url(string $token): string
{
    return app_base_url() . '/index.php?action=ticket&t=' . rawurlencode($token);
}

/** Avertissement affiché sous le QR code si son adresse n'est pas joignable depuis Internet ('' si tout va bien). */
function public_url_warning(): string
{
    $url  = app_base_url();
    $host = (string) parse_url($url, PHP_URL_HOST);
    $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
    $private = $isIp && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    if (app_host_is_local($host) || $private) {
        return "Ce QR code pointe vers une adresse locale (" . $host . ") : il ne s'ouvre que depuis un téléphone connecté au même Wi-Fi que le serveur. "
             . "Pour qu'il s'ouvre partout (données mobiles), publiez le site en HTTPS et renseignez BASE_URL dans config/app.php.";
    }
    if (strpos($url, 'https://') !== 0) {
        return "Ce QR code n'utilise pas HTTPS : renseignez BASE_URL avec l'adresse https:// publique du site (config/app.php).";
    }
    return '';
}
