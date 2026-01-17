<?php
/**
 * action_template.php - Gestion des templates d'emails
 * VERSION TINYMCE - Pas de décodage nécessaire car TinyMCE préserve les {{}}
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
        // METTRE À JOUR UN TEMPLATE
        // ==========================================
        case 'update':
            $id = $_POST['id'] ?? null;
            $nom = $_POST['nom'] ?? '';
            $sujet = $_POST['sujet'] ?? '';
            $corps = $_POST['corps'] ?? '';
            $description = $_POST['description'] ?? '';
            $actif = isset($_POST['actif']) ? 1 : 0;
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            if (empty($nom) || empty($sujet) || empty($corps)) {
                throw new Exception("Le nom, le sujet et le corps sont obligatoires");
            }
            
            // 🔧 TinyMCE préserve les {{}} donc pas besoin de décoder
            // Le contenu arrive tel quel avec les {{variables}}
            
            $stmt = $pdo->prepare("
                UPDATE email_templates 
                SET nom = ?, 
                    sujet = ?, 
                    corps = ?, 
                    description = ?,
                    actif = ?,
                    date_modification = NOW()
                WHERE id = ?
            ");
            
            $success = $stmt->execute([$nom, $sujet, $corps, $description, $actif, $id]);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Template mis à jour avec succès!'
                ]);
            } else {
                throw new Exception("Erreur lors de la mise à jour");
            }
            break;
        
        // ==========================================
        // CRÉER UN NOUVEAU TEMPLATE
        // ==========================================
        case 'create':
            $code = $_POST['code'] ?? '';
            $nom = $_POST['nom'] ?? '';
            $categorie = $_POST['categorie'] ?? 'autre';
            $sujet = $_POST['sujet'] ?? '';
            $corps = $_POST['corps'] ?? '';
            $description = $_POST['description'] ?? '';
            $actif = isset($_POST['actif']) ? 1 : 0;
            
            if (empty($code) || empty($nom) || empty($sujet) || empty($corps)) {
                throw new Exception("Le code, nom, sujet et corps sont obligatoires");
            }
            
            // Vérifier que le code n'existe pas déjà
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM email_templates WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Un template avec ce code existe déjà");
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO email_templates 
                (code, nom, categorie, sujet, corps, description, actif)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $success = $stmt->execute([$code, $nom, $categorie, $sujet, $corps, $description, $actif]);
            
            if ($success) {
                $newId = $pdo->lastInsertId();
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Template créé avec succès!',
                    'id' => $newId
                ]);
            } else {
                throw new Exception("Erreur lors de la création");
            }
            break;
        
        // ==========================================
        // TOGGLE ACTIF/INACTIF
        // ==========================================
        case 'toggle':
            $id = $_POST['id'] ?? null;
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            $stmt = $pdo->prepare("SELECT actif FROM email_templates WHERE id = ?");
            $stmt->execute([$id]);
            $current = $stmt->fetchColumn();
            
            $new_state = $current ? 0 : 1;
            
            $stmt = $pdo->prepare("UPDATE email_templates SET actif = ? WHERE id = ?");
            $success = $stmt->execute([$new_state, $id]);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => $new_state ? '✅ Template activé' : '⚠️ Template désactivé',
                    'actif' => $new_state
                ]);
            } else {
                throw new Exception("Erreur lors du changement d'état");
            }
            break;
        
        // ==========================================
        // SUPPRIMER UN TEMPLATE
        // ==========================================
        case 'delete':
            $id = $_POST['id'] ?? null;
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            $stmt = $pdo->prepare("DELETE FROM email_templates WHERE id = ?");
            $success = $stmt->execute([$id]);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Template supprimé'
                ]);
            } else {
                throw new Exception("Erreur lors de la suppression");
            }
            break;
        
        // ==========================================
        // RÉCUPÉRER UN TEMPLATE
        // ==========================================
        case 'get':
            $id = $_POST['id'] ?? null;
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
            $stmt->execute([$id]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($template) {
                echo json_encode([
                    'success' => true,
                    'template' => $template
                ]);
            } else {
                throw new Exception("Template non trouvé");
            }
            break;
        
        // ==========================================
        // DUPLIQUER UN TEMPLATE
        // ==========================================
        case 'duplicate':
            $id = $_POST['id'] ?? null;
            
            if (!$id) {
                throw new Exception("ID manquant");
            }
            
            $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
            $stmt->execute([$id]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$template) {
                throw new Exception("Template non trouvé");
            }
            
            $new_code = $template['code'] . '_copie_' . time();
            $new_nom = $template['nom'] . ' (Copie)';
            
            $stmt = $pdo->prepare("
                INSERT INTO email_templates 
                (code, nom, categorie, sujet, corps, description, variables_disponibles, actif)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0)
            ");
            
            $success = $stmt->execute([
                $new_code,
                $new_nom,
                $template['categorie'],
                $template['sujet'],
                $template['corps'],
                $template['description'],
                $template['variables_disponibles']
            ]);
            
            if ($success) {
                $newId = $pdo->lastInsertId();
                echo json_encode([
                    'success' => true,
                    'message' => '✅ Template dupliqué',
                    'id' => $newId
                ]);
            } else {
                throw new Exception("Erreur lors de la duplication");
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