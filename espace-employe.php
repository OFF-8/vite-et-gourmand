<?php
require 'includes/auth.php';
exigeRole(['employe', 'administrateur']);
require 'includes/db.php';

$statutFiltre = trim($_GET['statut'] ?? '');

$sql = 'SELECT commande.id, commande.nom, commande.prenom, commande.email,
               commande.statut_actuel, commande.date_prestation, commande.heure,
               menu.titre
        FROM commande
        JOIN menu ON menu.id = commande.menu_id';
$params = [];
if ($statutFiltre !== '') {
    $sql .= ' WHERE commande.statut_actuel = ?';
    $params[] = $statutFiltre;
}
$sql .= ' ORDER BY commande.date_prestation DESC, commande.id DESC';

$requete = $pdo->prepare($sql);
$requete->execute($params);
$commandes = $requete->fetchAll();

$statuts = [
    'en attente',
    'accepté',
    'en préparation',
    'en cours de livraison',
    'livré',
    'en attente du retour de matériel',
    'terminee',
    'terminée',
    'annulée',
];

include 'includes/header.php';
?>
<main id="contenu">
    <h1>Espace employé</h1>
    <p><a href="moderer-avis.php">Modérer les avis</a></p>
    <h2>Commandes</h2>
    <form class="filtre-statut" method="get" action="espace-employe.php">
        <label for="statut">Filtrer par statut</label>
        <select name="statut" id="statut">
            <option value="">Tous les statuts</option>
            <?php foreach ($statuts as $s) { ?>
                <option value="<?php echo htmlspecialchars($s); ?>"
                    <?php echo $statutFiltre === $s ? ' selected' : ''; ?>>
                    <?php echo htmlspecialchars($s); ?>
                </option>
            <?php } ?>
        </select>
        <button type="submit" class="btn">Filtrer</button>
    </form>

    <?php if (count($commandes) === 0) { ?>
        <p>Aucune commande pour ce filtre.</p>
    <?php } ?>

    <?php foreach ($commandes as $c) { ?>
        <article class="ligne-commande">
            <h3>Commande #<?php echo (int) $c['id']; ?> — <?php echo htmlspecialchars($c['titre']); ?></h3>
            <p>Client : <?php echo htmlspecialchars($c['prenom'] . ' ' . $c['nom']); ?>
                (<?php echo htmlspecialchars($c['email']); ?>)</p>
            <p>Prestation : <?php echo htmlspecialchars($c['date_prestation']); ?>
                à <?php echo htmlspecialchars($c['heure']); ?></p>
            <p>Statut : <?php echo htmlspecialchars($c['statut_actuel']); ?></p>
            <p><a href="detail-commande-employe.php?id=<?php echo (int) $c['id']; ?>">Voir et changer le statut</a></p>
        </article>
    <?php } ?>
</main>
<?php include 'includes/footer.php'; ?>
