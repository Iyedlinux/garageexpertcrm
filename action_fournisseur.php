<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

try {
    $action = $_POST['action'] ?? 'save';
    
    if ($action === 'toggle') {
        // Activer/Désactiver un fournisseur
        $id = $_POST['id'] ?? null;
        $actif = $_POST['actif'] ?? 0;
        
        if (!$id) throw new Exception('ID manquant');
        
        $stmt = $pdo->prepare("UPDATE fournisseurs SET actif = ? WHERE id = ?");
        $stmt->execute([$actif, $id]);
        
        $message = $actif ? 'Fournisseur réactivé' : 'Fournisseur désactivé';
        echo json_encode(['success' => true, 'message' => $message]);
        
    } else {
        // Ajouter ou modifier un fournisseur
        $id = $_POST['id'] ?? null;
        $nom = $_POST['nom'] ?? '';
        $email = $_POST['email'] ?? null;
        $contact = $_POST['contact'] ?? null;
        $telephone = $_POST['telephone'] ?? null;
        $adresse = $_POST['adresse'] ?? null;
        $ville = $_POST['ville'] ?? null;
        $code_postal = $_POST['code_postal'] ?? null;
        $notes = $_POST['notes'] ?? null;
        
        if (empty($nom)) {
            throw new Exception('Le nom est requis');
        }
        
        if ($id) {
            // Mise à jour
            $stmt = $pdo->prepare("
                UPDATE fournisseurs 
                SET nom = ?, email = ?, contact = ?, telephone = ?, 
                    adresse = ?, ville = ?, code_postal = ?, notes = ?
                WHERE id = ?
            ");
            $stmt->execute([$nom, $email, $contact, $telephone, $adresse, $ville, $code_postal, $notes, $id]);
            $message = 'Fournisseur modifié';
        } else {
            // Insertion
            $stmt = $pdo->prepare("
                INSERT INTO fournisseurs (nom, email, contact, telephone, adresse, ville, code_postal, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nom, $email, $contact, $telephone, $adresse, $ville, $code_postal, $notes]);
            $message = 'Fournisseur ajouté';
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
