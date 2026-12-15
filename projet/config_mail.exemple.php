<?php
// ============================================================
// projet/config_mail.exemple.php  —  MODÈLE, sans mot de passe
//
// Pour que le site envoie de vrais emails :
//   1. Copier ce fichier et le renommer en  config_mail.php  (même dossier : projet/)
//   2. Remplir les valeurs ci-dessous
//   3. Mettre SMTP_ACTIF à true
//
// config_mail.php contient un mot de passe : il est dans .gitignore,
// il ne doit JAMAIS être envoyé sur GitHub. Chacun crée le sien.
//
// Exemple avec Gmail :
//   - créer une adresse Gmail pour le projet (ex : hsp.gdh.projet@gmail.com)
//   - activer la validation en 2 étapes sur ce compte Google
//   - créer un « mot de passe d'application » (Compte Google > Sécurité)
//   - mettre ce mot de passe de 16 lettres dans SMTP_MOT_DE_PASSE (sans espaces)
// ============================================================

const SMTP_ACTIF          = false;                       // true pour envoyer de vrais emails
const SMTP_HOTE           = 'smtp.gmail.com';
const SMTP_PORT           = 587;                         // 587 = STARTTLS (chiffré)
const SMTP_UTILISATEUR    = 'adresse.du.projet@gmail.com';
const SMTP_MOT_DE_PASSE   = 'mot de passe d\'application';
const SMTP_NOM_EXPEDITEUR = 'Plateforme GDH - Hôpital Sud Paris';
