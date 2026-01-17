<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            $stmt = $pdo->prepare("
                INSERT INTO automatisations (
                    nom, description, type, declencheur, 
                    condition_field, condition_value, action_type, 
                    action_config, email_template_id, is_active, ordre_execution
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_POST['nom'],
                $_POST['description'] ?? null,
                $_POST['type'],
                $_POST['declencheur'],
                $_POST['condition_field'] ?? null,
                $_POST['condition_value'] ?? null,
                $_POST['action_type'],
                $_POST['action_config'] ?? null,
                $_POST['email_template_id'] ?? null,
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['ordre_execution'] ?? 0
            ]);
            
            header('Location: automatisations.php?success=created');
            exit;
            
        case 'update':
            $stmt = $pdo->prepare("
                UPDATE automatisations SET
                    nom = ?,
                    description = ?,
                    type = ?,
                    declencheur = ?,
                    condition_field = ?,
                    condition_value = ?,
                    action_type = ?,
                    action_config = ?,
                    email_template_id = ?,
                    is_active = ?,
                    ordre_execution = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $_POST['nom'],
                $_POST['description'] ?? null,
                $_POST['type'],
                $_POST['declencheur'],
                $_POST['condition_field'] ?? null,
                $_POST['condition_value'] ?? null,
                $_POST['action_type'],
                $_POST['action_config'] ?? null,
                $_POST['email_template_id'] ?? null,
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['ordre_execution'] ?? 0,
                $_POST['id']
            ]);
            
            header('Location: automatisations.php?success=updated');
            exit;
            
        case 'toggle':
            $stmt = $pdo->prepare("UPDATE automatisations SET is_active = ? WHERE id = ?");
            $stmt->execute([$_POST['is_active'], $_POST['id']]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'delete':
            $stmt = $pdo->prepare("DELETE FROM automatisations WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action invalide']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
