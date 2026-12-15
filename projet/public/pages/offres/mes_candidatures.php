<?php
// ============================================================
// pages/offres/mes_candidatures.php
// « Mes candidatures et inscriptions » : tout ce où l'utilisateur connecté est engagé, sur une seule page.
//   - ses candidatures aux offres (étudiants et médecins, qui peuvent postuler) avec leur statut
//   - ses événements : inscrit(e) ou organisateur (étudiants, médecins et partenaires)
// ============================================================
require __DIR__ . '/../../includes/config.php';

Session::exigerMembre('../../');

$id_utilisateur = Session::getIdUtilisateur();
$peutPostuler   = Session::aLeRole(['etudiant', 'medecin']);

$candidatures = $peutPostuler ? (new CandidatureRepository())->listerParCandidat($id_utilisateur) : [];
$evenements   = (new EvenementRepository())->listerPourUtilisateur($id_utilisateur);

// À venir d'abord, puis les événements terminés
$aVenir   = array_filter($evenements, fn($e) => !$e->estPasse());
$termines = array_filter($evenements, fn($e) => $e->estPasse());
$evenements = array_merge(array_values($aVenir), array_values($termines));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes candidatures et inscriptions</title>
    <link rel="stylesheet" href="../../assets/css/css.css">
</head>
<body>

<?php $racine = '../../'; require __DIR__ . '/../../includes/header.php'; ?>

<h1>Mes candidatures et inscriptions</h1>

<p>
    <a href="index.php">Voir les offres</a> |
    <a href="../evenement/liste.php">Voir les événements</a>
</p>

<?php if ($peutPostuler): ?>
    <h2>Mes candidatures (<?= count($candidatures) ?>)</h2>

    <?php if (empty($candidatures)): ?>
        <p>Tu n'as envoyé aucune candidature pour le moment.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>Offre</th>
                <th>Type</th>
                <th>Entreprise</th>
                <th>Envoyée le</th>
                <th>Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($candidatures as $c): ?>
                <tr>
                    <td>
                        <a href="detail.php?id=<?= $c->getIdOffre() ?>"><?= htmlspecialchars($c->getTitreOffre() ?? '') ?></a>
                        <?php if ($c->getEtatOffre() === NewOffre::CLOTURE): ?>
                            <span class="badge badge-passe">Offre clôturée</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($c->getTypeOffre() ?? '') ?></td>
                    <td><?= htmlspecialchars($c->getEntreprise() ?? '—') ?></td>
                    <td><?= htmlspecialchars($c->getDateCandidatureFormatee()) ?></td>
                    <td>
                        <span class="badge <?= $c->getClasseBadge() ?>"><?= htmlspecialchars(ucfirst($c->getLibelleStatut())) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>

<h2>Mes inscriptions aux événements (<?= count($evenements) ?>)</h2>

<?php if (empty($evenements)): ?>
    <p>Tu n'es inscrit(e) à aucun événement pour le moment.</p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Événement</th>
            <th>Type</th>
            <th>Date</th>
            <th>Lieu</th>
            <th>Statut</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($evenements as $e): ?>
            <tr>
                <td><a href="../evenement/detail.php?id=<?= $e->getIdEvenement() ?>"><?= htmlspecialchars($e->getTitre()) ?></a></td>
                <td><?= htmlspecialchars($e->getTypeEvenement()) ?></td>
                <td><?= htmlspecialchars($e->getDateAffichage()) ?></td>
                <td><?= htmlspecialchars($e->getLieu()) ?></td>
                <td>
                    <?php if ($e->estOrganisateur()): ?>
                        <span class="badge badge-orga">Organisateur</span>
                    <?php else: ?>
                        <span class="badge badge-dispo">Inscrit(e)</span>
                    <?php endif; ?>
                    <?php if (!$e->estValide()): ?>
                        <span class="badge badge-peu">En attente de validation</span>
                    <?php endif; ?>
                    <?php if ($e->estAnnule()): ?>
                        <span class="badge badge-annule">Annulé</span>
                    <?php elseif ($e->estPasse()): ?>
                        <span class="badge badge-passe">Terminé</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>