<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['partenaire', 'gestionnaire'], '../../');

$id_utilisateur = Session::getIdUtilisateur();
$estGestionnaire = Session::aLeRole(['gestionnaire']);
$id_offre = (int)($_GET['id'] ?? 0);

$offreRepository = new OffreRepository();
$offre = $offreRepository->trouverParId($id_offre);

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
        $salaire = trim($_POST['salaire'] ?? '');

        $offreRepository->modifier($id_offre, $id_utilisateur, [
            'titre'       => trim($_POST['titre']),
            'description' => trim($_POST['description']),
            'missions'    => trim($_POST['missions']),
            'salaire'     => $salaire !== '' ? (float)$salaire : null,
            'type_offre'  => $_POST['type_offre'],
        ]);

        Session::rediriger($estGestionnaire
            ? 'gerer.php?id=' . $id_offre
            : 'mes_offres.php?modifiee=1');
    }
}

// Le formulaire affiche les valeurs envoyées en cas d'erreur, sinon celles de l'offre
$valeurs = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [
    'titre'       => $offre->getTitre(),
    'type_offre'  => $offre->getTypeOffre(),
    'description' => $offre->getDescription(),
    'missions'    => $offre->getMissions(),
    'salaire'     => $offre->getSalaire() ?? '',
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

<h1>Modifier l'offre</h1>

<?php if ($erreur): ?>
    <p style="color:red;"><?= htmlspecialchars($erreur) ?></p>
<?php endif; ?>

<form method="post">
    <?= Session::champCsrf() ?>

    <label for="titre">Titre</label>
    <input type="text" id="titre" name="titre" maxlength="150" value="<?= htmlspecialchars((string)$valeurs['titre']) ?>" required>

    <label for="type_offre">Type</label>
    <select id="type_offre" name="type_offre">
        <?php foreach (NewOffre::TYPES as $t): ?>
            <option value="<?= $t ?>" <?= ($valeurs['type_offre'] ?? '') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5" required><?= htmlspecialchars((string)$valeurs['description']) ?></textarea>

    <label for="missions">Missions</label>
    <textarea id="missions" name="missions" rows="5" required><?= htmlspecialchars((string)$valeurs['missions']) ?></textarea>

    <label for="salaire">Salaire en € (facultatif)</label>
    <input type="text" id="salaire" name="salaire" value="<?= htmlspecialchars((string)$valeurs['salaire']) ?>">

    <button type="submit">Enregistrer les modifications</button>
</form>

<p><a href="gerer.php?id=<?= $id_offre ?>">&larr; Retour à la gestion de l'offre</a></p>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>