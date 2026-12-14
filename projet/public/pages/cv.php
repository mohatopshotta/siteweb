<?php
// Affiche le CV d'un étudiant, seulement aux personnes autorisées
require __DIR__ . '/../includes/config.php';

Session::exigerConnexion('../');

$id  = (int)($_GET['id'] ?? 0);
$moi = Session::getIdUtilisateur();

// Autorisés : l'étudiant lui-même, les médecins, le gestionnaire,
// et l'auteur d'une offre à laquelle l'étudiant a postulé
$autorise = $id === $moi
    || Session::aLeRole(['medecin', 'gestionnaire'])
    || (new CandidatureRepository())->aPostuleChez($id, $moi);

if (!$autorise) {
    http_response_code(403);
    exit('Accès refusé.');
}

$etudiant = (new UtilisateurRepository())->trouverParId($id);
$cv = $etudiant instanceof NewEtudiant ? $etudiant->getCv() : null;
$fichier = __DIR__ . '/../uploads/cv/' . basename((string)$cv);

if (!$cv || !is_file($fichier)) {
    http_response_code(404);
    exit('CV introuvable.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="cv.pdf"');
header('Content-Length: ' . filesize($fichier));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($fichier);
