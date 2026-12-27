<?php
/** includes/profile_fields.php - Validation commune des champs nom / prénom / téléphone */

/**
 * Valide nom, prénom et téléphone (obligatoires).
 * @return array{errors: array<string,string>, data: array{nom:string,prenom:string,tel:string}}
 */
function validate_identity(array $post): array
{
    $errors = [];
    $nom    = trim((string) ($post['nom'] ?? ''));
    $prenom = trim((string) ($post['prenom'] ?? ''));
    $tel    = trim((string) ($post['tel'] ?? ''));

    $namePattern = '/^[\p{L}][\p{L} \'\-]{1,49}$/u';
    if ($nom === '') {
        $errors['nom'] = 'Le nom est obligatoire.';
    } elseif (!preg_match($namePattern, $nom)) {
        $errors['nom'] = 'Nom invalide (2 à 50 caractères : lettres, espace, - \').';
    }
    if ($prenom === '') {
        $errors['prenom'] = 'Le prénom est obligatoire.';
    } elseif (!preg_match($namePattern, $prenom)) {
        $errors['prenom'] = 'Prénom invalide (2 à 50 caractères : lettres, espace, - \').';
    }

    // Numéro tunisien : 8 chiffres, avec ou sans +216 / 00216 (espaces tolérés)
    $digits = preg_replace('/[\s.\-]/', '', $tel);
    if ($tel === '') {
        $errors['tel'] = 'Le numéro de téléphone est obligatoire.';
    } elseif (!preg_match('/^(?:\+216|00216)?[0-9]{8}$/', (string) $digits)) {
        $errors['tel'] = 'Numéro invalide : 8 chiffres (ex. 22 123 456 ou +216 22 123 456).';
    } else {
        $tel = substr((string) $digits, -8); // on stocke les 8 chiffres
    }

    return ['errors' => $errors, 'data' => ['nom' => $nom, 'prenom' => $prenom, 'tel' => $tel]];
}
