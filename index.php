<?php
require 'includes/db.php';

$requete = $pdo->prepare('SELECT note, commentaire FROM avis WHERE etat = ? ORDER BY id DESC LIMIT 6');
$requete->execute(['valide']);
$avis = $requete->fetchAll();

$menus = $pdo->query(
    'SELECT menu.id, menu.titre, menu.prix_minimum,
            (SELECT chemin FROM image_menu WHERE image_menu.menu_id = menu.id LIMIT 1) AS image
     FROM menu
     ORDER BY menu.id
     LIMIT 3'
)->fetchAll();

include 'includes/header.php';
?>
<main id="contenu">
    <section class="hero">
        <article>
        <p id="badge">TRAITEUR À BORDEAUX DEPUIS 25 ANS</p>
        <p id="fondateurs">Julie & José</p>
        <h1>Vite &amp; <span class="titre-dore">Gourmand</span></h1>
        <p class="description">Des menus raffinés et généreux pour vos réceptions : Noël, Pâques, anniversaire événements professionnels.</p>
        <p class="hero-actions">
            <a class="btn" href="menus.php">Découvrir nos menus</a>
            <a class="btn btn-secondaire" href="contact.php">Nous contacter</a>
        </p>
        </article>

        <article class="multi-card">
            <h2>L'art de recevoir</h2>       
            <div class="mini-cards">
                <p class="mini-card">25+<br>ANS D'EXPERIENCE</p>
                <p class="mini-card">100%<br>FAIT MAISON</p>
                <p class="mini-card">Bordeaux<br>LIVRAISON LOCAL</p>
            </div>
        </article>
    </section>

    <section class="equipe" aria-labelledby="titre-equipe">
        <article class="carte-equipe">
            <img src="assets/images/julie.jpg" alt="Julie, responsable de cuisine">
            <div class="presentation">
                <h3>Julie</h3>
                <p class="role">Responsable de cuisine</p>
                <p class="description">Passionnée par la gastronomie, Julie veille à la qualité des plats et à la sélection de produits frais pour vous proposer une cuisine généreuse et soignée.</p>
            </div>
        </article>

        <article class="carte-equipe">
            <img src="assets/images/jose.jpg" alt="José, responsable de l'établissement">
            <div class="presentation">
                <h3>José</h3>
                <p class="role">Responsable de l'établissement</p>
                <p class="description">José coordonne l'organisation et le service afin de garantir une expérience fiable, agréable et adaptée à chaque client.</p>
            </div>
        </article>
    </section>

    <section class="atouts" aria-labelledby="titre-atouts">
        <h2 id="titre-atouts">Pourquoi nous choisir ?</h2>
        <ul>
            <li>Menus sur mesure</li>
            <li>Livraison à Bordeaux</li>
            <li>25 ans d'expérience</li>
        </ul>
    </section>

    <section class="menus-accueil" aria-labelledby="titre-menus">
        <h2 id="titre-menus">Nos menus</h2>
        <div class="liste-menus">
            <?php foreach ($menus as $unMenu) { ?>
                <article class="carte-menu-accueil">
                    <?php if (!empty($unMenu['image'])) { ?>
                        <img src="<?php echo htmlspecialchars($unMenu['image']); ?>"
                             alt="<?php echo htmlspecialchars($unMenu['titre']); ?>">
                    <?php } ?>
                    <h3><?php echo htmlspecialchars($unMenu['titre']); ?></h3>
                    <p>À partir de <?php echo number_format((float) $unMenu['prix_minimum'], 2, ',', ' '); ?> €</p>
                    <a class="btn" href="fiche-menu.php?id=<?php echo (int) $unMenu['id']; ?>">Voir le menu</a>
                </article>
            <?php } ?>
        </div>
        <p><a href="menus.php">Voir tous les menus</a></p>
    </section>

    <section class="bandeau">
        <h2>Un événement à organiser ?</h2>
        <a class="btn btn-clair" href="menus.php">Découvrir nos menus</a>
    </section>

    <section class="avis" aria-labelledby="titre-avis">
        <h2 id="titre-avis">Avis clients</h2>
        <?php if (count($avis) === 0) { ?>
            <p>Aucun avis pour le moment.</p>
        <?php } ?>
        <?php foreach ($avis as $unAvis) { ?>
            <blockquote>
                <p><?php echo (int) $unAvis['note']; ?>/5 — <?php echo htmlspecialchars($unAvis['commentaire']); ?></p>
            </blockquote>
        <?php } ?>
    </section>
</main>
<?php include 'includes/footer.php'; ?>
