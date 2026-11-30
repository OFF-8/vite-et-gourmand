<?php
require 'includes/auth.php';
exigeRole(['employe', 'administrateur']);
require 'includes/db.php';
require 'includes/csrf.php';

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeCsrf();
    $avisId = (int) ($_POST['avis_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';

    if (!in_array($decision, ['valide', 'refuse'], true)) {
        $erreur = 'Décision invalide.';
    } else {
        $update = $pdo->prepare('UPDATE avis SET etat = ? WHERE id = ?');
        $update->execute([$decision, $avisId]);

        if ($update->rowCount() > 0) {
            $message = $decision === 'valide' ? 'Avis validé.' : 'Avis refusé.';
        } else {
            $erreur = 'Avis introuvable.';
        }
    }
}

$sql = 'SELECT avis.id, avis.note, avis.commentaire, avis.etat, menu.titre, commande.prenom, commande.nom
        FROM avis
        JOIN commande ON commande.id = avis.commande_id
        JOIN menu ON menu.id = commande.menu_id
        WHERE avis.etat = ?';

$requete = $pdo->prepare($sql);
$requete->execute(['en_attente']);
$avis = $requete->fetchAll();


include 'includes/header.php'; ?>

<main>
    <h1>Modérer les avis</h1>

    <?php if ($message !== '') { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>
    <?php if ($erreur !== '') { ?>
        <p><?php echo htmlspecialchars($erreur); ?></p>
    <?php } ?>

    <?php if (count($avis) === 0) { ?>
        <p>Aucun avis en attente.</p>
    <?php } else { ?>
        <?php foreach ($avis as $unAvis) { ?>
            <article>
                <p>Note : <?php echo (int) $unAvis['note']; ?> / 5</p>
                <p><?php echo htmlspecialchars($unAvis['commentaire']); ?></p>
                <p>Menu : <?php echo htmlspecialchars($unAvis['titre']); ?></p>
                <p>Client : <?php echo htmlspecialchars($unAvis['prenom'] . ' ' . $unAvis['nom']); ?></p>
                <form method="post">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="avis_id" value="<?php echo (int) $unAvis['id']; ?>">
                    <button type="submit" name="decision" value="valide">Valider</button>
                    <button type="submit" name="decision" value="refuse">Refuser</button>
                </form>
            </article>
        <?php } ?>
    <?php } ?>
</main>

<?php include 'includes/footer.php'; ?>