<?php
/**
 * mailer_engine.php - Moteur SMTP Office 365
 * VERSION 3.0 - Compatible avec templates hardcodés
 * 
 * Header: http://garages.expert/haut.jpg
 * Footer: http://garages.expert/BAS.jpg
 */

require 'vendor/autoload.php';
require_once 'templates.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// --- CONFIGURATION OFFICE 365 ---
define('SMTP_HOST', 'smtp.office365.com');
define('SMTP_USER', 'info@garageexpert.ca');
define('SMTP_PASS', 'HorlogeExpert2024$');
define('SMTP_PORT', 587);

/**
 * Fonction interne pour configurer et envoyer via PHPMailer
 */
function sendMailSMTP($to, $subject, $htmlContent) {
    $mail = new PHPMailer(true);

    try {
        // Configuration Serveur
        // $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Décommenter pour debug
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        // Destinataires
        $mail->setFrom(SMTP_USER, 'Garage Expert');
        $mail->addAddress($to);
        $mail->addReplyTo(SMTP_USER, 'Garage Expert');

        // Contenu
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlContent;
        $mail->AltBody = strip_tags($htmlContent);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur Mailer: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Envoi basé sur les templates (Utilisé par Admin et Chantier)
 */
function sendAutomatedEmail($email_to, $type, $data) {
    if (empty($email_to)) return false;

    $template = getEmailTemplate($type, $data);
    
    if (empty($template['subject'])) return false;

    return sendMailSMTP($email_to, $template['subject'], $template['message']);
}

/**
 * Envoi personnalisé avec wrapper HTML (images header/footer)
 */
function sendCustomEmail($email_to, $subject, $message_body) {
    if (empty($email_to)) return false;
    
    // Utilise le wrapper avec les images
    $full_message = getEmailWrapper("
        $message_body
        <br><p>Cordialement,<br><strong>L'équipe Garage Expert</strong></p>
    ");

    return sendMailSMTP($email_to, $subject, $full_message);
}

/**
 * Envoi simple sans wrapper (pour cas spéciaux)
 */
function sendSimpleEmail($email_to, $subject, $htmlContent) {
    if (empty($email_to)) return false;
    return sendMailSMTP($email_to, $subject, $htmlContent);
}
?>
