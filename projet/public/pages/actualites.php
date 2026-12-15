<?php
// Toutes les actualités (page publique)
require __DIR__ . '/../includes/config.php';

$actualites = (new ActualiteRepository())->lister();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualités</title>
    <link rel="stylesheet" href="../assets/css/css.css">
</head>
<body>

<?php $racine = '../'; require __DIR__ . '/../includes/header.php'; ?>

<h1>Actualités</h1>

<?php if (empty($actualites)): ?>
    <p>Aucune actualité pour le moment.</p>
<?php endif; ?>

<?php foreach ($actualites as $a): ?>
    <article class="carte-evenement" id="actu-<?= $a->getIdActualite() ?>">
        <h2><?= htmlspecialchars($a->getTitre()) ?></h2>
        <p><em>Publiée le <?= $a->getDateFormatee() ?></em></p>
        <p><?= nl2br(htmlspecialchars($a->getContenu())) ?></p>
    </article>
<?php endforeach; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
