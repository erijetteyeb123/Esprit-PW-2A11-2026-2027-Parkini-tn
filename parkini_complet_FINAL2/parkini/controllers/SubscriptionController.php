<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/SubscriptionModel.php';

class SubscriptionController
{
    private SubscriptionModel $model;

    public function __construct() { $this->model = new SubscriptionModel(); }

    public function csrf(): string
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    private function checkCsrf(array $data): bool
    {
        return isset($data['csrf_token'], $_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string) $data['csrf_token']);
    }

    public function catalog(): array { return $this->model->getFormules(true); }
    public function plans(): array { return $this->model->getFormules(); }
    public function plan(int $id): ?array { return $this->model->getFormule($id); }
    public function mine(int $userId): array { return $this->model->getUserSubscriptions($userId); }
    public function all(): array { return $this->model->getAllSubscriptions(); }
    public function one(int $id): ?array { return $this->model->getSubscription($id); }

    public function createOrUpdatePlan(?int $id, array $post): array
    {
        if (!$this->checkCsrf($post)) return ['general' => 'Jeton de sécurité invalide. Rechargez la page.'];
        $name = trim((string) ($post['nom'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $priceRaw = trim((string) ($post['prix'] ?? ''));
        $durationRaw = (string) ($post['duree'] ?? '');
        $status = (string) ($post['statut'] ?? 'active');
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) $errors['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
        if ($description === '' || mb_strlen($description) > 2000) $errors['description'] = 'La description est obligatoire (2 000 caractères maximum).';
        if (!preg_match('/^\d{1,7}(?:[.,]\d{1,3})?$/', $priceRaw) || (float) str_replace(',', '.', $priceRaw) <= 0) $errors['prix'] = 'Saisissez un prix positif, avec au plus 3 décimales.';
        if (!ctype_digit($durationRaw) || (int) $durationRaw < 1 || (int) $durationRaw > 3650) $errors['duree'] = 'La durée doit être comprise entre 1 et 3 650 jours.';
        if (!in_array($status, ['active', 'inactive'], true)) $errors['statut'] = 'Statut invalide.';
        if ($id !== null && !$this->plan($id)) $errors['general'] = 'Formule introuvable.';
        if (!$errors) {
            $this->model->saveFormule($id, [
                'nom' => $name, 'description' => $description,
                'prix' => number_format((float) str_replace(',', '.', $priceRaw), 3, '.', ''),
                'duree' => (int) $durationRaw, 'statut' => $status,
            ]);
        }
        return $errors;
    }

    public function deletePlan(int $id, array $post): array
    {
        if (!$this->checkCsrf($post)) return ['Jeton de sécurité invalide.'];
        return $this->model->deleteFormule($id) ? [] : ['Formule introuvable ou déjà utilisée par un abonnement.'];
    }

    /** @return array{errors:array<string,string>,id:?int,paid:bool} */
    public function subscribe(int $userId, array $post, array $files): array
    {
        if (!$this->checkCsrf($post)) return ['errors' => ['general' => 'Jeton de sécurité invalide. Rechargez la page.'], 'id' => null, 'paid' => false];
        $planId = filter_var($post['formule_id'] ?? null, FILTER_VALIDATE_INT);
        $plan = $planId ? $this->model->getFormule((int) $planId) : null;
        if (!$plan || $plan['statut'] !== 'active') return ['errors' => ['general' => 'Cette formule est indisponible.'], 'id' => null, 'paid' => false];
        $method = (string) ($post['methode_paiement'] ?? '');
        if (!in_array($method, ['carte', 'virement', 'sur_place'], true)) return ['errors' => ['methode_paiement' => 'Choisissez une méthode de paiement.'], 'id' => null, 'paid' => false];

        $reference = trim((string) ($post['reference_transaction'] ?? ''));
        if (mb_strlen($reference) > 190) return ['errors' => ['reference_transaction' => 'La référence est trop longue.'], 'id' => null, 'paid' => false];
        $proofPath = null;
        if ($method === 'virement' && isset($files['justificatif']) && $files['justificatif']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $files['justificatif'];
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 4 * 1024 * 1024) return ['errors' => ['justificatif' => 'Le justificatif doit peser 4 Mo maximum.'], 'id' => null, 'paid' => false];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!isset($extensions[$mime])) return ['errors' => ['justificatif' => 'Formats autorisés : PDF, JPEG ou PNG.'], 'id' => null, 'paid' => false];
            $directory = __DIR__ . '/../uploads/payments';
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) return ['errors' => ['justificatif' => 'Impossible de recevoir le justificatif.'], 'id' => null, 'paid' => false];
            $filename = bin2hex(random_bytes(20)) . '.' . $extensions[$mime];
            if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) return ['errors' => ['justificatif' => 'Échec de l’enregistrement du justificatif.'], 'id' => null, 'paid' => false];
            $proofPath = $filename;
        }

        $cardPaid = false;
        if ($method === 'carte') {
            $number = preg_replace('/\s+/', '', (string) ($post['card_number'] ?? ''));
            $expiry = trim((string) ($post['card_expiry'] ?? ''));
            $cvv = (string) ($post['card_cvv'] ?? '');
            $errors = [];
            $visa = preg_match('/^4\d{12}(?:\d{3}){0,2}$/', $number) === 1;
            $mastercard = preg_match('/^(?:5[1-5]\d{14}|2(?:2(?:2[1-9]|[3-9]\d)|[3-6]\d{2}|7(?:0\d|1\d|20))\d{12})$/', $number) === 1;
            if ((!$visa && !$mastercard) || !$this->luhn($number)) $errors['card_number'] = 'Saisissez une carte Visa ou Mastercard valide.';
            if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m) || (int) ('20' . ($m[2] ?? '0')) < (int) date('Y') || ((int) ('20' . ($m[2] ?? '0')) === (int) date('Y') && (int) ($m[1] ?? 0) < (int) date('m'))) $errors['card_expiry'] = 'Date d’expiration invalide.';
            if (!preg_match('/^\d{3,4}$/', $cvv)) $errors['card_cvv'] = 'Code de sécurité invalide.';
            if ($errors) return ['errors' => $errors, 'id' => null, 'paid' => false];
            $cardPaid = true;
            // Les données de carte ne sont ni transmises au modèle ni enregistrées.
            $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(5)));
        } elseif ($method === 'virement' && $reference === '' && $proofPath === null) {
            return ['errors' => ['reference_transaction' => 'Indiquez une référence ou joignez un justificatif.'], 'id' => null, 'paid' => false];
        }

        try {
            $id = $this->model->subscribe($userId, $plan, $method, $reference ?: null, $proofPath, $cardPaid);
            return ['errors' => [], 'id' => $id, 'paid' => $cardPaid];
        } catch (DomainException $e) {
            if ($proofPath !== null) @unlink(__DIR__ . '/../uploads/payments/' . $proofPath);
            return ['errors' => ['general' => $e->getMessage()], 'id' => null, 'paid' => false];
        } catch (Throwable $e) {
            if ($proofPath !== null) @unlink(__DIR__ . '/../uploads/payments/' . $proofPath);
            error_log($e->getMessage());
            return ['errors' => ['general' => 'La souscription n’a pas pu être enregistrée. Réessayez.'], 'id' => null, 'paid' => false];
        }
    }

    public function decide(int $id, string $decision, array $post): array
    {
        if (!$this->checkCsrf($post)) return ['Jeton de sécurité invalide.'];
        if (!in_array($decision, ['paye', 'refuse'], true)) return ['Action invalide.'];
        try { $this->model->decidePayment($id, $decision); return []; }
        catch (DomainException $e) { return [$e->getMessage()]; }
        catch (Throwable $e) { error_log($e->getMessage()); return ['La mise à jour du paiement a échoué.']; }
    }

    public function cancel(int $id, ?int $ownerId, array $post): array
    {
        if (!$this->checkCsrf($post)) return ['Jeton de sécurité invalide. Rechargez la page.'];
        try {
            $this->model->cancelSubscription($id, $ownerId);
            return [];
        } catch (DomainException $e) {
            return [$e->getMessage()];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['L’annulation de la souscription a échoué.'];
        }
    }

    private function luhn(string $number): bool
    {
        $sum = 0; $alternate = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];
            if ($alternate) { $digit *= 2; if ($digit > 9) $digit -= 9; }
            $sum += $digit; $alternate = !$alternate;
        }
        return $sum % 10 === 0;
    }
}
