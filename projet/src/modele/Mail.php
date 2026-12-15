<?php
// ============================================================
// src/modele/Mail.php
// Envoi de tous les emails du site (mot de passe oublié, candidatures,
// événements, contact...).
//
// 1. Si le fichier projet/config_mail.php existe et que SMTP_ACTIF vaut true :
//    l'email part pour de vrai, par SMTP, avec la bibliothèque PHPMailer
//    (src/lib/PHPMailer). Ce fichier contient le mot de passe de la boîte mail :
//    il n'est PAS sur GitHub (voir config_mail.exemple.php pour le créer).
// 2. En local (MODE_DEV = true), chaque email est AUSSI écrit dans
//    projet/mails_dev.txt (hors du dossier public, et ignoré par Git),
//    pour pouvoir tester même sans boîte mail configurée.
// 3. Sinon (production sans SMTP) : fonction mail() de PHP.
// ============================================================

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as ExceptionMail;

class Mail
{
    private const FICHIER_DEV = __DIR__ . '/../../mails_dev.txt';
    private const FICHIER_CONFIG = __DIR__ . '/../../config_mail.php';

    public static function envoyer(string $destinataire, string $sujet, string $message): bool
    {
        if (MODE_DEV) {
            self::ecrireDansFichier($destinataire, $sujet, $message);
        }

        if (self::smtpConfigure()) {
            return self::envoyerParSmtp($destinataire, $sujet, $message);
        }

        if (MODE_DEV) {
            return true; // pas de SMTP en local : l'email est dans mails_dev.txt
        }

        $entetes = "Content-Type: text/plain; charset=UTF-8";
        return (bool)@mail($destinataire, $sujet, $message, $entetes);
    }

    /**
     * Vrai si projet/config_mail.php existe et active le SMTP.
     */
    private static function smtpConfigure(): bool
    {
        if (!is_file(self::FICHIER_CONFIG)) {
            return false;
        }
        require_once self::FICHIER_CONFIG;
        return defined('SMTP_ACTIF') && SMTP_ACTIF === true;
    }

    /**
     * Envoi réel par SMTP (ex : Gmail avec un mot de passe d'application).
     */
    private static function envoyerParSmtp(string $destinataire, string $sujet, string $message): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOTE;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_UTILISATEUR;
            $mail->Password   = SMTP_MOT_DE_PASSE;
            // Connexion chiffrée avec le serveur mail (STARTTLS sur le port 587)
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet    = PHPMailer::CHARSET_UTF8;

            $mail->setFrom(SMTP_UTILISATEUR, SMTP_NOM_EXPEDITEUR);
            $mail->addAddress($destinataire);
            $mail->Subject = $sujet;
            $mail->Body    = $message;   // texte simple, comme avant

            return $mail->send();
        } catch (ExceptionMail $e) {
            // On n'affiche jamais l'erreur à l'utilisateur (elle peut contenir des infos du serveur)
            error_log('Mail SMTP non envoyé à ' . $destinataire . ' : ' . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * Mode développement : ajoute l'email à la fin de mails_dev.txt.
     */
    private static function ecrireDansFichier(string $destinataire, string $sujet, string $message): bool
    {
        $texte = str_repeat('=', 60) . PHP_EOL
            . 'Date : ' . date('d/m/Y H:i:s') . PHP_EOL
            . 'À    : ' . $destinataire . PHP_EOL
            . 'Sujet: ' . $sujet . PHP_EOL
            . str_repeat('-', 60) . PHP_EOL
            . $message . PHP_EOL . PHP_EOL;

        return file_put_contents(self::FICHIER_DEV, $texte, FILE_APPEND) !== false;
    }
}
