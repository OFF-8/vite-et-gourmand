<?php
session_start();
require 'includes/db.php';
require 'includes/csrf.php';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeCsrf();
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $requete = $pdo->prepare('SELECT id, prenom, mot_de_passe, role, actif FROM utilisateur WHERE email = ?');
    $requete->execute([$email]);
    $utilisateur = $requete->fetch();
    if (!$utilisateur || !password_verify($mot_de_passe, $utilisateur['mot_de_passe']) || $utilisateur['actif'] == 0) {
        $erreur = 'Email ou mot de passe incorrect';
    } else {
        $_SESSION['id'] = $utilisateur['id'];
        $_SESSION['role'] = $utilisateur['role'];
        $_SESSION['prenom'] = $utilisateur['prenom'];
        if (!empty($_SESSION['apres_connexion'])) {
            $ouAller = $_SESSION['apres_connexion'];
            unset($_SESSION['apres_connexion']);
            header('Location: ' . $ouAller);
            exit;
        }
        header('Location: index.php');
        exit;
    }
}

include 'includes/header.php';
$emailSaisi = trim($_POST['email'] ?? '');
?>
<main id="contenu" class="page-auth">
    <div class="bloc-auth">
        <h1>Connexion</h1>
        <?php if ($erreur !== '') { ?>
            <p class="erreur-champ" id="err-connexion" role="alert"><?php echo htmlspecialchars($erreur); ?></p>
        <?php } ?>
        <form method="post">
            <?php echo csrfField(); ?>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required
                value="<?php echo htmlspecialchars($emailSaisi); ?>"
                <?php echo $erreur !== '' ? 'aria-invalid="true" aria-describedby="err-connexion"' : ''; ?>>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required
                <?php echo $erreur !== '' ? 'aria-invalid="true" aria-describedby="err-connexion"' : ''; ?>>

            <p class="liens-auth">
                <a href="inscription.php">Créer un compte</a>
                <span aria-hidden="true"> · </span>
                <a href="mot-de-passe-oublie.php">Mot de passe oublié</a>
            </p>

            <button type="submit" class="btn btn-plein">Se connecter</button>
        </form>
    </div>
</main>
<?php include 'includes/footer.php'; ?>