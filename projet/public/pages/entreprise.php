<?php
// Profil d'une entreprise : présentation, offres ouvertes, modification par ses partenaires
require __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/page_erreur.php';

Session::exigerConnexion('../');

$repository = new EntrepriseRepository();
$id = (int)($_GET['id'] ?? 0);
$entreprise = $repository->trouverParId($id);

if ($entreprise === null) {
    pageErreur(404, 'Entreprise introuvable', "Cette entreprise n'existe pas.", 'entreprises.php', 'Retour aux entreprises');
}

// Seuls les partenaires rattachés à cette entreprise peuvent la modifier
$utilisateur = (new UtilisateurRepository())->trouverParId(Session::getIdUtilisateur());
$peutModifier = $utilisateur instanceof NewPartenaire && $utilisateur->getIdEntreprise() === $id;

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$peutModifier) {
        pageErreur(403, 'Accès refusé', 'Tu ne peux pas modifier cette entreprise.', 'entreprises.php', 'Retour aux entreprises');
    }

    $adresse = trim($_POST['adresse'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($adresse === '' || mb_strlen($adresse) > 255) {
        $erreur = "L'adresse est obligatoire (255 caractères maximum).";
    } elseif (mb_strlen($description) > 5000) {
        $erreur = 'La présentation ne doit pas dépasser 5000 caractères.';
    } else {
        $repository->modifierPresentation($id, $adresse, $description);
        Session::flash('Profil de l\'entreprise mis à jour.');
        Session::rediriger('entreprise.php?id=' . $id);
    }
}

$offres = array_filter((new OffreRepository())->listerParEntreprise($id), fn($o) => $o->estOuverte());
$message = Session::consommerFlash();

// Le lien n'est cliquable que si l'adresse commence par http(s)
$site = $entreprise->getSiteWeb();
$siteCliquable = (bool)preg_match('#^https?://#i', $site);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($entreprise->getNom()) ?></title>
    <link rel="stylesheet" href="../assets/css/css.css">
</head>
<body>

<?php $racine = '../'; require __DIR__ . '/../includes/header.php'; ?>

<p><a href="entreprises.php">&larr; Toutes les entreprises</a></p>

<h1><?= htmlspecialchars($entreprise->getNom()) ?></h1>

<?php if ($message): ?>
    <p class="alerte alerte-succes"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>
<?php if ($erreur): ?>
    <p class="alerte alerte-erreur"><?= htmlspecialchars($erreur) ?></p>
<?php endif; ?>

<p><?= htmlspecialchars($entreprise->getAdresse()) ?></p>
<p>
    <?php if ($siteCliquable): ?>
        <a href="<?= htmlspecialchars($site) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($site) ?></a>
    <?php else: ?>
        <?= htmlspecialchars($site) ?>
    <?php endif; ?>
</p>

<h2>Nos activités</h2>
<p><?= $entreprise->getDescription() !== ''
        ? nl2br(htmlspecialchars($entreprise->getDescription()))
        : 'Aucune présentation pour le moment.' ?></p>

<h2>Offres ouvertes</h2>
<?php if (empty($offres)): ?>
    <p>Aucune offre ouverte.</p>
<?php else: ?>
    <ul>
        <?php foreach ($offres as $o): ?>
            <li><a href="offres/detail.php?id=<?= $o->getIdOffre() ?>"><?= htmlspecialchars($o->getTitre()) ?></a></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($peutModifier): ?>
    <h2>Modifier notre profil</h2>
    <form method="post">
        <?= Session::champCsrf() ?>
        <label for="adresse">Adresse</label>
        <input type="text" id="adresse" name="adresse" maxlength="255" required
               value="<?= htmlspecialchars($_POST['adresse'] ?? $entreprise->getAdresse()) ?>">
        <label for="description">Présentation des activités</label>
        <textarea id="description" name="description" maxlength="5000"><?= htmlspecialchars($_POST['description'] ?? $entreprise->getDescription()) ?></textarea>
        <button type="submit">Enregistrer</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
