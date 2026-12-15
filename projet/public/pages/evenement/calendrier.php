<?php
require __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/page_erreur.php';

Session::exigerConnexion('../../');

$repo = new EvenementRepository();
$evenement = $repo->trouverParId((int)($_GET['id'] ?? 0));

if ($evenement === null || !$evenement->estValide() || $evenement->getDateEvenement() === null || $evenement->estAnnule()) {
    pageErreur(404, 'Calendrier indisponible', "Cet événement est introuvable, n'a pas de date ou est annulé : impossible de l'ajouter à ton agenda.");
}

// Heure de fin choisie par l'organisateur, sinon 2 h par défaut
$debut = new DateTime($evenement->getDateEvenement(), new DateTimeZone('Europe/Paris'));
$fin   = $evenement->getDateFin() !== null
    ? new DateTime($evenement->getDateFin(), new DateTimeZone('Europe/Paris'))
    : (clone $debut)->modify('+2 hours');

// Un fichier .ics veut les heures en UTC
$debut->setTimezone(new DateTimeZone('UTC'));
$fin->setTimezone(new DateTimeZone('UTC'));

// Échappe les caractères spéciaux du format iCalendar
function icsTexte(string $t): string
{
    $t = str_replace(["\\", ";", ",", "\r\n", "\n", "\r"], ["\\\\", "\\;", "\\,", "\\n", "\\n", "\\n"], $t);
    return $t;
}

$lignes = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//GDH Hopital Sud Paris//Evenements//FR',
    'CALSCALE:GREGORIAN',
    'BEGIN:VEVENT',
    'UID:evenement-' . $evenement->getIdEvenement() . '@gdh-hopital-sud-paris',
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $debut->format('Ymd\THis\Z'),
    'DTEND:' . $fin->format('Ymd\THis\Z'),
    'SUMMARY:' . icsTexte($evenement->getTitre()),
    'LOCATION:' . icsTexte($evenement->getLieu()),
    'DESCRIPTION:' . icsTexte($evenement->getDescription()),
    'END:VEVENT',
    'END:VCALENDAR',
];

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="evenement-' . $evenement->getIdEvenement() . '.ics"');
echo implode("\r\n", $lignes) . "\r\n";