<?php

/**
 * Charge le fichier .env à la racine du projet (clé=valeur).
 */
function chargerEnv(): void
{
    static $charge = false;
    if ($charge) {
        return;
    }
    $charge = true;

    $chemin = dirname(__DIR__) . '/.env';
    if (!is_readable($chemin)) {
        return;
    }

    foreach (file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
            continue;
        }
        [$cle, $valeur] = explode('=', $ligne, 2);
        $cle = trim($cle);
        $valeur = trim($valeur);
        if ($cle !== '' && getenv($cle) === false) {
            putenv($cle . '=' . $valeur);
            $_ENV[$cle] = $valeur;
        }
    }
}

function env(string $cle, ?string $defaut = null): ?string
{
    chargerEnv();
    $valeur = $_ENV[$cle] ?? getenv($cle);
    if ($valeur === false || $valeur === null || $valeur === '') {
        return $defaut;
    }
    return (string) $valeur;
}

function estProduction(): bool
{
    return env('APP_ENV', 'local') === 'production';
}
