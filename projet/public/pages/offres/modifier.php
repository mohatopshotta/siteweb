<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['partenaire', 'gestionnaire'], '../../');

$id_utilisateur = Session::getIdUtilisateur();
$id_offre = (int)($_GET['id'] ?? 0);

$offreManager = new OffreRepository();
$offre = $offreManager->trouverParId($id_offre);

if ($offre === null) {
    http_response_code(404);
    die("Offre introuvable.");
}
if ((int)$offre->getIdAuteur() !== (int)$id_utilisateur) {
    http_response_code(403);
    die("Tu n'es pas l'auteur de cette offre.");
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Session::verifierCsrf();
    $erreur = NewOffre::validerFormulaire($_POST);

    if ($erreur === '') {
        $modifiee = NewOffre::depuisFormulaire($_POST, $id_utilisateur, $offre->getIdEntreprise());
        $modifiee->setIdOffre($id_offre);
        $offreManager->modifier($modifiee, $id_utilisateur);

        Session::flash('Offre modifiée.');
        Session::rediriger('gerer.php?id=' . $id_offre);
    }
}

// Valeurs affichées : ce que la personne vient d'envoyer si le formulaire est refusé, sinon l'offre actuelle
$valeurs = [
    'titre'       => $_POST['titre']       ?? $offre->getTitre(),
    'type_offre'  => $_POST['type_offre']  ?? $offre->getTypeOffre(),
    'description' => $_POST['description'] ?? $offre->getDescription(),
    'missions'    => $_POST['missions']    ?? $offre->getMissions(),
    'salaire'     => $_POST['salaire']     ?? ($offre->getSalaire() !== null ? (string)$offre->getSalaire() : ''),
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier l'offre</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<a href="gerer.php?id=<?= $id_offre ?>">&larr; Retour à l'offre</a>

<h1>Modifier l'offre</h1>

<?php if ($erreur): ?>
    <p style="color:red;"><?= htmlspecialchars($erreur) ?></p>
<?php endif; ?>

<form method="post">
    <?= Session::champCsrf() ?>

    <label for="titre">Titre</label>
    <input type="text" id="titre" name="titre" maxlength="150" value="<?= htmlspecialchars($valeurs['titre']) ?>" required>

    <label for="type_offre">Type</label>
    <select id="type_offre" name="type_offre">
        <?php foreach (NewOffre::TYPES as $t): ?>
            <option value="<?= $t ?>" <?= $valeurs['type_offre'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5" required><?= htmlspecialchars($valeurs['description']) ?></textarea>

    <label for="missions">Missions</label>
    <textarea id="missions" name="missions" rows="5" required><?= htmlspecialchars($valeurs['missions']) ?></textarea>

    <label for="salaire">Salaire en € (facultatif)</label>
    <input type="text" id="salaire" name="salaire" value="<?= htmlspecialchars($valeurs['salaire']) ?>">

    <button type="submit">Enregistrer les modifications</button>
</form>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
