<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';
require 'includes/csrf.php';

$message = '';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigeCsrf();
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($titre === '' || $description === '' || $email === '') {
        $erreur = 'Tous les champs sont obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse e-mail invalide.';
    } elseif (empty($_POST['rgpd'])) {
        $erreur = 'Vous devez accepter l’utilisation de vos données.';
    } else {
        $date = date('Y-m-d H:i:s');
        $insert = $pdo->prepare(
            'INSERT INTO message_contact (titre, description, email, date) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$titre, $description, $email, $date]);

        require_once 'includes/mailer.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        configurerMail($mail);
        $mail->addAddress(env('CONTACT_EMAIL', 'jose.garcia@example.com'));
        $mail->addReplyTo($email);
        $mail->Subject = 'Contact : ' . $titre;
        $mail->Body = "E-mail du visiteur : $email\n\n$description";
        $mail->send();

        $message = 'Votre message a bien été envoyé. Nous vous répondrons rapidement.';
    }
}
?>
<?php include 'includes/header.php'; ?>
<main id="contenu">
    <h1>Nous contacter</h1>
    <?php if ($erreur !== '') { ?>
        <p class="erreur-champ" role="alert"><?php echo htmlspecialchars($erreur); ?></p>
    <?php } ?>
    <?php if ($message !== '') { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>
    <form class="form-contact" action="contact.php" method="post">
        <?php echo csrfField(); ?>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" required
            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">

        <label for="objet">Objet</label>
        <input type="text" name="titre" id="objet" required
            value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>">

        <label for="message">Message</label>
        <textarea name="description" id="message" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

        <p class="champ-rgpd">
            <input type="checkbox" id="rgpd" name="rgpd" value="1" required>
            <label for="rgpd">J’accepte que mes données servent à me recontacter.</label>
        </p>

        <button type="submit" class="btn">Envoyer</button>
    </form>
</main>
<?php include 'includes/footer.php'; ?>