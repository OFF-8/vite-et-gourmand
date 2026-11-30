<?php
require 'includes/db.php';
$requete = $pdo->prepare('SELECT note, commentaire FROM avis WHERE etat = ?');
$requete->execute(['valide']);
$avis = $requete->fetchAll();

include 'includes/header.php';
?>
<main id="contenu">
    <section class="hero">
        <h1>Vite & Gourmand</h1>
        <p>Découvrez nos menus</p>
        <a class="btn" href="menus.php">Nos menus</a>
    </section>
    <section class="equipe" aria-labelledby="titre-equipe">
        <h2 id="titre-equipe">L'équipe</h2>
        <div>
            <h3>José — Responsable de l'établissement</h3>
            <p>José coordonne l'organisation et le service afin de garantir une expérience fiable, agréable et adaptée à chaque client.</p>
        </div>
        <div>
            <h3>Julie — Responsable de cuisine</h3>
            <p>Passionnée par la gastronomie, Julie veille à la qualité des plats et à la sélection de produits frais pour vous proposer une cuisine généreuse et soignée.</p>
        </div>
    </section>
    <section class="avis" aria-labelledby="titre-avis">
        <h2 id="titre-avis">Avis clients</h2>
        <?php if (count($avis) === 0) { ?>
            <p>Aucun avis pour le moment.</p>
        <?php } ?>
        <?php foreach ($avis as $unAvis) { ?>
            <p><?php echo (int) $unAvis['note']; ?>/5 — <?php echo htmlspecialchars($unAvis['commentaire']); ?></p>
        <?php } ?>
    </section>
</main>
<?php include 'includes/footer.php'; ?>
