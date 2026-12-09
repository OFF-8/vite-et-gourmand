<?php

require_once __DIR__ . '/env.php';

function mongoUri(): string
{
    return env('MONGODB_URI', '') ?? '';
}

function mongoViaNode(): bool
{
    return !extension_loaded('mongodb');
}

/**
 * Appelle bin/mongo-cli.js et renvoie le JSON décodé, ou null.
 */
function mongoNode(string $action, ?string $payloadJson = null): ?array
{
    $script = dirname(__DIR__) . '/bin/mongo-cli.js';
    if (!is_readable($script)) {
        return null;
    }

    $cmd = 'node ' . escapeshellarg($script) . ' ' . escapeshellarg($action);
    if ($payloadJson !== null) {
        $cmd .= ' ' . escapeshellarg($payloadJson);
    }
    $cmd .= ' 2>&1';

    $out = shell_exec($cmd);
    if ($out === null || $out === '') {
        return null;
    }

    $data = json_decode(trim($out), true);
    if (!is_array($data)) {
        return null;
    }
    if (isset($data['error'])) {
        return null;
    }

    return $data;
}

function collectionCommandes(): MongoDB\Collection
{
    if (mongoViaNode()) {
        throw new RuntimeException(
            'Extension PHP mongodb absente : utilisez les helpers mongoNode / syncCommandeMongo.'
        );
    }

    require_once dirname(__DIR__) . '/vendor/autoload.php';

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
        $doc = [
            'numeroCommande' => (int) $row['id'],
            'menuId' => (int) $row['menu_id'],
            'titreMenu' => $row['titre'],
            'montant' => $montant,
            'dateCommande' => $row['date_prestation'],
            'statut' => $row['statut_actuel'],
        ];

        if (mongoViaNode()) {
            $res = mongoNode('upsert', json_encode($doc, JSON_UNESCAPED_UNICODE));
            return is_array($res) && !empty($res['ok']);
        }

        collectionCommandes()->updateOne(
            ['numeroCommande' => $doc['numeroCommande']],
            ['$set' => $doc],
            ['upsert' => true]
        );

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Stats graphique : [ ['titreMenu'=>..., 'nombre'=>...], ... ]
 */
function mongoStatsGraphique(): array
{
    $pipeline = [
        ['$match' => ['statut' => ['$nin' => ['annulée', 'annulee']]]],
        [
            '$group' => [
                '_id' => '$menuId',
                'titreMenu' => ['$first' => '$titreMenu'],
                'nombre' => ['$sum' => 1],
            ],
        ],
        ['$sort' => ['titreMenu' => 1]],
    ];

    if (mongoViaNode()) {
        $rows = mongoNode('aggregate', json_encode($pipeline, JSON_UNESCAPED_UNICODE));
        return is_array($rows) ? $rows : [];
    }

    $out = [];
    foreach (collectionCommandes()->aggregate($pipeline) as $doc) {
        $out[] = [
            '_id' => $doc['_id'] ?? null,
            'titreMenu' => $doc['titreMenu'] ?? null,
            'nombre' => (int) ($doc['nombre'] ?? 0),
        ];
    }
    return $out;
}

/**
 * Menus distincts pour le filtre CA.
 */
function mongoMenusFiltres(): array
{
    if (mongoViaNode()) {
        $rows = mongoNode('distinct-menus');
        return is_array($rows) ? $rows : [];
    }

    $collection = collectionCommandes();
    $menus = [];
    foreach ($collection->distinct('menuId') as $mid) {
        $exemple = $collection->findOne(['menuId' => (int) $mid]);
        $menus[] = [
            'id' => (int) $mid,
            'titre' => $exemple['titreMenu'] ?? ('Menu #' . $mid),
        ];
    }
    return $menus;
}

/**
 * Chiffre d'affaires selon filtres.
 */
function mongoChiffreAffaires(array $matchCa): float
{
    $pipeline = [
        ['$match' => $matchCa],
        [
            '$group' => [
                '_id' => null,
                'total' => ['$sum' => '$montant'],
            ],
        ],
    ];

    if (mongoViaNode()) {
        $rows = mongoNode('aggregate', json_encode($pipeline, JSON_UNESCAPED_UNICODE));
        if (!is_array($rows) || count($rows) === 0) {
            return 0.0;
        }
        return round((float) ($rows[0]['total'] ?? 0), 2);
    }

    $total = 0.0;
    foreach (collectionCommandes()->aggregate($pipeline) as $doc) {
        $total = round((float) $doc['total'], 2);
    }
    return $total;
}
