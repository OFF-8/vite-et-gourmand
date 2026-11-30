<?php

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../vendor/autoload.php';

function mongoUri(): string
{
    return env('MONGODB_URI', '') ?? '';
}

function collectionCommandes(): MongoDB\Collection
{
    $uri = mongoUri();
    if ($uri === '') {
        throw new RuntimeException('MONGODB_URI manquante dans .env');
    }

    $client = new MongoDB\Client($uri);
    $collection = $client->vite_et_gourmand->commandes;
    $collection->createIndex(['numeroCommande' => 1], ['unique' => true]);

    return $collection;
}

/**
 * Upsert d'une commande MySQL vers MongoDB.
 * Retourne true si OK, false si échec (MySQL déjà validé).
 */
function syncCommandeMongo(PDO $pdo, int $commandeId): bool
{
    try {
        $req = $pdo->prepare(
            'SELECT commande.id, commande.menu_id, commande.prix_menu, commande.prix_livraison,
                    commande.statut_actuel, commande.date_prestation, menu.titre
             FROM commande
             JOIN menu ON menu.id = commande.menu_id
             WHERE commande.id = ?'
        );
        $req->execute([$commandeId]);
        $row = $req->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $montant = round((float) $row['prix_menu'] + (float) $row['prix_livraison'], 2);

        collectionCommandes()->updateOne(
            ['numeroCommande' => (int) $row['id']],
            [
                '$set' => [
                    'numeroCommande' => (int) $row['id'],
                    'menuId' => (int) $row['menu_id'],
                    'titreMenu' => $row['titre'],
                    'montant' => $montant,
                    'dateCommande' => $row['date_prestation'],
                    'statut' => $row['statut_actuel'],
                ],
            ],
            ['upsert' => true]
        );

        return true;
    } catch (Throwable $e) {
        return false;
    }
}
