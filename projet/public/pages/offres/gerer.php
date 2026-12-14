<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['partenaire', 'gestionnaire'], '../../');

$id_utilisateur = Session::getIdUtilisateur();
$id_offre = (int)($_GET['id'] ?? 0);

$offreManager = new OffreRepository();
$candidatureManager = new CandidatureRepository();

$offre = $offreManager->trouverParId($id_offre);
if ($offre === null) {
    http_response_code(404);
    die("Offre introuvable.");
}

if ((int)$offre->getIdAuteur() !== (int)$id_utilisateur) {
    http_response_code(403);
    die("Tu n'es pas l'auteur de cette offre.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Session::verifierCsrf();

    $action      = $_POST['action'] ?? '';
    $id_candidat = (int)($_POST['id_candidat'] ?? 0);

    if ($action === 'supprimer') {
        $offreManager->supprimerParAuteur($id_offre, $id_utilisateur);
        Session::flash('Offre supprimée.');
        Session::rediriger('index.php');
    } elseif ($action === 'cloturer') {
        $offreManager->changerEtat($id_offre, NewOffre::CLOTURE, $id_utilisateur);
    } elseif ($action === 'rouvrir') {
        $offreManager->changerEtat($id_offre, NewOffre::OUVERT, $id_utilisateur);
    } elseif ($action === 'retenir') {
        $candidatureManager->retenir($offre, $id_candidat);
    } elseif ($action === 'refuser') {
        $candidatureManager->refuser($offre, $id_candidat);
    }

    Session::rediriger('gerer.php?id=' . $id_offre);
}

$candidats = $candidatureManager->listerParOffre($id_offre);
$message  = Session::consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer l'offre</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<h1><?= htmlspecialchars($offre->getTitre()) ?></h1>
<p>
    <?= htmlspecialchars($offre->getEntreprise()) ?> ·
    État : <strong><?= $offre->estOuverte() ? 'ouverte' : 'clôturée' ?></strong> ·
    <a href="detail.php?id=<?= $id_offre ?>">voir l'offre</a>
</p>

<form method="post">
    <?= Session::champCsrf() ?>
    <?php if ($offre->estOuverte()): ?>
        <button type="submit" name="action" value="cloturer">Clôturer l'offre</button>
    <?php else: ?>
        <button type="submit" name="action" value="rouvrir">Rouvrir l'offre</button>
    <?php endif; ?>
    <a class="bouton" href="modifier.php?id=<?= $id_offre ?>">Modifier l'offre</a>
    <button type="submit" name="action" value="supprimer"
            onclick="return confirm('Supprimer définitivement cette offre et toutes ses candidatures ?');">Supprimer l'offre</button>
</form>

<?php if ($message): ?>
    <p class="message-succes"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<h2>Candidatures (<?= count($candidats) ?>)</h2>

<?php if (empty($candidats)): ?>
    <p>Aucune candidature pour le moment.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Candidat</th>
            <th>Email</th>
            <th>Lettre de motivation</th>
            <th>CV</th>
            <th>Statut</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($candidats as $c): ?>
            <tr>
                <td><?= htmlspecialchars($c->getNomCandidat()) ?></td>
                <td><?= htmlspecialchars($c->getEmail()) ?></td>
                <td><?= nl2br(htmlspecialchars($c->getMotivation())) ?></td>
                <td>
                    <?php if ($c->getCv()): ?>
                        <a href="../cv.php?id=<?= (int)$c->getIdUtilisateur() ?>" target="_blank" rel="noopener">Voir le CV</a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($c->getLibelleStatut()) ?></td>
                <td>
                    <form method="post">
                        <?= Session::champCsrf() ?>
                        <input type="hidden" name="id_candidat" value="<?= (int)$c->getIdUtilisateur() ?>">
                        <button type="submit" name="action" value="retenir">Retenir</button>
                        <button type="submit" name="action" value="refuser"
                                onclick="return confirm('Refuser cette candidature ? Un email de refus sera envoyé au candidat.');">Refuser</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>