<?php
// Gestion des comptes validés : recherche et suppression (gestionnaire)
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['gestionnaire'], '../../');

$repository = new UtilisateurRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supprime = $repository->supprimer((int)($_POST['id'] ?? 0));
    Session::flash($supprime ? 'Compte supprimé.' : 'Ce compte ne peut pas être supprimé.');
    Session::rediriger('utilisateurs.php');
}

$mot = trim((string)($_GET['q'] ?? ''));
$comptes = $repository->rechercherValides($mot);
$message = Session::consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Utilisateurs - HSP GDH</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<div class="admin-container">
    <h1>Gérer les utilisateurs</h1>
    <p><a href="admin.php">&larr; Tableau de bord</a></p>

    <?php if ($message): ?>
        <div class="alerte alerte-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="get">
        <label for="q">Rechercher (nom, prénom ou email)</label>
        <input type="search" id="q" name="q" value="<?= htmlspecialchars($mot) ?>">
        <button type="submit">Rechercher</button>
    </form>

    <h2>Comptes validés (<?= count($comptes) ?>)</h2>

    <?php if (empty($comptes)): ?>
        <p class="alerte alerte-info">Aucun compte trouvé.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead><tr><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($comptes as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c->getNom()) ?></td>
                    <td><?= htmlspecialchars($c->getPrenom()) ?></td>
                    <td><?= htmlspecialchars($c->getEmail()) ?></td>
                    <td><?= htmlspecialchars($c->getLibelleRole()) ?></td>
                    <td class="admin-actions">
                        <?php if ($c instanceof NewGestionnaire): ?>
                            —
                        <?php else: ?>
                            <form method="post" class="form-inline"
                                  onsubmit="return confirm('Supprimer définitivement ce compte et toutes ses données ?');">
                                <?= Session::champCsrf() ?>
                                <input type="hidden" name="id" value="<?= $c->getIdUtilisateur() ?>">
                                <button type="submit" class="btn btn-refuser">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>
