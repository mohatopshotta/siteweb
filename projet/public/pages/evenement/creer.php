<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['etudiant', 'medecin', 'partenaire'], '../../');

// Un étudiant propose un événement : il reste caché tant qu'un médecin ne l'organise pas ou que le gestionnaire ne l'a pas validé
$estEtudiant = Session::getRole() === 'etudiant';

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Session::verifierCsrf();
    $erreurs = NewEvenement::validerFormulaire($_POST, true);

    if (empty($erreurs)) {
        try {
            $repo = new EvenementRepository();
            $evenement = NewEvenement::depuisFormulaire($_POST);
            $id_evenement = $repo->creer($evenement, Session::getIdUtilisateur(), !$estEtudiant);

            // Autres organisateurs : un email par ligne (ou séparés par des virgules)
            $problemes = [];
            $emails = array_unique(array_filter(preg_split('/[\s,;]+/', trim($_POST['autres_organisateurs'] ?? ''))));
            foreach ($emails as $email) {
                $erreurOrga = $repo->ajouterOrganisateur($email, $id_evenement);
                if ($erreurOrga !== '' && $erreurOrga !== 'Cette personne organise déjà cet événement.') {
                    $problemes[] = $email . ' : ' . $erreurOrga;
                }
            }

            $cree = $repo->trouverParId($id_evenement);
            if ($cree !== null && !$cree->estValide()) {
                $message = 'Événement proposé. Il sera visible par tous après validation par le gestionnaire, ou dès qu\'un médecin l\'organise avec toi.';
            } elseif ($estEtudiant) {
                $message = 'Événement créé et validé : un médecin l\'organise avec toi.';
            } else {
                $message = 'Événement créé. Tu en es l\'organisateur.';
            }
            if ($problemes) {
                $message .= ' Organisateur(s) non ajouté(s) : ' . implode(' ; ', $problemes) . '.';
            }
            Session::flash($message);
            Session::rediriger('detail.php?id=' . $id_evenement);
        } catch (PDOException $e) {
            error_log('Création événement : ' . $e->getMessage());
            $erreurs[] = "L'événement n'a pas pu être enregistré. Réessaie plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un événement</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<h1><?= $estEtudiant ? 'Proposer un événement' : 'Créer un événement' ?></h1>

<?php if (!empty($erreurs)): ?>
    <ul class="erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li><?= htmlspecialchars($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="creer.php">
    <?= Session::champCsrf() ?>

    <label for="type_evenement">Type d'événement</label>
    <input type="text" id="type_evenement" name="type_evenement"
           value="<?= htmlspecialchars($_POST['type_evenement'] ?? '') ?>" required>

    <label for="titre">Titre</label>
    <input type="text" id="titre" name="titre"
           value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>" required>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>

    <label for="lieu">Lieu</label>
    <input type="text" id="lieu" name="lieu"
           value="<?= htmlspecialchars($_POST['lieu'] ?? '') ?>" required>

    <label for="date_evenement">Date et heure</label>
    <input type="datetime-local" id="date_evenement" name="date_evenement"
           value="<?= htmlspecialchars($_POST['date_evenement'] ?? '') ?>" required>

    <label for="date_fin">Heure de fin (facultatif)</label>
    <input type="datetime-local" id="date_fin" name="date_fin"
           value="<?= htmlspecialchars($_POST['date_fin'] ?? '') ?>">

    <label for="elements_requis">Éléments requis (facultatif)</label>
    <textarea id="elements_requis" name="elements_requis" rows="3"><?= htmlspecialchars($_POST['elements_requis'] ?? '') ?></textarea>

    <label for="nombre_places">Nombre de places</label>
    <input type="number" id="nombre_places" name="nombre_places" min="1"
           value="<?= htmlspecialchars($_POST['nombre_places'] ?? '') ?>" required>

    <label for="autres_organisateurs">Autres organisateurs (facultatif)</label>
    <textarea id="autres_organisateurs" name="autres_organisateurs" rows="3"
              placeholder="Un email par ligne : médecins ou partenaires validés"><?= htmlspecialchars($_POST['autres_organisateurs'] ?? '') ?></textarea>
    <?php if ($estEtudiant): ?>
        <p class="fiche-detail">Un événement proposé par un étudiant est validé automatiquement dès qu'un <strong>médecin</strong> en est organisateur. Sinon, il attend la validation du gestionnaire.</p>
    <?php endif; ?>

    <button type="submit"><?= $estEtudiant ? 'Proposer l\'événement' : 'Créer l\'événement' ?></button>

</form>
<?php require __DIR__ . '/' . $racine . 'includes/footer.php'; ?>
</body>
</html>