<?php
// Liste des entreprises partenaires
require __DIR__ . '/../includes/config.php';

Session::exigerConnexion('../');

$entreprises = (new EntrepriseRepository())->listerTous();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entreprises partenaires</title>
    <link rel="stylesheet" href="../assets/css/css.css">
</head>
<body>

<?php $racine = '../'; require __DIR__ . '/../includes/header.php'; ?>

<h1>Entreprises partenaires</h1>

<?php if (empty($entreprises)): ?>
    <p>Aucune entreprise pour le moment.</p>
<?php else: ?>
    <div class="liste-evenements">
        <?php foreach ($entreprises as $e): ?>
            <div class="carte-evenement">
                <h2><?= htmlspecialchars($e->getNom()) ?></h2>
                <p><?= htmlspecialchars($e->getAdresse()) ?></p>
                <a href="entreprise.php?id=<?= $e->getIdEntreprise() ?>">Voir le profil</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
