<?php
require 'includes/auth.php';
exigeRole(['utilisateur']);
require 'includes/db.php';

$id = (int) ($_GET['id'] ?? 0);

$req = $pdo->prepare(
    'SELECT commande.*, menu.titre
     FROM commande
     JOIN menu ON menu.id = commande.menu_id
     WHERE commande.id = ? AND commande.utilisateur_id = ?'
);
$req->execute([$id, $_SESSION['id']]);
$commande = $req->fetch();

if (!$commande) {
    include 'includes/header.php';
    echo '<main><h1>Commande introuvable</h1></main>';
    include 'includes/footer.php';
    exit;
}

$reqHist = $pdo->prepare(
    'SELECT statut_actuel, date_heure
     FROM historique_statut
     WHERE commande_id = ?
     ORDER BY date_heure ASC'
);
$reqHist->execute([$id]);
$historique = $reqHist->fetchAll();

include 'includes/header.php';
?>
<main>
    <h1>Commande <?php echo htmlspecialchars($commande['id']); ?></h1>
    <p>Menu : <?php echo htmlspecialchars($commande['titre']); ?></p>
    <p>Date : <?php echo htmlspecialchars($commande['date_prestation']); ?> à <?php echo htmlspecialchars($commande['heure']); ?></p>
    <p>Lieu : <?php echo htmlspecialchars($commande['lieu']); ?></p>
    <p>Personnes : <?php echo (int) $commande['nombre_personnes']; ?></p>
    <p>Prix menu : <?php echo htmlspecialchars($commande['prix_menu']); ?> € — Livraison : <?php echo htmlspecialchars($commande['prix_livraison']); ?> €</p>
    <p>Statut : <?php echo htmlspecialchars($commande['statut_actuel']); ?></p>
    <h2>Suivi de la commande</h2>
<?php foreach ($historique as $ligne) { ?>
    <p>
        <?php echo htmlspecialchars($ligne['date_heure']); ?>
        — <?php echo htmlspecialchars($ligne['statut_actuel']); ?>
    </p>
<?php } ?>
    <a href="espace-utilisateur.php">Retour à l'espace utilisateur</a>
</main>
<?php include 'includes/footer.php'; ?>