<?php
/**
 * ACTION GESTION SUIVI - VERSION CORRIGÉE
 * Correction de l'erreur "Unexpected end of JSON input"
 */

// IMPORTANT: Capturer toute sortie non désirée
ob_start();

session_start();

// Définir le header JSON dès le début
header('Content-Type: application/json; charset=utf-8');

// Désactiver l'affichage des erreurs PHP (elles vont dans les logs)
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Fonction pour nettoyer et retourner du JSON propre
function sendJsonResponse($data) {
    // Nettoyer tout output buffer accidentel
    if (ob_get_length()) {
        ob_clean();
    }
    
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Vérification de l'authentification
if (!isset($_SESSION['user_email'])) {
    sendJsonResponse(['success' => false, 'error' => 'Non autorisé']);
}

try {
    require 'db.php';
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'toggle_statut':
            $id = (int)$_POST['id'];
            $actif = (int)$_POST['actif'];
            
            $stmt = $pdo->prepare("UPDATE statuts_suivi SET actif = ? WHERE id = ?");
            $stmt->execute([$actif, $id]);
            
            sendJsonResponse(['success' => true]);
            break;

        case 'toggle_template':
            $id = (int)$_POST['id'];
            $actif = (int)$_POST['actif'];
            
            $stmt = $pdo->prepare("UPDATE templates_email_suivi SET actif = ? WHERE id = ?");
            $stmt->execute([$actif, $id]);
            
            sendJsonResponse(['success' => true]);
            break;

        case 'ajouter_statut':
            $nom = $_POST['nom_statut'];
            $description = $_POST['description'] ?? '';
            $couleur = $_POST['couleur'] ?? '#3B82F6';
            $ordre = (int)($_POST['ordre'] ?? 0);
            
            $stmt = $pdo->prepare("
                INSERT INTO statuts_suivi (nom_statut, description, couleur, ordre)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$nom, $description, $couleur, $ordre]);
            
            sendJsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'ajouter_template':
            $statut = $_POST['statut_suivi'];
            $nom = $_POST['nom_template'];
            $sujet = $_POST['sujet'];
            $corps = $_POST['corps_html'];
            $code = 'SUIVI_' . strtoupper(str_replace(' ', '_', $statut));
            
            $stmt = $pdo->prepare("
                INSERT INTO templates_email_suivi 
                (statut_suivi, code_template, nom_template, sujet, corps_html)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$statut, $code, $nom, $sujet, $corps]);
            
            sendJsonResponse(['success' => true, 'id' => $pdo->lastInsertId()]);
            break;

        case 'modifier_statut_soumission':
            $soumission_id = (int)$_POST['soumission_id'];
            $nouveau_statut = $_POST['nouveau_statut'];
            $commentaire = $_POST['commentaire'] ?? '';
            
            // Récupérer l'ancien statut
            $stmt = $pdo->prepare("SELECT statut_suivi, email, email_supplementaire, nom_complet FROM soumissions WHERE id = ?");
            $stmt->execute([$soumission_id]);
            $soumission = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$soumission) {
                sendJsonResponse(['success' => false, 'error' => 'Soumission introuvable']);
            }
            
            $ancien_statut = $soumission['statut_suivi'];
            
            // Mettre à jour le statut
            $stmt = $pdo->prepare("UPDATE soumissions SET statut_suivi = ? WHERE id = ?");
            $stmt->execute([$nouveau_statut, $soumission_id]);
            
            // Enregistrer dans l'historique
            $stmt = $pdo->prepare("
                INSERT INTO historique_suivi 
                (soumission_id, ancien_statut, nouveau_statut, commentaire, utilisateur)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $soumission_id,
                $ancien_statut,
                $nouveau_statut,
                $commentaire,
                $_SESSION['user_name'] ?? 'Admin'
            ]);
            
            $historique_id = $pdo->lastInsertId();
            
            // Chercher le template email pour ce statut
            $stmt = $pdo->prepare("
                SELECT * FROM templates_email_suivi 
                WHERE statut_suivi = ? AND actif = 1 
                LIMIT 1
            ");
            $stmt->execute([$nouveau_statut]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $email_envoye = false;
            
            // Envoyer l'email si template trouvé
            if ($template) {
                try {
                    require_once 'mailer_engine.php';
                    
                    $variables = [
                        '{nom_client}' => $soumission['nom_complet'],
                        '{numero_soumission}' => 'SOU-' . str_pad($soumission_id, 6, '0', STR_PAD_LEFT),
                        '{nouveau_statut}' => $nouveau_statut,
                        '{date}' => date('d/m/Y'),
                    ];
                    
                    $sujet = str_replace(array_keys($variables), array_values($variables), $template['sujet']);
                    $corps = str_replace(array_keys($variables), array_values($variables), $template['corps_html']);
                    
                    $destinataires = [$soumission['email']];
                    if (!empty($soumission['email_supplementaire'])) {
                        $destinataires[] = $soumission['email_supplementaire'];
                    }
                    
                    $mailer = new MailerEngine();
                    $result = $mailer->envoyerEmail($destinataires, $sujet, $corps);
                    
                    if ($result['success']) {
                        $email_envoye = true;
                        
                        // Mettre à jour l'historique
                        $stmt = $pdo->prepare("UPDATE historique_suivi SET email_envoye = 1 WHERE id = ?");
                        $stmt->execute([$historique_id]);
                    }
                } catch (Exception $e) {
                    // Logger l'erreur mais continuer
                    error_log("Erreur envoi email: " . $e->getMessage());
                }
            }
            
            sendJsonResponse([
                'success' => true,
                'email_envoye' => $email_envoye,
                'template_trouve' => !empty($template)
            ]);
            break;

        default:
            sendJsonResponse(['success' => false, 'error' => 'Action inconnue']);
    }

} catch (Exception $e) {
    // Logger l'erreur complète
    error_log("Erreur action_gestion_suivi: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    
    sendJsonResponse([
        'success' => false,
        'error' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>