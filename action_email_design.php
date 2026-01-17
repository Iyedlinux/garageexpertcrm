<?php
/**
 * action_email_design.php - Gestion du design global des emails
 * Permet de modifier le header et footer depuis l'interface
 */

session_start();
require_once 'db.php';

// Vérifier la session
if (!isset($_SESSION['user_email'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        
        // ==========================================
        // RÉCUPÉRER LE DESIGN ACTIF
        // ==========================================
        case 'get':
            $stmt = $pdo->query("SELECT * FROM email_design WHERE actif = 1 LIMIT 1");
            $design = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($design) {
                echo json_encode([
                    'success' => true,
                    'design' => $design
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Aucun design trouvé'
                ]);
            }
            break;
        
        // ==========================================
        // METTRE À JOUR LE DESIGN
        // ==========================================
        case 'update':
            $id = $_POST['id'] ?? null;
            $header = $_POST['header_html'] ?? '';
            $footer = $_POST['footer_html'] ?? '';
            $couleur = $_POST['couleur_primaire'] ?? '#D32F2F';
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            // Valider que le code HTML n'est pas vide
            if (empty(trim($header)) || empty(trim($footer))) {
                throw new Exception("Le header et footer ne peuvent pas être vides");
            }
            
            $stmt = $pdo->prepare("
                UPDATE email_design 
                SET header_html = ?, 
                    footer_html = ?, 
                    couleur_primaire = ?,
                    date_modification = NOW()
                WHERE id = ?
            ");
            
            $success = $stmt->execute([$header, $footer, $couleur, $id]);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Design mis à jour avec succès!'
                ]);
            } else {
                throw new Exception("Erreur lors de la mise à jour");
            }
            break;
        
        // ==========================================
        // PRÉVISUALISER LE DESIGN
        // ==========================================
        case 'preview':
            $header = $_POST['header_html'] ?? '';
            $footer = $_POST['footer_html'] ?? '';
            $exemple_contenu = $_POST['exemple_contenu'] ?? '<p>Ceci est un exemple d\'email.</p>';
            
            $preview_html = $header . $exemple_contenu . $footer;
            
            echo json_encode([
                'success' => true,
                'html' => $preview_html
            ]);
            break;
        
        // ==========================================
        // RÉINITIALISER AU DESIGN PAR DÉFAUT
        // ==========================================
        case 'reset':
            $id = $_POST['id'] ?? null;
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            $default_header = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #eee; border-radius: 8px; overflow: hidden;">
    <div style="background-color: #D32F2F; padding: 20px; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 28px;">🏗️ Garage Expert</h1>
    </div>
    <div style="padding: 30px; color: #333; background-color: #ffffff;">';
            
            $default_footer = '    </div>
    <div style="padding: 20px 30px; background-color: #f8f9fa; border-top: 1px solid #dee2e6;">
        <p style="margin: 0; color: #666;">Cordialement,</p>
        <p style="margin: 5px 0 0 0; font-weight: bold; color: #D32F2F;">L\'équipe Garage Expert</p>
    </div>
    <div style="background-color: #2c3e50; padding: 15px; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #95a5a6;">
            &copy; ' . date('Y') . ' Garage Expert. Tous droits réservés.
        </p>
    </div>
</div>';
            
            $stmt = $pdo->prepare("
                UPDATE email_design 
                SET header_html = ?, 
                    footer_html = ?,
                    couleur_primaire = '#D32F2F',
                    date_modification = NOW()
                WHERE id = ?
            ");
            
            $success = $stmt->execute([$default_header, $default_footer, $id]);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Design réinitialisé au design par défaut',
                    'header' => $default_header,
                    'footer' => $default_footer,
                    'couleur' => '#D32F2F'
                ]);
            } else {
                throw new Exception("Erreur lors de la réinitialisation");
            }
            break;
        
        default:
            throw new Exception("Action non reconnue: $action");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => '❌ ' . $e->getMessage()
    ]);
}
?>
