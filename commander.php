<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';
require 'includes/csrf.php';

$menuId = (int) ($_GET['menu_id'] ?? 0);

if (!isset($_SESSION['id'])) {
    $_SESSION['apres_connexion'] = 'commander.php?menu_id=' . $menuId;
    header('Location: connexion.php');
    exit;
}

if ($_SESSION['role'] !== 'utilisateur') {
    header('Location: acces-refuse.php');
    exit;
}
$requete = $pdo->prepare('SELECT id, titre, nombre_personnes_min, prix_minimum, conditions, stock FROM menu WHERE id = ?');
$requete->execute([$menuId]);
$menu = $requete->fetch();

if (!$menu) {
    include 'includes/header.php';
    echo '<main id="contenu"><h1>Menu introuvable</h1></main>';
    include 'includes/footer.php';
    exit;
}
$reqUser = $pdo->prepare('SELECT nom, prenom, email, gsm, adresse, ville FROM utilisateur WHERE id = ?');
$reqUser->execute([$_SESSION['id']]);
$client = $reqUser->fetch();
$erreur = '';
$message = '';
$erreurs = [];

$nom = $client['nom'];
$prenom = $client['prenom'];
$email = $client['email'];
$gsm = $client['gsm'];
$adressePrestation = '';
$ville = $client['ville'];
$datePrestation = '';
$heure = '';
$lieu = '';
$nombrePersonnes = '';
$kilometres = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeCsrf();
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $gsm = trim($_POST['gsm'] ?? '');
    $adressePrestation = trim($_POST['adresse_prestation'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $datePrestation = $_POST['date_prestation'] ?? '';
    $heure = $_POST['heure'] ?? '';
    $lieu = trim($_POST['lieu'] ?? '');
    $nombrePersonnes = (int) ($_POST['nombre_personnes'] ?? 0);
    $kilometres = (float) ($_POST['kilometres'] ?? 0);

    if ($nombrePersonnes < (int) $menu['nombre_personnes_min']) {
        $erreurs['nombre_personnes'] = 'Nombre de personnes insuffisant pour ce menu (minimum '
            . (int) $menu['nombre_personnes_min'] . ').';
        $erreur = $erreurs['nombre_personnes'];
    } elseif ((int) $menu['stock'] <= 0) {
        $erreur = "Ce menu n'est plus disponible.";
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

        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO commande (
                utilisateur_id, menu_id, nom, prenom, email, gsm,
                adresse_prestation, ville, kilometres, date_prestation, heure, lieu,
                nombre_personnes, prix_menu, prix_livraison, remise, statut_actuel, materiel_prete
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)');
            $insert->execute([
                $_SESSION['id'],
                $menu['id'],
                $nom,
                $prenom,
                $email,
                $gsm,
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
                'en attente'
            ]);

            $commandeId = (int) $pdo->lastInsertId();

            $hist = $pdo->prepare(
                'INSERT INTO historique_statut (commande_id, statut_actuel, date_heure) VALUES (?, ?, ?)'
            );
            $hist->execute([$commandeId, 'en attente', date('Y-m-d H:i:s')]);

            $stock = $pdo->prepare('UPDATE menu SET stock = stock - 1 WHERE id = ? AND stock > 0');
            $stock->execute([$menu['id']]);
            if ($stock->rowCount() === 0) {
                throw new Exception('Stock épuisé');
            }
            $titreMenu = $menu['titre'];
            $pdo->commit();
            $total = round($prixMenu + $prixLivraison, 2);

            require_once 'includes/mongo.php';
            if (!syncCommandeMongo($pdo, $commandeId)) {
                $erreur = 'Commande enregistrée, mais la synchronisation MongoDB a échoué. Lancez php bin/sync-mongo.php';
            }

            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = '127.0.0.1';
            $mail->Port = 1025;
            $mail->SMTPAuth = false;
            $mail->setFrom('contact@vite-et-gourmand.test', 'Vite & Gourmand');
            $mail->addAddress($email);
            $mail->Subject = 'Confirmation de commande — ' . $titreMenu;
            $mail->Body =
                'Bonjour ' . $prenom . ",\n\n"
                . "Votre commande est enregistrée (statut : en attente).\n\n"
                . "Menu : " . $titreMenu . "\n"
                . "Date : " . $datePrestation . ' à ' . $heure . "\n"
                . "Lieu : " . $lieu . "\n"
                . "Nombre de personnes : " . $nombrePersonnes . "\n\n"
                . "Prix menu : " . number_format($prixMenu, 2, ',', ' ') . " €\n"
                . "Livraison : " . number_format($prixLivraison, 2, ',', ' ') . " €\n"
                . ($remise > 0 ? "Remise : " . number_format($remise, 2, ',', ' ') . " €\n" : '')
                . "Total : " . number_format($total, 2, ',', ' ') . " €\n\n"
                . "L'équipe Vite & Gourmand";
            $mail->send();
            $message = 'Commande enregistrée (statut : en attente).';
            $requete->execute([$menuId]);
            $menu = $requete->fetch();
        } catch (Exception $e) {
            $pdo->rollBack();
            $erreur = "Impossible d'enregistrer la commande.";
        }
    }
}
?>


<?php include 'includes/header.php'; ?>
<main id="contenu">
    <h1>Commander : <?php echo htmlspecialchars($menu['titre']); ?></h1>
    <?php if ($erreur !== '' && !isset($erreurs['nombre_personnes'])) { ?>
        <p role="alert"><?php echo htmlspecialchars($erreur); ?></p>
    <?php } ?>
    <?php if ($message !== '') { ?>
        <p role="status"><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>
    <p>Conditions : <?php echo htmlspecialchars($menu['conditions']); ?></p>
    <form method="post" action="commander.php?menu_id=<?php echo (int) $menu['id']; ?>" novalidate>
        <?php echo csrfField(); ?>

        <label for="nom">Nom</label>
        <input type="text" name="nom" id="nom" required
            value="<?php echo htmlspecialchars($nom); ?>">

        <label for="prenom">Prénom</label>
        <input type="text" name="prenom" id="prenom" required
            value="<?php echo htmlspecialchars($prenom); ?>">

        <label for="email">E-mail</label>
        <input type="email" name="email" id="email" required
            value="<?php echo htmlspecialchars($email); ?>">

        <label for="gsm">Téléphone</label>
        <input type="tel" name="gsm" id="gsm" required
            value="<?php echo htmlspecialchars($gsm); ?>">

        <label for="adresse_prestation">Adresse de prestation</label>
        <input type="text" name="adresse_prestation" id="adresse_prestation" required
            value="<?php echo htmlspecialchars($adressePrestation); ?>">

        <label for="ville">Ville</label>
        <input type="text" name="ville" id="ville" required
            value="<?php echo htmlspecialchars($ville); ?>">

        <label for="kilometres">Kilomètres (hors Bordeaux)</label>
        <input type="number" name="kilometres" id="kilometres" step="0.01" min="0" required
            value="<?php echo htmlspecialchars((string) $kilometres); ?>">

        <label for="nombre_personnes">Nombre de personnes</label>
        <input type="number" name="nombre_personnes" id="nombre_personnes" min="1" required
            value="<?php echo htmlspecialchars((string) $nombrePersonnes); ?>"
            <?php echo isset($erreurs['nombre_personnes']) ? 'aria-invalid="true" aria-describedby="err-personnes"' : ''; ?>>
        <?php if (isset($erreurs['nombre_personnes'])) { ?>
            <p class="erreur-champ" id="err-personnes"><?php echo htmlspecialchars($erreurs['nombre_personnes']); ?></p>
        <?php } ?>

        <label for="date_prestation">Date de prestation</label>
        <input type="date" name="date_prestation" id="date_prestation" required
            value="<?php echo htmlspecialchars($datePrestation); ?>">

        <label for="heure">Heure</label>
        <input type="time" name="heure" id="heure" required
            value="<?php echo htmlspecialchars($heure); ?>">

        <label for="lieu">Lieu</label>
        <input type="text" name="lieu" id="lieu" required
            value="<?php echo htmlspecialchars($lieu); ?>">

        <button type="submit">Commander</button>
    </form>
</main>
<?php include 'includes/footer.php'; ?>