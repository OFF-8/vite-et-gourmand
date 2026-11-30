<?php
require 'includes/auth.php';
exigeRole(['employe', 'administrateur']);
require 'includes/db.php';
require 'vendor/autoload.php';
require 'includes/csrf.php';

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
    exigeCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'annuler') {
        $motif = trim($_POST['motif_annulation'] ?? '');
        $modeContact = trim($_POST['mode_contact'] ?? '');
        if ($motif === "") {
            $erreur = 'Indiquez un motif pour annuler.';
        } elseif (!in_array($modeContact, ['gsm', 'mail'], true)) {
            $erreur = 'Impossible d\'annuler la commande.';
        } else {
            try {
                $pdo->beginTransaction();

                $stock = $pdo->prepare('UPDATE menu SET stock = stock + 1 WHERE id = ?');
                $stock->execute([$commande['menu_id']]);

                $annule = $pdo->prepare(
                    'UPDATE commande SET statut_actuel = ?, motif_annulation = ?, mode_contact_annulation = ?
                     WHERE id = ?'
                );
                $annule->execute(['annulée', $motif, $modeContact, $id]);

                if ($annule->rowCount() === 0) {
                    throw new Exception('Annulation impossible');
                }

                $hist = $pdo->prepare(
                    'INSERT INTO historique_statut (commande_id, statut_actuel, date_heure) VALUES (?, ?, ?)'
                );
                $hist->execute([$id, 'annulée', date('Y-m-d H:i:s')]);

                $pdo->commit();
                $commande['statut_actuel'] = 'annulée';
                $message = 'Commande annulée.';
                require_once 'includes/mongo.php';
                if (!syncCommandeMongo($pdo, $id)) {
                    $erreur = 'Annulation enregistrée, mais la synchronisation MongoDB a échoué. Lancez php bin/sync-mongo.php';
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $erreur = "Impossible d'annuler la commande.";
            }
        }
    } elseif ($action === 'modifier') {
        $adressePrestation = trim($_POST['adresse_prestation'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        $kilometres = (float) ($_POST['kilometres'] ?? 0);
        $nombrePersonnes = (int) ($_POST['nombre_personnes'] ?? 0);
        $datePrestation = $_POST['date_prestation'] ?? '';
        $heure = $_POST['heure'] ?? '';
        $lieu = trim($_POST['lieu'] ?? '');
        $motifModif = trim($_POST['motif_modif'] ?? '');
        $modeContactModif = trim($_POST['mode_contact_modif'] ?? '');

        if ($motifModif === '') {
            $erreur = 'Indiquez un motif de contact.';
        } elseif (!in_array($modeContactModif, ['gsm', 'mail'], true)) {
            $erreur = 'Mode de contact invalide.';
        } else {
            $reqMenu = $pdo->prepare(
            'SELECT id, nombre_personnes_min, prix_minimum FROM menu WHERE id = ?'
        );
        $reqMenu->execute([$commande['menu_id']]);
        $menu = $reqMenu->fetch();

        if (!$menu) {
            $erreur = 'Menu introuvable.';
        } elseif ($nombrePersonnes < (int) $menu['nombre_personnes_min']) {
            $erreur = 'Nombre de personnes insuffisant pour ce menu.';
        } else {
            if (strcasecmp(trim($ville), 'Bordeaux') === 0) {
                $prixLivraison = 0;
            } else {
                $prixLivraison = 5 + 0.59 * $kilometres;
            }

            $prixParPersonne = $menu['prix_minimum'] / $menu['nombre_personnes_min'];
            $sousTotalMenu = $prixParPersonne * $nombrePersonnes;
            $remise = 0;
            if ($nombrePersonnes >= $menu['nombre_personnes_min'] + 5) {
                $remise = round($sousTotalMenu * 0.10, 2);
            }
            $prixMenu = round($sousTotalMenu - $remise, 2);

            $update = $pdo->prepare(
                'UPDATE commande SET
                    adresse_prestation = ?, ville = ?, kilometres = ?,
                    date_prestation = ?, heure = ?, lieu = ?,
                    nombre_personnes = ?, prix_menu = ?, prix_livraison = ?, remise = ?, motif_annulation = ?, mode_contact_annulation = ?
                 WHERE id = ?'
            );

            $update->execute([
                $adressePrestation,
                $ville,
                $kilometres,
                $datePrestation,
                $heure,
                $lieu,
                $nombrePersonnes,
                $prixMenu,
                $prixLivraison,
                $remise,
                $motifModif,
                $modeContactModif,
                $id
                
            ]);

            if ($update->rowCount() > 0) {
                $message = 'Commande mise à jour.';
                require_once 'includes/mongo.php';
                if (!syncCommandeMongo($pdo, $id)) {
                    $erreur = 'Modification enregistrée, mais la synchronisation MongoDB a échoué. Lancez php bin/sync-mongo.php';
                }
            } else {
                $erreur = 'Impossible de modifier cette commande.';
            }
        }
        }
    } else {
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

                require_once 'includes/mongo.php';
                if (!syncCommandeMongo($pdo, $id)) {
                    $erreur = 'Statut enregistré, mais la synchronisation MongoDB a échoué. Lancez php bin/sync-mongo.php';
                }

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
            <?php echo csrfField(); ?>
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

    <?php if ($commande['statut_actuel'] !== 'annulée' && $commande['statut_actuel'] !== 'terminée' && $commande['statut_actuel'] !== 'terminee') { ?>
        <h2>Annuler la commande</h2>
        <form method="post">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="annuler">

            <label for="motif_annulation">Motif d'annulation</label>
            <textarea name="motif_annulation" id="motif_annulation" required></textarea>

            <label for="mode_contact">Client contacté par</label>
            <select name="mode_contact" id="mode_contact" required>
                <option value="gsm">Téléphone</option>
                <option value="mail">Email</option>
            </select>

            <button type="submit">Annuler la commande</button>

        </form>

        <h2>Modifier la commande</h2>

        <form method="post">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="modifier">

            <label for="nombre_personnes">Nombre de personnes</label>
            <input type="number" name="nombre_personnes" id="nombre_personnes" min="1" required
                value="<?php echo (int) $commande['nombre_personnes']; ?>">

            <label for="adresse_prestation">Adresse de prestation</label>
            <input type="text" name="adresse_prestation" id="adresse_prestation" required
                value="<?php echo htmlspecialchars($commande['adresse_prestation']); ?>">

            <label for="ville">Ville de prestation</label>
            <input type="text" name="ville" id="ville" required
                value="<?php echo htmlspecialchars($commande['ville']); ?>">

            <label for="kilometres">Kilometres</label>
            <input step="0.01" type="number" name="kilometres" id="kilometres" required
                value="<?php echo htmlspecialchars($commande['kilometres']); ?>">

            <label for="date_prestation">Date de prestation</label>
            <input type="date" name="date_prestation" id="date_prestation" required
                value="<?php echo htmlspecialchars($commande['date_prestation']); ?>">

            <label for="heure">Heure de prestation</label>
            <input type="time" name="heure" id="heure" required
                value="<?php echo htmlspecialchars($commande['heure']); ?>">

            <label for="lieu">lieu de prestation</label>
            <input type="text" name="lieu" id="lieu" required
                value="<?php echo htmlspecialchars($commande['lieu']); ?>">
            <label for="motif_modif">Motif de modification</label>
            <textarea name="motif_modif" id="motif_modif" required></textarea>
            <label for="mode_contact_modif">Client contacté par</label>
            <select name="mode_contact_modif" id="mode_contact_modif" required>
                <option value="gsm">Téléphone</option>
                <option value="mail">Email</option>
            </select>

            <button type="submit">Enregistrer les modifications</button>

        </form>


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