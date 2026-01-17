<?php
// action_admin.php - VERSION AVEC TEXTE PROMO
session_start();
require 'db.php';
require 'mailer_engine.php';

// Sécurité
if (!isset($_SESSION['user_email'])) { 
    header("Location: index.php");
    exit;
}

// ============================================================================
// ACTION: SAUVEGARDER LE TEXTE PROMO PAR DÉFAUT
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'save_promo_default') {
    $texte_promo = $_POST['texte_promo_default'] ?? '';
    
    try {
        // Créer la table config si elle n'existe pas
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS config (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cle VARCHAR(100) UNIQUE NOT NULL,
                valeur TEXT,
                date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )
        ");
        
        // Vérifier si la clé existe
        $check = $pdo->prepare("SELECT id FROM config WHERE cle = 'texte_promo_soumission'");
        $check->execute();
        
        if ($check->rowCount() > 0) {
            // Mettre à jour
            $stmt = $pdo->prepare("UPDATE config SET valeur = ? WHERE cle = 'texte_promo_soumission'");
            $stmt->execute([$texte_promo]);
        } else {
            // Insérer
            $stmt = $pdo->prepare("INSERT INTO config (cle, valeur) VALUES ('texte_promo_soumission', ?)");
            $stmt->execute([$texte_promo]);
        }
        
        $_SESSION['success_message'] = "✅ Texte promotionnel par défaut sauvegardé!";
        
    } catch (Exception $e) {
        error_log("Erreur sauvegarde promo: " . $e->getMessage());
        $_SESSION['error_message'] = "Erreur: " . $e->getMessage();
    }
    
    header("Location: dashboard.php");
    exit;
}

// ============================================================================
// ACTION PRINCIPALE: GESTION DES SOUMISSIONS
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_soumission'])) {
    
    // Récupération des données du formulaire
    $id = $_POST['id_soumission'];
    $nouveau_statut = $_POST['statut_admin'];
    $suivi_interne = $_POST['suivi_interne'] ?? '';
    $email_client = $_POST['email_client'];
    $nom_client = $_POST['nom_client'];
    $texte_promo = $_POST['texte_promo'] ?? '';
    $inclure_promo = isset($_POST['inclure_promo']) && $_POST['inclure_promo'] == '1';
    
    // --- 1. GESTION DU FICHIER PDF (SOUMISSION) ---
    $nom_fichier_final = null;
    
    $stmt = $pdo->prepare("SELECT fichier_admin FROM soumissions WHERE id = ?");
    $stmt->execute([$id]);
    $old_file = $stmt->fetchColumn();
    $nom_fichier_final = $old_file;

    if (isset($_FILES['fichier_admin']) && $_FILES['fichier_admin']['error'] == 0) {
        $dossier = 'uploads_admin/';
        if (!is_dir($dossier)) mkdir($dossier, 0777, true);
        
        $ext = pathinfo($_FILES['fichier_admin']['name'], PATHINFO_EXTENSION);
        $nom_fichier_final = 'Soumission_' . $id . '_' . time() . '.' . $ext;
        
        move_uploaded_file($_FILES['fichier_admin']['tmp_name'], $dossier . $nom_fichier_final);
    }

    // --- 2. MISE À JOUR DE LA SOUMISSION ---
    $sql = "UPDATE soumissions SET statut_admin = ?, suivi_interne = ?, fichier_admin = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nouveau_statut, $suivi_interne, $nom_fichier_final, $id]);

    // --- 3. AUTOMATISATION : CRÉATION DU CHANTIER ---
    if ($nouveau_statut == 'Contrat') {
        $check = $pdo->prepare("SELECT id FROM chantiers WHERE soumission_id = ?");
        $check->execute([$id]);
        
        if ($check->rowCount() == 0) {
            $sqlChantier = "INSERT INTO chantiers (soumission_id, nom_projet, date_signature, statut_global) VALUES (?, ?, NOW(), 'En cours')";
            $stmtC = $pdo->prepare($sqlChantier);
            $stmtC->execute([$id, $nom_client]);
        }
    }

    // --- 4. ENVOI DES EMAILS AUTOMATIQUES ---
    
    // Préparer le texte promo (sera ajouté EN BAS de l'email uniquement)
    $ajout_texte = '';
    if ($nouveau_statut == 'Envoyé' && $inclure_promo && !empty(trim(strip_tags($texte_promo)))) {
        $ajout_texte = '
        <div style="background-color: #FFF3CD; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #F59E0B;">
            ' . $texte_promo . '
        </div>';
    }
    
    // Préparation des données pour le template
    $data_email = [
        'nom' => $nom_client,
        'nom_client' => $nom_client,
        'numero_soumission' => $id,
        'conseiller' => $_SESSION['user_name'] ?? 'L\'équipe Garage Expert',
        'ajout_texte' => $ajout_texte,
        'link' => "https://crm.garages.expert/uploads_admin/" . $nom_fichier_final
    ];

    // Déclencheurs selon le statut
    if ($nouveau_statut == 'Envoyé') {
        sendAutomatedEmail($email_client, 'envoi_soumission', $data_email);
    }
    elseif ($nouveau_statut == 'Rappel' || $nouveau_statut == 'Rappel 2') {
        sendAutomatedEmail($email_client, 'relance_soumission', $data_email);
    }
    elseif ($nouveau_statut == "Manque d'informations") {
        sendAutomatedEmail($email_client, 'information_manquante', $data_email);
    }

    // Retour au tableau de bord
    header("Location: dashboard.php");
    exit;
}
?>