<?php

/**
 * Valide et enregistre un upload image (JPEG, PNG, WebP, max 2 Mo).
 * Retourne le chemin relatif servi, ou null + message d'erreur.
 */
function enregistrerImageUpload(array $fichier, string $dossierRelatif, ?string &$erreur = null): ?string
{
    $erreur = null;

    if (($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $erreur = 'Échec de l\'envoi du fichier.';
        return null;
    }

    if (($fichier['size'] ?? 0) > 2 * 1024 * 1024) {
        $erreur = 'Le fichier dépasse 2 Mo.';
        return null;
    }

    $tmp = $fichier['tmp_name'] ?? '';
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        $erreur = 'Fichier invalide.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mime])) {
        $erreur = 'Seuls les fichiers JPEG, PNG et WebP sont acceptés.';
        return null;
    }

    $racine = dirname(__DIR__) . '/' . trim($dossierRelatif, '/');
    if (!is_dir($racine) && !mkdir($racine, 0755, true)) {
        $erreur = 'Impossible de créer le dossier de destination.';
        return null;
    }

    $nom = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $cheminComplet = $racine . '/' . $nom;

    if (!move_uploaded_file($tmp, $cheminComplet)) {
        $erreur = 'Impossible d\'enregistrer le fichier.';
        return null;
    }

    return trim($dossierRelatif, '/') . '/' . $nom;
}
