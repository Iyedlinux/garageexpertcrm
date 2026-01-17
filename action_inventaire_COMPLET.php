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
    
    if ($action === 'mark_alert_read') {
        $id = $_POST['id'] ?? null;
        if (!$id) throw new Exception('ID manquant');
        
        $stmt = $pdo->prepare("UPDATE inventaire_alertes SET lue = 1, date_lecture = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
        
    } elseif ($action === 'mark_all_alerts_read') {
        $stmt = $pdo->prepare("UPDATE inventaire_alertes SET lue = 1, date_lecture = NOW() WHERE lue = 0");
        $stmt->execute();
        
        echo json_encode(['success' => true]);
        
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if (!$id) throw new Exception('ID manquant');
        
        // Enregistrer le mouvement avant suppression
        $item = $pdo->prepare("SELECT * FROM inventaire WHERE id = ?")->execute([$id])->fetch();
        
        $stmt = $pdo->prepare("DELETE FROM inventaire WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
        
    } elseif ($action === 'mouvement') {
        // Enregistrer un mouvement de stock
        $inventaire_id = $_POST['inventaire_id'] ?? null;
        $type = $_POST['type_mouvement'] ?? 'Ajustement';
        $quantite = $_POST['quantite'] ?? 0;
        $motif = $_POST['motif'] ?? null;
        
        if (!$inventaire_id) throw new Exception('ID inventaire manquant');
        
        // Récupérer quantité actuelle
        $stmt = $pdo->prepare("SELECT quantite FROM inventaire WHERE id = ?");
        $stmt->execute([$inventaire_id]);
        $quantite_avant = $stmt->fetchColumn();
        
        // Calculer nouvelle quantité
        $quantite_apres = $quantite_avant;
        if ($type === 'Entrée') $quantite_apres += $quantite;
        elseif ($type === 'Sortie') $quantite_apres -= $quantite;
        else $quantite_apres = $quantite; // Ajustement
        
        // Mettre à jour inventaire
        $stmt = $pdo->prepare("UPDATE inventaire SET quantite = ? WHERE id = ?");
        $stmt->execute([$quantite_apres, $inventaire_id]);
        
        // Enregistrer mouvement
        $stmt = $pdo->prepare("
            INSERT INTO inventaire_mouvements 
            (inventaire_id, type_mouvement, quantite, quantite_avant, quantite_apres, motif, utilisateur)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$inventaire_id, $type, $quantite, $quantite_avant, $quantite_apres, $motif, $_SESSION['user_email']]);
        
        echo json_encode(['success' => true, 'nouvelle_quantite' => $quantite_apres]);
        
    } else {
        // Ajouter ou modifier un article
        $id = $_POST['id'] ?? null;
        $categorie_id = $_POST['categorie_id'] ?? null;
        $nom = $_POST['nom'] ?? '';
        $description = $_POST['description'] ?? null;
        $reference = $_POST['reference'] ?? null;
        $type = $_POST['type'] ?? null;
        $marque = $_POST['marque'] ?? null;
        $modele = $_POST['modele'] ?? null;
        $couleur = $_POST['couleur'] ?? null;
        $quantite = $_POST['quantite'] ?? 0;
        $unite = $_POST['unite'] ?? 'unité';
        $quantite_min = $_POST['quantite_min'] ?: null;
        $quantite_max = $_POST['quantite_max'] ?: null;
        $prix_unitaire = $_POST['prix_unitaire'] ?: null;
        $emplacement = $_POST['emplacement'] ?? null;
        $statut = $_POST['statut'] ?? 'En stock';
        $bdle_ouvert = $_POST['bdle_ouvert'] ?? null;
        $bdle_plein = $_POST['bdle_plein'] ?? null;
        $notes = $_POST['notes'] ?? null;
        
        if (empty($nom)) throw new Exception('Le nom est requis');
        if (!$categorie_id) throw new Exception('La catégorie est requise');
        
        if ($id) {
            $stmt = $pdo->prepare("
                UPDATE inventaire SET 
                categorie_id=?, nom=?, description=?, reference=?, type=?, marque=?, modele=?, couleur=?,
                quantite=?, unite=?, quantite_min=?, quantite_max=?, prix_unitaire=?, emplacement=?,
                statut=?, bdle_ouvert=?, bdle_plein=?, notes=?, date_maj=CURDATE()
                WHERE id=?
            ");
            $stmt->execute([$categorie_id, $nom, $description, $reference, $type, $marque, $modele, $couleur,
                           $quantite, $unite, $quantite_min, $quantite_max, $prix_unitaire, $emplacement,
                           $statut, $bdle_ouvert, $bdle_plein, $notes, $id]);
            $message = 'Article modifié';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO inventaire 
                (categorie_id, nom, description, reference, type, marque, modele, couleur, quantite, unite,
                 quantite_min, quantite_max, prix_unitaire, emplacement, statut, bdle_ouvert, bdle_plein, notes, date_maj)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,CURDATE())
            ");
            $stmt->execute([$categorie_id, $nom, $description, $reference, $type, $marque, $modele, $couleur,
                           $quantite, $unite, $quantite_min, $quantite_max, $prix_unitaire, $emplacement,
                           $statut, $bdle_ouvert, $bdle_plein, $notes]);
            $message = 'Article ajouté';
        }
        
        echo json_encode(['success' => true, 'message' => $message]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
