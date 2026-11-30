<?php
require 'includes/auth.php';
exigeRole(['administrateur']);
require 'includes/mongo.php';

$erreur = '';
$labels = [];
$counts = [];
$caTotal = null;
$menusFiltres = [];

$menuIdFiltre = (int) ($_GET['menu_id'] ?? 0);
$debut = trim($_GET['debut'] ?? '');
$fin = trim($_GET['fin'] ?? '');

try {
    $collection = collectionCommandes();

    $statutsAnnules = ['annulée', 'annulee'];

    $pipelineGraphique = [
        ['$match' => ['statut' => ['$nin' => $statutsAnnules]]],
        [
            '$group' => [
                '_id' => '$menuId',
                'titreMenu' => ['$first' => '$titreMenu'],
                'nombre' => ['$sum' => 1],
            ],
        ],
        ['$sort' => ['titreMenu' => 1]],
    ];

    foreach ($collection->aggregate($pipelineGraphique) as $doc) {
        $labels[] = $doc['titreMenu'] ?? ('Menu #' . $doc['_id']);
        $counts[] = (int) $doc['nombre'];
    }

    foreach ($collection->distinct('menuId') as $mid) {
        $exemple = $collection->findOne(['menuId' => (int) $mid]);
        $menusFiltres[] = [
            'id' => (int) $mid,
            'titre' => $exemple['titreMenu'] ?? ('Menu #' . $mid),
        ];
    }

    if ($debut !== '' && $fin !== '' && $fin < $debut) {
        $erreur = 'La date de fin doit être postérieure ou égale à la date de début.';
    } else {
        $matchCa = ['statut' => ['$nin' => $statutsAnnules]];
        if ($menuIdFiltre > 0) {
            $matchCa['menuId'] = $menuIdFiltre;
        }
        if ($debut !== '' && $fin !== '') {
            $matchCa['dateCommande'] = ['$gte' => $debut, '$lte' => $fin];
        } elseif ($debut !== '') {
            $matchCa['dateCommande'] = ['$gte' => $debut];
        } elseif ($fin !== '') {
            $matchCa['dateCommande'] = ['$lte' => $fin];
        }

        $pipelineCa = [
            ['$match' => $matchCa],
            [
                '$group' => [
                    '_id' => null,
                    'total' => ['$sum' => '$montant'],
                ],
            ],
        ];

        $caTotal = 0.0;
        foreach ($collection->aggregate($pipelineCa) as $doc) {
            $caTotal = round((float) $doc['total'], 2);
        }
    }
} catch (Throwable $e) {
    $erreur = 'Impossible de lire MongoDB : ' . $e->getMessage();
}

include 'includes/header.php';
?>
<main>
    <h1>Statistiques</h1>
    <p><a href="espace-admin.php">Retour à l'administration</a></p>

    <?php if ($erreur !== '') { ?>
        <p><?php echo htmlspecialchars($erreur); ?></p>
    <?php } ?>

    <h2>Commandes par menu</h2>
    <?php if (count($labels) === 0 && $erreur === '') { ?>
        <p>Aucune commande à afficher (hors annulées).</p>
    <?php } else { ?>
        <canvas id="graphique-menus" width="400" height="200"></canvas>
    <?php } ?>

    <h2>Chiffre d'affaires</h2>
    <form method="get" action="statistiques.php">
        <label for="menu_id">Menu</label>
        <select name="menu_id" id="menu_id">
            <option value="0">Tous les menus</option>
            <?php foreach ($menusFiltres as $m) { ?>
                <option value="<?php echo (int) $m['id']; ?>"
                    <?php echo $menuIdFiltre === (int) $m['id'] ? ' selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['titre']); ?>
                </option>
            <?php } ?>
        </select>

        <label for="debut">Du</label>
        <input type="date" name="debut" id="debut" value="<?php echo htmlspecialchars($debut); ?>">

        <label for="fin">Au</label>
        <input type="date" name="fin" id="fin" value="<?php echo htmlspecialchars($fin); ?>">

        <button type="submit">Calculer</button>
    </form>

    <?php if ($caTotal !== null) { ?>
        <p>Total : <?php echo number_format($caTotal, 2, ',', ' '); ?> €</p>
    <?php } ?>
</main>

<?php if (count($labels) > 0) { ?>
<script src="assets/js/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('graphique-menus');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($labels, JSON_UNESCAPED_UNICODE); ?>,
        datasets: [{
            label: 'Nombre de commandes',
            data: <?php echo json_encode($counts); ?>,
            backgroundColor: '#8C2F39'
        }]
    },
    options: {
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1 }
            }
        }
    }
});
</script>
<?php } ?>

<?php include 'includes/footer.php'; ?>
