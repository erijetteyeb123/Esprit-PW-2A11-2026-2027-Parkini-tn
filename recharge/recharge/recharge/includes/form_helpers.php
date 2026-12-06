<?php
/** includes/form_helpers.php - Affichage des erreurs de saisie sous chaque champ */

/** Message d'erreur (HTML échappé) à afficher juste sous le champ $key, ou chaîne vide. */
function field_error(array $errors, string $key): string
{
    if (empty($errors[$key])) {
        return '';
    }
    return '<div class="field-error" id="' . $key . '-error" role="alert">'
         . htmlspecialchars((string) $errors[$key], ENT_QUOTES, 'UTF-8') . '</div>';
}

/** Attributs à mettre sur l'input quand il a une erreur (bordure rouge + accessibilité). */
function field_attrs(array $errors, string $key): string
{
    return empty($errors[$key]) ? '' : ' class="has-error" aria-invalid="true" aria-describedby="' . $key . '-error"';
}
