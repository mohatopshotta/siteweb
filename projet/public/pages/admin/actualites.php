<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['gestionnaire'], '../../');

$repository = new ActualiteRepository();
$erreur = '';

// ?modifier=ID : le formulaire sert à modifier cette actualité
$enCours = $repository->trouverParId((int)($_GET['modifier'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'supprimer') {
        $repository->supprimer((int)($_POST['id'] ?? 0));
        Session::flash('Actualité supprimée.');
        Session::rediriger('actualites.php');
    }

    $erreur = NewActualite::validerFormulaire($_POST);
    if ($erreur === '') {
        $titre = trim($_POST['titre']);
        $contenu = trim($_POST['contenu']);

        if ($enCours !== null) {
            $repository->modifier($enCours->getIdActualite(), $titre, $contenu);
            Session::flash('Actualité modifiée.');
        } else {
            $repository->creer(Session::getIdUtilisateur(), $titre, $contenu);
            Session::flash('Actualité publiée.');
        }
        Session::rediriger('actualites.php');
    }
}

// En cas d'erreur on réaffiche la saisie, sinon l'actualité à modifier
$titre = $_POST['titre'] ?? $enCours?->getTitre() ?? '';
$contenu = $_POST['contenu'] ?? $enCours?->getContenu() ?? '';

$message = Session::consommerFlash();
$actualites = $repository->lister();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualités - HSP GDH</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<div class="admin-container">
    <h1>Gérer les actualités</h1>
    <p><a href="admin.php">&larr; Tableau de bord</a></p>

    <?php if ($message): ?>
        <div class="alerte alerte-succes"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alerte alerte-erreur"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <section class="admin-section">
        <h2><?= $enCours ? 'Modifier l\'actualité' : 'Nouvelle actualité' ?></h2>
        <form method="post">
            <?= Session::champCsrf() ?>
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" maxlength="150" required value="<?= htmlspecialchars($titre) ?>">
            <label for="contenu">Contenu</label>
            <textarea id="contenu" name="contenu" required><?= htmlspecialchars($contenu) ?></textarea>
            <button type="submit"><?= $enCours ? 'Enregistrer' : 'Publier' ?></button>
        </form>
        <?php if ($enCours): ?>
            <p><a href="actualites.php">Annuler la modification</a></p>
        <?php endif; ?>
    </section>

    <section class="admin-section">
        <h2>Actualités publiées (<?= count($actualites) ?>)</h2>
        <?php if (empty($actualites)): ?>
            <p class="alerte alerte-info">Aucune actualité.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>Date</th><th>Titre</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($actualites as $a): ?>
                    <tr>
                        <td><?= $a->getDateFormatee() ?></td>
                        <td><?= htmlspecialchars($a->getTitre()) ?></td>
                        <td class="admin-actions">
                            <a href="actualites.php?modifier=<?= $a->getIdActualite() ?>">Modifier</a>
                            <form method="post" action="actualites.php" class="form-inline" onsubmit="return confirm('Supprimer cette actualité ?');">
                                <?= Session::champCsrf() ?>
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= $a->getIdActualite() ?>">
                                <button type="submit" class="btn btn-refuser">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
