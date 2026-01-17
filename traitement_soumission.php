<?php
session_start();
require 'db.php';

// Fonction de nettoyage des donnÃ©es
function clean_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// RÃ©cupÃ©ration et nettoyage des donnÃ©es du formulaire

// Section 1 : Identification
$nom_complet = clean_input($_POST['nom_complet']);
$telephone = clean_input($_POST['telephone'] ?? '');
$email = clean_input($_POST['email']);
$adresse_projet = clean_input($_POST['adresse_projet']);
$source_connaissance = clean_input($_POST['source_connaissance']);
$soumission_existante = clean_input($_POST['soumission_existante'] ?? 'Non');
$numero_soumission_existante = clean_input($_POST['numero_soumission_existante'] ?? '');

// Section 2 : Type de Projet
$type_batiment = clean_input($_POST['type_batiment']);
$installation_par = clean_input($_POST['installation_par']);
$modele = clean_input($_POST['modele']);
$autre_modele = clean_input($_POST['autre_modele'] ?? '');
$dimensions = clean_input($_POST['dimensions']);
$hauteur_mur = clean_input($_POST['hauteur_mur'] ?? '8 pieds');
$hauteur_mur_autre = clean_input($_POST['hauteur_mur_autre'] ?? '');
$pente_toit = clean_input($_POST['pente_toit'] ?? '4/12');
$pente_toit_autre = clean_input($_POST['pente_toit_autre'] ?? '');
$type_fermes = clean_input($_POST['type_fermes'] ?? 'Standard');
$plancher_rangement = clean_input($_POST['plancher_rangement'] ?? 'Sans');

// Section 3 : Fondation
$dalle_beton = clean_input($_POST['dalle_beton'] ?? 'Non');
$isolation_dalle = clean_input($_POST['isolation_dalle'] ?? 'Non');
$isolation_dalle_autre = ''; // Plus utilisÃ© car on a enlevÃ© l'option Autre

// Section 4 : Isolation & Finition
$isolation_batiment = clean_input($_POST['isolation_batiment'] ?? 'Non');
$finition_interieure = clean_input($_POST['finition_interieure'] ?? 'Sans');
$finition_autre = clean_input($_POST['finition_autre'] ?? '');

// Section 5 : ExtÃ©rieur
$revetement_mur = clean_input($_POST['revetement_mur'] ?? 'Vinyle');
$revetement_mur_autre = clean_input($_POST['revetement_mur_autre'] ?? '');
$vinyle_couleur = clean_input($_POST['vinyle_couleur'] ?? '');

$revetement_toit = clean_input($_POST['revetement_toit'] ?? 'Bardeaux');
$revetement_toit_autre = clean_input($_POST['revetement_toit_autre'] ?? '');
$bardeau_couleur = clean_input($_POST['bardeau_couleur'] ?? '');

$membrane_toit = isset($_POST['membrane_toit']) ? 'Oui' : 'Non';
$ventilateur_maximum = isset($_POST['ventilateur_maximum']) ? 'Oui' : 'Non';

// Section 6 : Portes & FenÃªtres
$fenetres_qte = clean_input($_POST['fenetres_qte'] ?? 0);
$fenetres_type = clean_input($_POST['fenetres_type'] ?? '');
$fenetres_type_autre = clean_input($_POST['fenetres_type_autre'] ?? '');
$fenetres_couleur = clean_input($_POST['fenetres_couleur'] ?? '');
$fenetres_couleur_autre = clean_input($_POST['fenetres_couleur_autre'] ?? '');
$fenetres_details = clean_input($_POST['fenetres_details'] ?? '');

$portes_pieton_qte = clean_input($_POST['portes_pieton_qte'] ?? 0);
$portes_pieton_modele = clean_input($_POST['portes_pieton_modele'] ?? '');
$portes_pieton_modele_autre = clean_input($_POST['portes_pieton_modele_autre'] ?? '');
$portes_pieton_type = clean_input($_POST['portes_pieton_type'] ?? '');

$portes_garage_qte_dim = clean_input($_POST['portes_garage_qte_dim'] ?? '');
$fenetre_porte_garage = clean_input($_POST['fenetre_porte_garage'] ?? 'Sans');
$portes_garage_couleur = clean_input($_POST['portes_garage_couleur'] ?? '');
$portes_garage_couleur_autre = clean_input($_POST['portes_garage_couleur_autre'] ?? '');

// Section 7 : Informations SupplÃ©mentaires
$commentaires = clean_input($_POST['commentaires'] ?? '');

// Gestion de l'upload de fichier
$fichiers_joints = '';
if (isset($_FILES['fichiers_joints']) && $_FILES['fichiers_joints']['error'] == 0) {
    $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'dwg'];
    $max_size = 10 * 1024 * 1024; // 10 MB
    
    $file_info = pathinfo($_FILES['fichiers_joints']['name']);
    $file_extension = strtolower($file_info['extension']);
    $file_size = $_FILES['fichiers_joints']['size'];
    
    if (in_array($file_extension, $allowed_extensions) && $file_size <= $max_size) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['fichiers_joints']['tmp_name'], $upload_path)) {
            $fichiers_joints = $new_filename;
        }
    }
}

try {
    // Insertion dans la base de donnÃ©es
    $stmt = $pdo->prepare("
        INSERT INTO soumissions (
            nom_complet, telephone, email, adresse_projet, 
            source_connaissance, soumission_existante, numero_soumission_existante, type_batiment, installation_par,
            modele, autre_modele, dimensions, hauteur_mur, hauteur_mur_autre, pente_toit, pente_toit_autre, type_fermes, plancher_rangement,
            dalle_beton, isolation_dalle, isolation_dalle_autre,
            isolation_batiment, finition_interieure, finition_autre,
            revetement_mur, revetement_mur_autre, vinyle_couleur,
            revetement_toit, revetement_toit_autre, bardeau_couleur,
            membrane_toit, ventilateur_maximum,
            fenetres_qte, fenetres_type, fenetres_type_autre, fenetres_couleur, fenetres_couleur_autre, fenetres_details,
            portes_pieton_qte, portes_pieton_modele, portes_pieton_modele_autre, portes_pieton_type,
            portes_garage_qte_dim, fenetre_porte_garage, portes_garage_couleur, portes_garage_couleur_autre,
            commentaires, fichiers_joints, statut_admin, date_soumission
        ) VALUES (
            ?, ?, ?, ?, 
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, 'Nouveau', NOW()
        )
    ");
    
    $result = $stmt->execute([
        // Section 1
        $nom_complet, $telephone, $email, $adresse_projet,
        $source_connaissance, $soumission_existante, $numero_soumission_existante, $type_batiment, $installation_par,
        
        // Section 2
        $modele, $autre_modele, $dimensions, $hauteur_mur, $hauteur_mur_autre, $pente_toit, $pente_toit_autre, $type_fermes, $plancher_rangement,
        
        // Section 3
        $dalle_beton, $isolation_dalle, $isolation_dalle_autre,
        
        // Section 4
        $isolation_batiment, $finition_interieure, $finition_autre,
        
        // Section 5
        $revetement_mur, $revetement_mur_autre, $vinyle_couleur,
        $revetement_toit, $revetement_toit_autre, $bardeau_couleur,
        $membrane_toit, $ventilateur_maximum,
        
        // Section 6
        $fenetres_qte, $fenetres_type, $fenetres_type_autre, $fenetres_couleur, $fenetres_couleur_autre, $fenetres_details,
        $portes_pieton_qte, $portes_pieton_modele, $portes_pieton_modele_autre, $portes_pieton_type,
        $portes_garage_qte_dim, $fenetre_porte_garage, $portes_garage_couleur, $portes_garage_couleur_autre,
        
        // Section 7
        $commentaires, $fichiers_joints
    ]);
    
    if (!$result) {
        throw new Exception("Ã‰chec de l'insertion en base de donnÃ©es");
    }
    
    $soumission_id = $pdo->lastInsertId();
    
    // =========================================================================
    // PAS D'ENVOI AUTOMATIQUE D'EMAIL AU CLIENT
    // L'email sera envoyé manuellement par l'admin via le dashboard
    // avec possibilité d'ajouter un texte promo personnalisé
    // =========================================================================
    
    // Redirection vers page de confirmation
    header('Location: confirmation.php?id=' . $soumission_id);
    exit;
    
} catch (PDOException $e) {
    // Log de l'erreur dÃ©taillÃ©e
    error_log("Erreur SQL soumission: " . $e->getMessage());
    
    // Redirection vers page d'erreur
    header('Location: erreur.php?msg=' . urlencode('Erreur lors de l\'envoi de votre soumission. Veuillez rÃ©essayer.'));
    exit;
    
} catch (Exception $e) {
    error_log("Erreur gÃ©nÃ©rale soumission: " . $e->getMessage());
    
    // Redirection vers page d'erreur
    header('Location: erreur.php?msg=' . urlencode('Une erreur s\'est produite. Veuillez rÃ©essayer.'));
    exit;
}
?>