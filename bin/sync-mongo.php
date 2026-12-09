<?php

/**
 * Rattrapage : réécrit toutes les commandes MySQL dans MongoDB (upsert).
 * Usage : php bin/sync-mongo.php
 */

require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/mongo.php';

$script = __DIR__ . '/mongo-cli.js';
echo 'node: ' . trim((string) shell_exec('node -v 2>&1')) . "\n";
echo 'mongo-cli.js: ' . (is_readable($script) ? 'OK' : 'MANQUANT — envoie bin/mongo-cli.js en FTP') . "\n";
echo 'ext mongodb: ' . (extension_loaded('mongodb') ? 'oui' : 'non') . "\n";
echo 'MONGODB_URI: ' . (mongoUri() !== '' ? 'présente' : 'vide') . "\n";

if (mongoViaNode() && !is_readable($script)) {
    echo "Arrêt : fichier mongo-cli.js absent.\n";
    exit(1);
}

$ids = $pdo->query('SELECT id FROM commande ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$ok = 0;
$ko = 0;

foreach ($ids as $id) {
    if (syncCommandeMongo($pdo, (int) $id)) {
        $ok++;
        echo "OK commande #$id\n";
    } else {
        $ko++;
        echo "ERREUR commande #$id\n";
        if ($ko === 1 && mongoViaNode()) {
            $probe = trim((string) shell_exec(
                'node ' . escapeshellarg($script) . ' upsert '
                . escapeshellarg('{"numeroCommande":999999,"menuId":0,"titreMenu":"probe","montant":0,"dateCommande":"2026-01-01","statut":"en attente"}')
                . ' 2>&1'
            ));
            echo "Détail node: $probe\n";
        }
    }
}

echo "Terminé : $ok ok, $ko erreur(s).\n";
