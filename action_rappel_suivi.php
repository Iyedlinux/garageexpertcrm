<?php
/**
 * ACTION RAPPEL SUIVI - VERSION CORRIGÉE
 * Correction de l'erreur "Unexpected end of JSON input"
 */

// IMPORTANT: Capturer toute sortie non désirée
ob_start();

session_start();

// Définir le header JSON dès le début
header('Content-Type: application/json; charset=utf-8');

// Désactiver l'affichage des erreurs PHP
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Fonction pour nettoyer et retourner du JSON propre
function sendJsonResponse($data) {
    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Vérifier authentification admin
if (!isset($_SESSION['user_email'])) {
    sendJsonResponse(['success' => false, 'error' => 'Non autorisé']);
}

try {
    require 'db.php';
    require 'mailer_engine.php';
    
    // Récupération des données POST
    $soumission_id = isset($_POST['soumission_id']) ? (int)$_POST['soumission_id'] : 0;
    $type_rappel = $_POST['type_rappel'] ?? 'standard';
    
    if ($soumission_id <= 0) {
        sendJsonResponse(['success' => false, 'error' => 'ID soumission invalide']);
    }
    
    // Récupérer les informations de la soumission
    $stmt = $pdo->prepare("
        SELECT id, numero_soumission, nom_complet, email, email_supplementaire, 
               telephone, statut_suivi, date_soumission, dimensions, modele
        FROM soumissions 
        WHERE id = ?
    ");
    $stmt->execute([$soumission_id]);
    $soumission = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$soumission) {
        sendJsonResponse(['success' => false, 'error' => 'Soumission non trouvée']);
    }

    // Générer un token unique sécurisé
    $token = bin2hex(random_bytes(32));
    $expiration = date('Y-m-d H:i:s', strtotime('+30 days'));

    // Enregistrer le rappel
    $stmt_rappel = $pdo->prepare("
        INSERT INTO rappels_suivi 
        (soumission_id, type_rappel, token, expiration, statut)
        VALUES (?, ?, ?, ?, 'envoyé')
    ");
    $stmt_rappel->execute([$soumission_id, $type_rappel, $token, $expiration]);

    // Récupérer les statuts disponibles
    $stmt_statuts = $pdo->query("
        SELECT nom_statut, description, couleur 
        FROM statuts_suivi 
        WHERE actif = 1 
        AND nom_statut NOT IN ('Nouveau', 'Acceptée', 'Refusée')
        ORDER BY ordre
    ");
    $statuts = $stmt_statuts->fetchAll(PDO::FETCH_ASSOC);

    // Construire l'URL de base pour les callbacks
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") 
                . "://" . $_SERVER['HTTP_HOST'] 
                . dirname($_SERVER['PHP_SELF']) . "/callback_suivi.php";

    // Créer les boutons HTML pour l'email
    $boutons_html = '<table width="100%" cellpadding="10" cellspacing="0" style="margin: 30px 0;">
        <tr>
            <td style="text-align: center;">
                <h3 style="color: #374151; margin-bottom: 20px;">Où en est votre projet ?</h3>
                <p style="color: #6B7280; margin-bottom: 25px;">Cliquez sur le bouton correspondant à votre situation :</p>
            </td>
        </tr>
    </table>
    <table width="100%" cellpadding="5" cellspacing="0" style="margin-bottom: 30px;">';

    $couleurs_boutons = [
        'En réflexion' => '#F59E0B',
        'En attente de permis' => '#8B5CF6',
        'En attente de financement' => '#EF4444',
        'Projet sur glace' => '#6B7280',
        'Projet reporté en 2027' => '#9CA3AF',
    ];

    $compteur = 0;
    foreach ($statuts as $statut) {
        if ($compteur % 2 == 0) {
            $boutons_html .= '<tr>';
        }

        $couleur = $couleurs_boutons[$statut['nom_statut']] ?? '#3B82F6';
        $callback_url = $base_url . "?token=" . urlencode($token) . "&statut=" . urlencode($statut['nom_statut']);

        $boutons_html .= '<td width="50%" style="padding: 8px;">
            <a href="' . htmlspecialchars($callback_url) . '" 
               style="display: block; 
                      background-color: ' . $couleur . '; 
                      color: white; 
                      text-decoration: none; 
                      padding: 15px 20px; 
                      border-radius: 8px; 
                      font-weight: 600;
                      text-align: center;
                      transition: all 0.3s;">
                ' . htmlspecialchars($statut['nom_statut']) . '
            </a>
        </td>';

        if ($compteur % 2 == 1) {
            $boutons_html .= '</tr>';
        }
        $compteur++;
    }

    if ($compteur % 2 == 1) {
        $boutons_html .= '<td width="50%"></td></tr>';
    }

    $boutons_html .= '</table>';

    // Ajouter un bouton "Accepter la soumission"
    $callback_url_accepter = $base_url . "?token=" . urlencode($token) . "&statut=" . urlencode('Acceptée');
    $boutons_html .= '<table width="100%" cellpadding="10" cellspacing="0" style="margin-top: 20px;">
        <tr>
            <td style="text-align: center;">
                <a href="' . htmlspecialchars($callback_url_accepter) . '" 
                   style="display: inline-block; 
                          background-color: #10B981; 
                          color: white; 
                          text-decoration: none; 
                          padding: 18px 40px; 
                          border-radius: 10px; 
                          font-weight: 700;
                          font-size: 16px;
                          box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);">
                    ✅ Accepter la soumission
                </a>
            </td>
        </tr>
    </table>';

    // Créer l'email HTML complet
    $email_html = '
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
    </head>
    <body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f3f4f6;">
        <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 40px 20px;">
            <tr>
                <td align="center">
                    <table width="600" cellpadding="0" cellspacing="0" style="background-color: white; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <!-- En-tête -->
                        <tr>
                            <td style="background: linear-gradient(135deg, #D32F2F 0%, #B71C1C 100%); padding: 40px; text-align: center; border-radius: 12px 12px 0 0;">
                                <h1 style="color: white; margin: 0; font-size: 28px;">
                                    <i class="fas fa-bell"></i> Rappel - Votre Projet
                                </h1>
                            </td>
                        </tr>
                        
                        <!-- Corps -->
                        <tr>
                            <td style="padding: 40px;">
                                <h2 style="color: #1F2937; margin-top: 0;">Bonjour ' . htmlspecialchars($soumission['nom_complet']) . ',</h2>
                                
                                <p style="color: #4B5563; line-height: 1.6; font-size: 16px;">
                                    Nous espérons que vous allez bien. Nous souhaitions faire un suivi concernant votre projet de garage.
                                </p>
                                
                                <!-- Informations du projet -->
                                <table width="100%" cellpadding="15" cellspacing="0" style="background-color: #F9FAFB; border-radius: 8px; margin: 20px 0;">
                                    <tr>
                                        <td>
                                            <p style="margin: 5px 0; color: #374151;">
                                                <strong>📋 Soumission :</strong> ' . htmlspecialchars($soumission['numero_soumission']) . '
                                            </p>
                                            <p style="margin: 5px 0; color: #374151;">
                                                <strong>🏠 Modèle :</strong> ' . htmlspecialchars($soumission['modele']) . ' (' . htmlspecialchars($soumission['dimensions']) . ')
                                            </p>
                                            <p style="margin: 5px 0; color: #374151;">
                                                <strong>📅 Date soumission :</strong> ' . date('d/m/Y', strtotime($soumission['date_soumission'])) . '
                                            </p>
                                            <p style="margin: 5px 0; color: #374151;">
                                                <strong>📊 Statut actuel :</strong> ' . htmlspecialchars($soumission['statut_suivi']) . '
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p style="color: #4B5563; line-height: 1.6; font-size: 16px; margin: 25px 0;">
                                    Pour nous permettre de mieux vous servir, pourriez-vous nous indiquer où en est votre réflexion ?
                                </p>
                                
                                ' . $boutons_html . '
                                
                                <!-- Note -->
                                <table width="100%" cellpadding="15" cellspacing="0" style="background-color: #FEF3C7; border-left: 4px solid #F59E0B; border-radius: 8px; margin: 30px 0;">
                                    <tr>
                                        <td>
                                            <p style="margin: 0; color: #92400E; font-size: 14px;">
                                                <strong>💡 Note :</strong> Un simple clic sur le bouton correspondant à votre situation nous permettra de vous apporter le meilleur accompagnement possible.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p style="color: #4B5563; line-height: 1.6; font-size: 16px;">
                                    Si vous avez des questions ou souhaitez discuter de votre projet, n\'hésitez pas à nous contacter :
                                </p>
                                
                                <table width="100%" cellpadding="10" cellspacing="0" style="margin: 20px 0;">
                                    <tr>
                                        <td style="text-align: center;">
                                            <p style="color: #374151; margin: 5px 0;">
                                                📞 Téléphone : <a href="tel:' . htmlspecialchars($soumission['telephone']) . '" style="color: #D32F2F; text-decoration: none;">' . htmlspecialchars($soumission['telephone']) . '</a>
                                            </p>
                                            <p style="color: #374151; margin: 5px 0;">
                                                ✉️ Email : <a href="mailto:info@garageexpert.com" style="color: #D32F2F; text-decoration: none;">info@garageexpert.com</a>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                                
                                <p style="color: #4B5563; line-height: 1.6; font-size: 16px; margin-top: 30px;">
                                    Cordialement,<br>
                                    <strong>L\'équipe Garage Expert</strong>
                                </p>
                            </td>
                        </tr>
                        
                        <!-- Pied de page -->
                        <tr>
                            <td style="background-color: #F9FAFB; padding: 20px; text-align: center; border-radius: 0 0 12px 12px;">
                                <p style="margin: 0; color: #9CA3AF; font-size: 12px;">
                                    Ce lien est valide pendant 30 jours.<br>
                                    © ' . date('Y') . ' Garage Expert - Tous droits réservés
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>';

    // Envoyer l'email
    $destinataires = [$soumission['email']];
    if (!empty($soumission['email_supplementaire']) && filter_var($soumission['email_supplementaire'], FILTER_VALIDATE_EMAIL)) {
        $destinataires[] = $soumission['email_supplementaire'];
    }

    $mailer = new MailerEngine();
    $result = $mailer->envoyerEmail(
        $destinataires,
        "🔔 Rappel - Où en est votre projet de garage ?",
        $email_html
    );

    if ($result['success']) {
        sendJsonResponse([
            'success' => true,
            'message' => 'Rappel envoyé avec succès',
            'destinataires' => implode(', ', $destinataires)
        ]);
    } else {
        sendJsonResponse([
            'success' => false,
            'error' => $result['error'] ?? 'Erreur inconnue'
        ]);
    }

} catch (Exception $e) {
    error_log("Erreur action_rappel_suivi: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    
    sendJsonResponse([
        'success' => false,
        'error' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>