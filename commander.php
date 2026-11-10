<?php
session_start();
require 'includes/db.php';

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
    echo '<main><h1>Menu introuvable</h1></main>';
    include 'includes/footer.php';
    exit;
}
$reqUser = $pdo->prepare('SELECT nom, prenom, email, gsm, adresse, ville FROM utilisateur WHERE id = ?');
$reqUser->execute([$_SESSION['id']]);
$client = $reqUser->fetch();
?>
<?php include 'includes/header.php'; ?>
<main>
    <h1>Commander : <?php echo htmlspecialchars($menu['titre']); ?></h1>
    <p>Conditions : <?php echo htmlspecialchars($menu['conditions']); ?></p>
    <form method="post" action="commander.php?menu_id=<?php echo (int) $menu['id']; ?>">

        <label for="nom">Nom</label>
        <input type="text" name="nom" id="nom" required
            value="<?php echo htmlspecialchars($client['nom']); ?>">

        <label for="prenom">Prénom</label>
        <input type="text" name="prenom" id="prenom" required
            value="<?php echo htmlspecialchars($client['prenom']); ?>">

        <label for="email">E-mail</label>
        <input type="email" name="email" id="email" required
            value="<?php echo htmlspecialchars($client['email']); ?>">

        <label for="gsm">Téléphone</label>
        <input type="tel" name="gsm" id="gsm" required
            value="<?php echo htmlspecialchars($client['gsm']); ?>">

        <label for="adresse_prestation">Adresse de prestation</label>
        <input type="text" name="adresse_prestation" id="adresse_prestation" required>

        <label for="ville">Ville</label>
        <input type="text" name="ville" id="ville" required
            value="<?php echo htmlspecialchars($client['ville']); ?>">

        <label for="kilometres">Kilomètres (hors Bordeaux)</label>
        <input type="number" name="kilometres" id="kilometres" step="0.01" min="0" required>

        <label for="nombre_personnes">Nombre de personnes</label>
        <input type="number" name="nombre_personnes" id="nombre_personnes" min="1" required>

        <label for="date_prestation">Date de prestation</label>
        <input type="date" name="date_prestation" id="date_prestation" required>

        <label for="heure">Heure</label>
        <input type="time" name="heure" id="heure" required>

        <label for="lieu">Lieu</label>
        <input type="text" name="lieu" id="lieu" required>

        <button type="submit">Commander</button>
    </form>
</main>
<?php include 'includes/footer.php'; ?>