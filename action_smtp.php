<?php
session_start();
require 'db.php';
require 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'save':
            // Enregistrer ou mettre à jour la configuration SMTP
            $stmt = $pdo->prepare("
                UPDATE config_smtp SET 
                    smtp_host = ?,
                    smtp_port = ?,
                    smtp_username = ?,
                    smtp_password = ?,
                    smtp_from_email = ?,
                    smtp_from_name = ?,
                    smtp_encryption = ?,
                    is_active = ?
                WHERE id = (SELECT id FROM (SELECT id FROM config_smtp ORDER BY id DESC LIMIT 1) as temp)
            ");
            
            $is_active = isset($_POST['is_active']) && $_POST['is_active'] == '1' ? 1 : 0;
            
            $stmt->execute([
                $_POST['smtp_host'],
                $_POST['smtp_port'],
                $_POST['smtp_username'],
                $_POST['smtp_password'],
                $_POST['smtp_from_email'],
                $_POST['smtp_from_name'],
                $_POST['smtp_encryption'],
                $is_active
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Configuration enregistrée']);
            break;
            
        case 'test':
            // Tester la connexion SMTP
            $mail = new PHPMailer(true);
            
            try {
                // Configuration du serveur
                $mail->isSMTP();
                $mail->Host       = $_POST['smtp_host'];
                $mail->SMTPAuth   = true;
                $mail->Username   = $_POST['smtp_username'];
                $mail->Password   = $_POST['smtp_password'];
                $mail->Port       = $_POST['smtp_port'];
                $mail->CharSet    = 'UTF-8';
                
                // Chiffrement
                if ($_POST['smtp_encryption'] == 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                } elseif ($_POST['smtp_encryption'] == 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                }
                
                // Options supplémentaires
                $mail->SMTPDebug = 0; // Pas de debug en production
                $mail->Timeout = 10;
                
                // Expéditeur et destinataire
                $mail->setFrom($_POST['smtp_from_email'], $_POST['smtp_from_name']);
                $mail->addAddress($_POST['smtp_username']); // Envoyer à soi-même pour tester
                
                // Contenu
                $mail->isHTML(true);
                $mail->Subject = 'Test de configuration SMTP - Garage Expert';
                $mail->Body    = '
                    <html>
                    <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
                        <div style="max-width: 600px; margin: 0 auto; padding: 20px; background: #f9fafb; border-radius: 8px;">
                            <h2 style="color: #D32F2F; border-bottom: 3px solid #D32F2F; padding-bottom: 10px;">
                                ✓ Test de Configuration SMTP
                            </h2>
                            <p>Félicitations ! Votre configuration SMTP fonctionne correctement.</p>
                            <div style="background: white; padding: 15px; border-radius: 6px; margin: 20px 0;">
                                <p><strong>Serveur:</strong> ' . htmlspecialchars($_POST['smtp_host']) . '</p>
                                <p><strong>Port:</strong> ' . htmlspecialchars($_POST['smtp_port']) . '</p>
                                <p><strong>Chiffrement:</strong> ' . strtoupper(htmlspecialchars($_POST['smtp_encryption'])) . '</p>
                                <p><strong>Date du test:</strong> ' . date('d/m/Y H:i:s') . '</p>
                            </div>
                            <p style="color: #6B7280; font-size: 14px;">
                                Ce message a été envoyé automatiquement depuis votre système Garage Expert.<br>
                                Vous pouvez maintenant utiliser cette configuration pour vos automatisations.
                            </p>
                        </div>
                    </body>
                    </html>
                ';
                $mail->AltBody = 'Test de configuration SMTP - Garage Expert. Votre configuration fonctionne correctement !';
                
                $mail->send();
                
                // Enregistrer le résultat du test
                $stmt = $pdo->prepare("
                    UPDATE config_smtp SET 
                        last_test_date = NOW(),
                        last_test_status = 'success'
                    WHERE id = (SELECT id FROM (SELECT id FROM config_smtp ORDER BY id DESC LIMIT 1) as temp)
                ");
                $stmt->execute();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Email de test envoyé avec succès !',
                    'details' => 'Vérifiez votre boîte de réception : ' . $_POST['smtp_username']
                ]);
                
            } catch (Exception $e) {
                // Enregistrer l'échec
                $stmt = $pdo->prepare("
                    UPDATE config_smtp SET 
                        last_test_date = NOW(),
                        last_test_status = 'error'
                    WHERE id = (SELECT id FROM (SELECT id FROM config_smtp ORDER BY id DESC LIMIT 1) as temp)
                ");
                $stmt->execute();
                
                echo json_encode([
                    'success' => false,
                    'message' => 'Impossible d\'envoyer l\'email de test',
                    'details' => $mail->ErrorInfo
                ]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action invalide']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur',
        'details' => $e->getMessage()
    ]);
}
?>
