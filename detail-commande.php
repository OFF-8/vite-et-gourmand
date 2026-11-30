<?php
require 'includes/auth.php';
exigeRole(['utilisateur']);
require 'includes/db.php';
require 'includes/csrf.php';

function commandeTerminee(string $statut): bool
{
    return in_array($statut, ['terminee', 'terminée'], true);
}

$id = (int) ($_GET['id'] ?? 0);
$erreur = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeCsrf();
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $commande['statut_actuel'] === 'en attente') {
    $action = $_POST['action'] ?? '';

    if ($action === 'modifier') {
        $adressePrestation = trim($_POST['adresse_prestation'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        $datePrestation = $_POST['date_prestation'] ?? '';
        $heure = $_POST['heure'] ?? '';
        $lieu = trim($_POST['lieu'] ?? '');
        $nombrePersonnes = (int) ($_POST['nombre_personnes'] ?? 0);
        $kilometres = (float) ($_POST['kilometres'] ?? 0);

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
                    nombre_personnes = ?, prix_menu = ?, prix_livraison = ?, remise = ?
                 WHERE id = ? AND utilisateur_id = ? AND statut_actuel = ?'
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
                $id,
                $_SESSION['id'],
                'en attente',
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

    if ($action === 'annuler') {
        $motif = trim($_POST['motif_annulation'] ?? '');
        if ($motif === '') {
            $erreur = 'Indiquez un motif pour annuler.';
        } else {
            try {
                $pdo->beginTransaction();

                $stock = $pdo->prepare('UPDATE menu SET stock = stock + 1 WHERE id = ?');
                $stock->execute([$commande['menu_id']]);

                $annule = $pdo->prepare(
                    'UPDATE commande SET statut_actuel = ?, motif_annulation = ?
                     WHERE id = ? AND utilisateur_id = ? AND statut_actuel = ?'
                );
                $annule->execute(['annulée', $motif, $id, $_SESSION['id'], 'en attente']);

                if ($annule->rowCount() === 0) {
                    throw new Exception('Annulation impossible');
                }

                $hist = $pdo->prepare(
                    'INSERT INTO historique_statut (commande_id, statut_actuel, date_heure) VALUES (?, ?, ?)'
                );
                $hist->execute([$id, 'annulée', date('Y-m-d H:i:s')]);

                $pdo->commit();
                $message = 'Commande annulée.';
                require_once 'includes/mongo.php';
                if (!syncCommandeMongo($pdo, $id)) {
                    $erreur = 'Annulation enregistrée, mais la synchronisation MongoDB a échoué. Lancez php bin/sync-mongo.php';
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $erreur = "Impossible d'annuler la commande.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'avis') {
    if (!commandeTerminee($commande['statut_actuel'])) {
        $erreur = "Vous ne pouvez laisser un avis que pour une commande terminée.";
    } else {
        $dejaAvis = $pdo->prepare('SELECT id FROM avis WHERE commande_id = ?');
        $dejaAvis->execute([$id]);
        if ($dejaAvis->fetch()) {
            $erreur = 'Un avis existe déjà pour cette commande.';
        } else {
            $note = (int) ($_POST['note'] ?? 0);
            $commentaire = trim($_POST['commentaire'] ?? '');
            if ($note < 1 || $note > 5) {
                $erreur = 'La note doit être entre 1 et 5.';
            } elseif ($commentaire === '') {
                $erreur = 'Le commentaire est obligatoire.';
            } else {
                $insertAvis = $pdo->prepare(
                    'INSERT INTO avis (commande_id, note, commentaire, etat) VALUES (?, ?, ?, ?)'
                );
                $insertAvis->execute([$id, $note, $commentaire, 'en_attente']);
                $message = 'Merci. Votre avis est en attente de validation.';
            }
        }
    }
}

$req->execute([$id, $_SESSION['id']]);
$commande = $req->fetch();

$reqAvis = $pdo->prepare('SELECT note, commentaire, etat FROM avis WHERE commande_id = ?');
$reqAvis->execute([$id]);
$avis = $reqAvis->fetch();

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
    <p>Menu : <?php echo htmlspecialchars($commande['titre']); ?></p>
    <p>Date : <?php echo htmlspecialchars($commande['date_prestation']); ?>
        à <?php echo htmlspecialchars($commande['heure']); ?></p>
    <p>Lieu : <?php echo htmlspecialchars($commande['lieu']); ?></p>
    <p>Adresse : <?php echo htmlspecialchars($commande['adresse_prestation']); ?>,
        <?php echo htmlspecialchars($commande['ville']); ?></p>
    <p>Personnes : <?php echo (int) $commande['nombre_personnes']; ?></p>
    <p>Prix menu : <?php echo htmlspecialchars($commande['prix_menu']); ?> € —
        Livraison : <?php echo htmlspecialchars($commande['prix_livraison']); ?> €</p>
    <?php if ((float) $commande['remise'] > 0) { ?>
        <p>Remise : <?php echo htmlspecialchars($commande['remise']); ?> €</p>
    <?php } ?>
    <p>Statut : <?php echo htmlspecialchars($commande['statut_actuel']); ?></p>
    <?php if ($commande['motif_annulation']) { ?>
        <p>Motif d'annulation : <?php echo htmlspecialchars($commande['motif_annulation']); ?></p>
    <?php } ?>

    <?php if ($commande['statut_actuel'] === 'en attente') { ?>
        <h2>Modifier la commande</h2>
        <form method="post">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="modifier">
            <label for="adresse_prestation">Adresse de prestation</label>
            <input type="text" name="adresse_prestation" id="adresse_prestation" required
                value="<?php echo htmlspecialchars($commande['adresse_prestation']); ?>">
            <label for="ville">Ville</label>
            <input type="text" name="ville" id="ville" required
                value="<?php echo htmlspecialchars($commande['ville']); ?>">
            <label for="kilometres">Kilomètres</label>
            <input type="number" name="kilometres" id="kilometres" step="0.01" min="0" required
                value="<?php echo htmlspecialchars($commande['kilometres']); ?>">
            <label for="nombre_personnes">Nombre de personnes</label>
            <input type="number" name="nombre_personnes" id="nombre_personnes" min="1" required
                value="<?php echo (int) $commande['nombre_personnes']; ?>">
            <label for="date_prestation">Date</label>
            <input type="date" name="date_prestation" id="date_prestation" required
                value="<?php echo htmlspecialchars($commande['date_prestation']); ?>">
            <label for="heure">Heure</label>
            <input type="time" name="heure" id="heure" required
                value="<?php echo htmlspecialchars($commande['heure']); ?>">
            <label for="lieu">Lieu</label>
            <input type="text" name="lieu" id="lieu" required
                value="<?php echo htmlspecialchars($commande['lieu']); ?>">
            <button type="submit">Enregistrer les modifications</button>
        </form>

        <h2>Annuler la commande</h2>
        <form method="post">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="annuler">
            <label for="motif_annulation">Motif</label>
            <textarea name="motif_annulation" id="motif_annulation" required></textarea>
            <button type="submit">Annuler la commande</button>
        </form>
    <?php } else { ?>
        <p>Vous ne pouvez plus modifier cette commande.</p>
    <?php } ?>

    <?php if (commandeTerminee($commande['statut_actuel'])) { ?>
        <h2>Votre avis</h2>
        <?php if ($avis) { ?>
            <p>Note : <?php echo (int) $avis['note']; ?> / 5</p>
            <p><?php echo htmlspecialchars($avis['commentaire']); ?></p>
            <p>État : <?php echo htmlspecialchars($avis['etat']); ?></p>
        <?php } else { ?>
            <form method="post">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="avis">
                <label for="note">Note (1 à 5)</label>
                <select name="note" id="note" required>
                    <option value="">Choisir</option>
                    <?php for ($n = 1; $n <= 5; $n++) { ?>
                        <option value="<?php echo $n; ?>"><?php echo $n; ?></option>
                    <?php } ?>
                </select>
                <label for="commentaire">Commentaire</label>
                <textarea name="commentaire" id="commentaire" required></textarea>
                <button type="submit">Envoyer mon avis</button>
            </form>
        <?php } ?>
    <?php } ?>

    <h2>Suivi de la commande</h2>
    <?php foreach ($historique as $ligne) { ?>
        <p>
            <?php echo htmlspecialchars($ligne['date_heure']); ?>
            — <?php echo htmlspecialchars($ligne['statut_actuel']); ?>
        </p>
    <?php } ?>
    <p><a href="espace-utilisateur.php">Retour à mon espace</a></p>
</main>
<?php include 'includes/footer.php'; ?>