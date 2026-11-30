<?php
require 'includes/auth.php';
exigeRole(['utilisateur']);
require 'includes/db.php';

$id = (int) $_SESSION['id'];

$profil = $pdo->prepare(
    'SELECT id, nom, prenom, email, gsm, adresse, code_postal, ville, role, actif
     FROM utilisateur WHERE id = ?'
);
$profil->execute([$id]);
$utilisateur = $profil->fetch(PDO::FETCH_ASSOC);

$commandes = $pdo->prepare(
    'SELECT id, menu_id, date_prestation, heure, lieu, ville, nombre_personnes,
            prix_menu, prix_livraison, remise, statut_actuel
     FROM commande WHERE utilisateur_id = ? ORDER BY id'
);
$commandes->execute([$id]);
$listeCommandes = $commandes->fetchAll(PDO::FETCH_ASSOC);

$avis = $pdo->prepare(
    'SELECT avis.id, avis.commande_id, avis.note, avis.commentaire, avis.etat
     FROM avis
     JOIN commande ON commande.id = avis.commande_id
     WHERE commande.utilisateur_id = ?'
);
$avis->execute([$id]);
$listeAvis = $avis->fetchAll(PDO::FETCH_ASSOC);

$export = [
    'exporte_le' => date('c'),
    'utilisateur' => $utilisateur,
    'commandes' => $listeCommandes,
    'avis' => $listeAvis,
];

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="mes-donnees-vite-et-gourmand.json"');
echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
