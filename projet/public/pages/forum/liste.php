<?php
require_once __DIR__ . '/../../includes/config.php';

// Lecture ouverte à tout utilisateur connecté, gestionnaire compris (il ne peut pas agir)
Session::exigerConnexion('../../');

$sections = (new SectionForumRepository())->listerAvecNbPosts();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forum</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<h1>Forum</h1>
<p>Choisissez une section pour consulter ou créer une discussion.</p>

<?php foreach ($sections as $s): ?>
    <?php if (!$s->peutLire(Session::getRole())) continue; ?>
    <div class="carte-forum">
        <h3><?= htmlspecialchars($s->getNom()) ?></h3>
        <p><?= $s->getNbPosts() ?> discussion(s)</p>
        <p><?= htmlspecialchars($s->getDescriptionAcces()) ?></p>
        <a href="categorie.php?id=<?= $s->getIdSection() ?>">Accéder</a>
    </div>
<?php endforeach; ?>

<?php if (Session::aLeRole(['etudiant', 'medecin', 'partenaire'])): ?>
    <p><a href="mes_posts.php">Mes discussions et réponses</a></p>
<?php endif; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
