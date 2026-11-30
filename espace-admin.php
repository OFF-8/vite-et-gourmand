<?php
require 'includes/auth.php';
exigeRole(['administrateur']);
require 'includes/db.php';
require 'vendor/autoload.php';
require 'includes/csrf.php';

$erreur = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'creer') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        if ($mot_de_passe !== $confirmation) {
            $erreur = 'Les mots de passe ne sont pas identiques.';
        } elseif (
            strlen($mot_de_passe) < 10
            || !preg_match('/[A-Z]/', $mot_de_passe)
            || !preg_match('/[a-z]/', $mot_de_passe)
            || !preg_match('/[0-9]/', $mot_de_passe)
            || !preg_match('/[^A-Za-z0-9]/', $mot_de_passe)
        ) {
            $erreur = 'Mot de passe trop faible (10 caractères, majuscule, minuscule, chiffre, caractère spécial).';
        } else {
            $deja = $pdo->prepare('SELECT id FROM utilisateur WHERE email = ?');
            $deja->execute([$email]);

            if ($deja->fetch()) {
                $erreur = 'Cet e-mail est déjà utilisé.';
            } else {
                $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                $ajout = $pdo->prepare(
                    'INSERT INTO utilisateur (nom, prenom, email, gsm, adresse, code_postal, ville, mot_de_passe, role, actif)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ajout->execute([
                    $nom,
                    $prenom,
                    $email,
                    '-',
                    '-',
                    '-',
                    '-',
                    $hash,
                    'employe',
                    1
                ]);

                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = '127.0.0.1';
                $mail->Port = 1025;
                $mail->SMTPAuth = false;
                $mail->CharSet = 'UTF-8';
                $mail->setFrom('contact@vite-et-gourmand.test', 'Vite & Gourmand');
                $mail->addAddress($email);
                $mail->Subject = 'Compte employé — Vite & Gourmand';
                $mail->Body =
                    'Bonjour ' . $prenom . ",\n\n"
                    . "Un compte employé a été créé pour vous.\n"
                    . "Connectez-vous avec votre e-mail. Le mot de passe vous a été communiqué par José.\n\n"
                    . "L'équipe Vite & Gourmand";
                $mail->send();

                $message = 'Employé créé.';
            }
        }
    } elseif ($action === 'desactiver') {
        $id = (int) ($_POST['id'] ?? 0);
        $desactive = $pdo->prepare(
            "UPDATE utilisateur SET actif = 0 WHERE id = ? AND role = 'employe'"
        );
        $desactive->execute([$id]);

        if ($desactive->rowCount() > 0) {
            $message = 'Employé désactivé.';
        } else {
            $erreur = 'Employé introuvable.';
        }
    }
}

$reqEmployes = $pdo->prepare(
    "SELECT id, nom, prenom, email, actif
     FROM utilisateur
     WHERE role = 'employe'
     ORDER BY nom, prenom"
);
$reqEmployes->execute();
$employes = $reqEmployes->fetchAll();

include 'includes/header.php';
?>
<main>
    <h1>Espace administrateur</h1>
    <p><a href="statistiques.php">Statistiques (graphique et chiffre d'affaires)</a></p>

    <?php if ($erreur !== '') { ?>
        <p><?php echo htmlspecialchars($erreur); ?></p>
    <?php } ?>
    <?php if ($message !== '') { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <h2>Créer un employé</h2>
    <form method="post">
        <?php echo csrfField(); ?>
        <input type="hidden" name="action" value="creer">

        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" required>

        <label for="prenom">Prénom</label>
        <input type="text" id="prenom" name="prenom" required>

        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <label for="confirmation">Confirmation</label>
        <input type="password" id="confirmation" name="confirmation" required>

        <button type="submit">Créer l'employé</button>
    </form>

    <h2>Employés</h2>
    <?php if (count($employes) === 0) { ?>
        <p>Aucun employé.</p>
    <?php } ?>
    <?php foreach ($employes as $e) { ?>
        <article>
            <p>
                <?php echo htmlspecialchars($e['prenom'] . ' ' . $e['nom']); ?>
                — <?php echo htmlspecialchars($e['email']); ?>
                — <?php echo ((int) $e['actif'] === 1) ? 'actif' : 'désactivé'; ?>
            </p>
            <?php if ((int) $e['actif'] === 1) { ?>
                <form method="post">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="desactiver">
                    <input type="hidden" name="id" value="<?php echo (int) $e['id']; ?>">
                    <button type="submit">Désactiver</button>
                </form>
            <?php } ?>
        </article>
    <?php } ?>
</main>
<?php include 'includes/footer.php'; ?>
