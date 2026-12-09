<?php
require 'includes/auth.php';
exigeRole(['utilisateur']);
require 'includes/db.php';
$requete = $pdo->prepare('SELECT commande.id, commande.date_prestation, commande.heure, commande.lieu,
       commande.nombre_personnes, commande.prix_menu, commande.prix_livraison,
       commande.statut_actuel, menu.titre
    FROM commande
    JOIN menu ON menu.id = commande.menu_id
    WHERE commande.utilisateur_id = ?
    ORDER BY commande.date_prestation DESC');

$requete->execute([$_SESSION['id']]);
$commandes = $requete->fetchAll();

include 'includes/header.php';
?>

<main id="contenu">
    <h1>Mon espace</h1>
    <p><a href="export-donnees.php">Télécharger mes données (RGPD)</a></p>
    <?php foreach ($commandes as $c) { ?>
        <article class="ligne-commande">
            <h2><?php echo htmlspecialchars($c['titre']); ?></h2>
            <p>Date : <?php echo htmlspecialchars($c['date_prestation']); ?> à <?php echo htmlspecialchars($c['heure']); ?></p>
            <p>Lieu : <?php echo htmlspecialchars($c['lieu']); ?></p>
            <p>Personnes : <?php echo (int) $c['nombre_personnes']; ?></p>
            <p>Prix menu : <?php echo htmlspecialchars($c['prix_menu']); ?> € — Livraison : <?php echo htmlspecialchars($c['prix_livraison']); ?> €</p>
            <p>Statut : <?php echo htmlspecialchars($c['statut_actuel']); ?></p>
            <p><a href="detail-commande.php?id=<?php echo (int) $c['id']; ?>">Voir le détail</a></p>
        </article>
    <?php } ?>
</main>
<?php include 'includes/footer.php'; ?>