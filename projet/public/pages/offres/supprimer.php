<?php
require __DIR__ . '/../../includes/config.php';

Session::exigerRole(['partenaire', 'gestionnaire'], '../../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Session::rediriger('index.php');
}

Session::verifierCsrf();

$id_utilisateur = Session::getIdUtilisateur();
$estGestionnaire = Session::aLeRole(['gestionnaire']);
$id_offre = (int)($_POST['id_offre'] ?? 0);

$offreRepository = new OffreRepository();
$offre = $offreRepository->trouverParId($id_offre);

if ($offre === null) {
    http_response_code(404);
    die("Offre introuvable.");
}

if (!$estGestionnaire && (int)$offre->getIdAuteur() !== (int)$id_utilisateur) {
    http_response_code(403);
    die("Tu n'es pas l'auteur de cette offre.");
}

$offreRepository->supprimer($id_offre, $estGestionnaire ? null : $id_utilisateur);

Session::rediriger($estGestionnaire ? 'index.php' : 'mes_offres.php?supprimee=1');