<?php
require 'includes/auth.php';
exigeRole(['employe', 'administrateur']);
require 'includes/db.php';
require 'vendor/autoload.php';

function transitionsPossibles(string $statut, int $materielPrete): array
{
    if ($statut === 'en attente') {
        return ['accepté'];
    }
    if ($statut === 'accepté') {
        return ['en préparation'];
    }
    if ($statut === 'en préparation') {
        return ['en cours de livraison'];
    }
    if ($statut === 'en cours de livraison') {
        return ['livré'];
    }
    if ($statut === 'livré') {
        if ($materielPrete === 1) {
            return ['en attente du retour de matériel'];
        }
        return ['terminée'];
    }
    if ($statut === 'en attente du retour de matériel') {
        return ['terminée'];
    }
    return [];
}

$id = (int) ($_GET['id'] ?? 0);
$erreur = '';
$message = '';

$req = $pdo->prepare(
    'SELECT commande.*, menu.titre
     FROM commande
     JOIN menu ON menu.id = commande.menu_id
     WHERE commande.id = ?'
);
$req->execute([$id]);
$commande = $req->fetch();

if (!$commande) {
    include 'includes/header.php';
    echo '<main><h1>Commande introuvable</h1></main>';
    include 'includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau = $_POST['nouveau_statut'] ?? '';
    $autorises = transitionsPossibles($commande['statut_actuel'], (int) $commande['materiel_prete']);

    if (!in_array($nouveau, $autorises, true)) {
        $erreur = 'Ce changement de statut n\'est pas autorisé.';
    } else {
        $materiel = (int) $commande['materiel_prete'];
        $restitution = (int) $commande['restitution_materiel'];

        if ($nouveau === 'livré') {
            $materiel = isset($_POST['materiel_prete']) ? 1 : 0;
        }
        if ($nouveau === 'terminée' && $commande['statut_actuel'] === 'en attente du retour de matériel') {
            $restitution = 1;
        }

        try {
            $pdo->beginTransaction();

            $update = $pdo->prepare(
                'UPDATE commande
                 SET statut_actuel = ?, materiel_prete = ?, restitution_materiel = ?
                 WHERE id = ? AND statut_actuel = ?'
            );
            $update->execute([
                $nouveau,
                $materiel,
                $restitution,
                $id,
                $commande['statut_actuel'],
            ]);

            if ($update->rowCount() === 0) {
                throw new Exception('Transition refusée');
            }

            $hist = $pdo->prepare(
                'INSERT INTO historique_statut (commande_id, statut_actuel, date_heure) VALUES (?, ?, ?)'
            );
            $hist->execute([$id, $nouveau, date('Y-m-d H:i:s')]);

            $pdo->commit();
            $message = 'Statut mis à jour : ' . $nouveau;

            $commande['statut_actuel'] = $nouveau;
            $commande['materiel_prete'] = $materiel;
            $commande['restitution_materiel'] = $restitution;

            if ($nouveau === 'terminée' || $nouveau === 'en attente du retour de matériel') {
                try {
                    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host = '127.0.0.1';
                    $mail->Port = 1025;
                    $mail->SMTPAuth = false;
                    $mail->CharSet = 'UTF-8';
                    $mail->setFrom('contact@vite-et-gourmand.test', 'Vite & Gourmand');
                    $mail->addAddress($commande['email'], $commande['prenom'] . ' ' . $commande['nom']);
                    $lien = 'http://localhost:8000/detail-commande.php?id=' . $id;

                    if ($nouveau === 'terminée') {
                        $mail->Subject = 'Votre avis sur la commande #' . $id;
                        $mail->Body =
                            'Bonjour ' . $commande['prenom'] . ",\n\n"
                            . "Votre commande est terminée. Vous pouvez déposer un avis ici :\n"
                            . $lien . "\n\n"
                            . "L'équipe Vite & Gourmand";
                    } else {
                        $mail->Subject = 'Retour du matériel — commande #' . $id;
                        $mail->Body =
                            'Bonjour ' . $commande['prenom'] . ",\n\n"
                            . "Du matériel vous a été prêté. Il doit être rendu sous 10 jours ouvrés après la prestation.\n"
                            . "Passé ce délai, une indemnité forfaitaire de 600 € est due.\n\n"
                            . "Suivi de la commande : " . $lien . "\n\n"
                            . "L'équipe Vite & Gourmand";
                    }
                    $mail->send();
                } catch (Exception $e) {
                    $erreur = 'Le statut est enregistré, mais le mail n\'a pas pu être envoyé.';
                }
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreur = 'Impossible de changer le statut.';
        }
    }
}

$suivants = transitionsPossibles($commande['statut_actuel'], (int) $commande['materiel_prete']);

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
    <h1>Commande <?php echo (int) $commande['id']; ?></h1>
    <?php if ($erreur !== '') { ?>
        <p><?php echo htmlspecialchars($erreur); ?></p>
    <?php } ?>
    <?php if ($message !== '') { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>
    <p>Client : <?php echo htmlspecialchars($commande['prenom'] . ' ' . $commande['nom']); ?>
        (<?php echo htmlspecialchars($commande['email']); ?>)</p>
    <p>Menu : <?php echo htmlspecialchars($commande['titre']); ?></p>
    <p>Date : <?php echo htmlspecialchars($commande['date_prestation']); ?>
        à <?php echo htmlspecialchars($commande['heure']); ?></p>
    <p>Lieu : <?php echo htmlspecialchars($commande['lieu']); ?></p>
    <p>Adresse : <?php echo htmlspecialchars($commande['adresse_prestation']); ?>,
        <?php echo htmlspecialchars($commande['ville']); ?></p>
    <p>Personnes : <?php echo (int) $commande['nombre_personnes']; ?></p>
    <p>Prix menu : <?php echo htmlspecialchars($commande['prix_menu']); ?> € —
        Livraison : <?php echo htmlspecialchars($commande['prix_livraison']); ?> €</p>
    <p>Statut : <?php echo htmlspecialchars($commande['statut_actuel']); ?></p>
    <?php if ((int) $commande['materiel_prete'] === 1) { ?>
        <p>Matériel prêté : oui</p>
    <?php } ?>
    <?php if ((int) $commande['restitution_materiel'] === 1) { ?>
        <p>Matériel restitué : oui</p>
    <?php } ?>

    <?php if (count($suivants) > 0) { ?>
        <h2>Changer le statut</h2>
        <form method="post">
            <label for="nouveau_statut">Nouveau statut</label>
            <select name="nouveau_statut" id="nouveau_statut" required>
                <?php foreach ($suivants as $s) { ?>
                    <option value="<?php echo htmlspecialchars($s); ?>"><?php echo htmlspecialchars($s); ?></option>
                <?php } ?>
            </select>
            <?php if (in_array('livré', $suivants, true)) { ?>
                <p>
                    <label>
                        <input type="checkbox" name="materiel_prete" value="1">
                        Prêt de matériel
                    </label>
                </p>
            <?php } ?>
            <button type="submit">Valider le statut</button>
        </form>
    <?php } else { ?>
        <p>Cette commande ne peut plus changer de statut.</p>
    <?php } ?>

    <h2>Historique</h2>
    <?php foreach ($historique as $ligne) { ?>
        <p>
            <?php echo htmlspecialchars($ligne['date_heure']); ?>
            — <?php echo htmlspecialchars($ligne['statut_actuel']); ?>
        </p>
    <?php } ?>
    <p><a href="espace-employe.php">Retour à l'espace employé</a></p>
</main>
<?php include 'includes/footer.php'; ?>
