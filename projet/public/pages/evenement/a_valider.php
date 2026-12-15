<?php
require __DIR__ . '/../../includes/config.php';

// Réservé au gestionnaire : il valide ou refuse les événements proposés par des étudiants
Session::exigerRole(['gestionnaire'], '../../');

$repo = new EvenementRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_evenement'] ?? 0);
    $evenement = $repo->trouverParId($id);
    if ($evenement !== null && !$evenement->estValide()) {
        if (isset($_POST['valider'])) {
            $repo->definirValide($id, true);
            Session::flash('Événement validé : il est maintenant visible par tous.');
        } elseif (isset($_POST['refuser'])) {
            $repo->supprimer($id);
            Session::flash('Événement refusé et supprimé.');
        }
    }
    Session::rediriger('a_valider.php');
}

$evenements = $repo->listerAValider();
$message    = Session::consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Événements à valider</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<a href="liste.php">&larr; Tous les événements</a>

<h1>Événements à valider</h1>
<p>Événements proposés par des étudiants, sans médecin parmi leurs organisateurs.</p>

<?php if ($message): ?>
    <p class="message-succes"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if (empty($evenements)): ?>
    <section class="vide"><p>Aucun événement en attente de validation.</p></section>
<?php else: ?>
    <div class="liste-evenements">
        <?php foreach ($evenements as $evenement): ?>
            <div class="carte-evenement">
                <h2><?= htmlspecialchars($evenement->getTitre()) ?></h2>
                <p><em><?= htmlspecialchars($evenement->getTypeEvenement()) ?></em></p>
                <p><?= htmlspecialchars($evenement->getDateAffichage()) ?></p>
                <p><?= htmlspecialchars($evenement->getLieu()) ?></p>
                <p>Proposé par : <?= htmlspecialchars(implode(', ', $repo->nomsOrganisateurs($evenement->getIdEvenement()))) ?></p>
                <p><a href="detail.php?id=<?= $evenement->getIdEvenement() ?>">Voir le détail</a></p>
                <form method="post" style="display:inline">
                    <?= Session::champCsrf() ?>
                    <input type="hidden" name="id_evenement" value="<?= $evenement->getIdEvenement() ?>">
                    <button type="submit" name="valider">Valider</button>
                    <button type="submit" name="refuser" onclick="return confirm('Refuser et supprimer cet événement ?');">Refuser</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
