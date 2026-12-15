<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['partenaire'], '../../');

$id_utilisateur = Session::getIdUtilisateur();
$partenaire = (new UtilisateurRepository())->trouverParId($id_utilisateur);

if (!$partenaire instanceof NewPartenaire || !$partenaire->getIdEntreprise()) {
    die("Ton compte partenaire n'est lié à aucune entreprise.");
}

$offres = (new OffreRepository())->listerParEntreprise($partenaire->getIdEntreprise());
?>
    <!DOCTYPE html>
    <html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes offres</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<a href="index.php">&larr; Toutes les offres</a>

<h1>Mes offres</h1>
<p>Offres de ton entreprise. Tu peux gérer, modifier ou supprimer uniquement celles que tu as publiées.</p>

<?php if (isset($_GET['supprimee'])): ?>
    <p style="color:green;">L'offre a bien été supprimée.</p>
<?php endif; ?>

<?php if (isset($_GET['modifiee'])): ?>
    <p style="color:green;">L'offre a bien été modifiée.</p>
<?php endif; ?>

<a href="creer.php">+ Créer une offre</a>

<?php if (empty($offres)): ?>
    <p>Aucune offre publiée par ton entreprise.</p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Titre</th>
            <th>Type</th>
            <th>État</th>
            <th>Publiée par</th>
            <th>Le</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($offres as $o): ?>
            <tr>
                <td><a href="detail.php?id=<?= $o->getIdOffre() ?>"><?= htmlspecialchars($o->getTitre()) ?></a></td>
                <td><?= htmlspecialchars(strtoupper($o->getTypeOffre())) ?></td>
                <td><?= $o->estOuverte() ? 'ouverte' : 'clôturée' ?></td>
                <td><?= htmlspecialchars($o->getNomAuteur()) ?></td>
                <td><?= date('d/m/Y', strtotime($o->getDatePublication())) ?></td>
                <td>
                    <?php if ((int)$o->getIdAuteur() === (int)$id_utilisateur): ?>
                        <a href="gerer.php?id=<?= $o->getIdOffre() ?>">Gérer</a>
                        <a href="modifier.php?id=<?= $o->getIdOffre() ?>">Modifier</a>
                        <form method="post" action="supprimer.php" class="form-inline">
                            <?= Session::champCsrf() ?>
                            <input type="hidden" name="id_offre" value="<?= (int)$o->getIdOffre() ?>">
                            <button type="submit"
                                    onclick="return confirm('Supprimer cette offre ? Les candidatures reçues seront aussi supprimées.');">Supprimer</button>
                        </form>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
    </html><?php
