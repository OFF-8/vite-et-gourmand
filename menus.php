<?php
require 'includes/db.php';
$menus = $pdo->query(
    'SELECT menu.id, menu.titre, menu.description, menu.nombre_personnes_min, menu.prix_minimum,
            theme.nom AS theme, regime.nom AS regime
     FROM menu
     JOIN theme ON theme.id = menu.theme_id
     JOIN regime ON regime.id = menu.regime_id'
)->fetchAll();

include 'includes/header.php';
?>
<main id="contenu">
    <h1>Nos menus</h1>

    <form id="filtres">
        <div class="filtre-champ">
            <label for="prix-min">Prix min</label>
            <input type="number" id="prix-min" name="prix-min" min="0">
        </div>

        <div class="filtre-champ">
            <label for="prix-max">Prix max</label>
            <input type="number" id="prix-max" name="prix-max" min="0">
        </div>

        <div class="filtre-champ">
            <label for="filtre-theme">Thème</label>
            <select id="filtre-theme" name="filtre-theme">
                <option value="">Tous</option>
                <option value="Noël">Noël</option>
                <option value="Pâques">Pâques</option>
                <option value="Anniversaire">Anniversaire</option>
                <option value="Evenement Professionnel">Evenement Professionnel</option>
            </select>
        </div>

        <div class="filtre-champ">
            <label for="filtre-regime">Régime</label>
            <select id="filtre-regime" name="filtre-regime">
                <option value="">Tous</option>
                <option value="Classique">Classique</option>
                <option value="Végétarien">Végétarien</option>
                <option value="Vegan">Vegan</option>
            </select>
        </div>

        <div class="filtre-champ">
            <label for="filtre-personnes">Personnes (min du menu)</label>
            <input type="number" id="filtre-personnes" name="filtre-personnes" min="1">
        </div>
    </form>

    <p id="aucun-menu" hidden>Aucun menu ne correspond.</p>

    <?php foreach ($menus as $unMenu) { ?>
        <article
            class="carte-menu"
            data-prix="<?php echo htmlspecialchars($unMenu['prix_minimum']); ?>"
            data-theme="<?php echo htmlspecialchars($unMenu['theme']); ?>"
            data-regime="<?php echo htmlspecialchars($unMenu['regime']); ?>"
            data-personnes="<?php echo (int) $unMenu['nombre_personnes_min']; ?>">
            <h2><?php echo htmlspecialchars($unMenu['titre']); ?></h2>
            <p><?php echo htmlspecialchars($unMenu['description']); ?></p>
            <p><?php echo (int) $unMenu['nombre_personnes_min']; ?> personnes min</p>
            <p><?php echo number_format((float) $unMenu['prix_minimum'], 2, '.', ''); ?> €</p>
            <p><a href="fiche-menu.php?id=<?php echo (int) $unMenu['id']; ?>">Voir le détail</a></p>
        </article>
    <?php } ?>
</main>
<?php include 'includes/footer.php'; ?>
