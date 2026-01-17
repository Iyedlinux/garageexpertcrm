<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'toggle':
            // Activer/Désactiver un template
            $id = $_POST['id'];
            $actif = $_POST['actif'];
            
            $stmt = $pdo->prepare("UPDATE email_templates_promo SET actif = ? WHERE id = ?");
            $stmt->execute([$actif, $id]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'delete':
            // Supprimer un template
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM email_templates_promo WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            // Créer ou modifier un template
            $id = $_POST['template_id'] ?? null;
            $nom = $_POST['nom'];
            $categorie = $_POST['categorie'];
            $sujet = $_POST['sujet'];
            $corps = $_POST['corps'];
            $created_by = $_SESSION['user_email'];
            
            if ($id) {
                // Mise à jour
                $stmt = $pdo->prepare("
                    UPDATE email_templates_promo 
                    SET nom = ?, categorie = ?, sujet = ?, corps = ?
                    WHERE id = ?
                ");
                $stmt->execute([$nom, $categorie, $sujet, $corps, $id]);
                $message = 'Template mis à jour avec succès';
            } else {
                // Création
                $stmt = $pdo->prepare("
                    INSERT INTO email_templates_promo (nom, categorie, sujet, corps, created_by)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$nom, $categorie, $sujet, $corps, $created_by]);
                $id = $pdo->lastInsertId();
                
                // Créer l'entrée de stats
                $stmt_stats = $pdo->prepare("
                    INSERT INTO email_promo_stats (template_id, total_envoyes, total_erreurs)
                    VALUES (?, 0, 0)
                ");
                $stmt_stats->execute([$id]);
                
                $message = 'Template créé avec succès';
            }
            
            echo json_encode([
                'success' => true,
                'message' => $message,
                'template_id' => $id
            ]);
            break;
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
