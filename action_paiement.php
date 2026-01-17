<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        // Créer un nouveau paiement
        $chantier_id = $_POST['chantier_id'] ?: null;
        $nom_projet = $_POST['nom_projet'];
        $numero_projet = $_POST['numero_projet'] ?: null;
        $type_projet = $_POST['type_projet'] ?: null;
        $montant_demande = $_POST['montant_demande'];
        $a_paracheve = $_POST['a_paracheve'] ?: null;
        $email = $_POST['email'] ?: null;
        $date_livraison = $_POST['date_livraison'] ?: null;
        $demande_par = $_POST['demande_par'] ?: null;
        $statut_paiement = $_POST['statut_paiement'];
        $note = $_POST['note'] ?: null;
        $texte_email = $_POST['texte_email'] ?: null;
        
        // Gérer l'upload de fichier
        $fichier = null;
        if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/paiements/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
            $fichier = uniqid('paiement_') . '.' . $file_extension;
            move_uploaded_file($_FILES['fichier']['tmp_name'], $upload_dir . $fichier);
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO paiements (
                chantier_id, nom_projet, numero_projet, type_projet,
                montant_demande, a_paracheve, email, date_livraison,
                demande_par, statut_paiement, fichier, note, texte_email
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $chantier_id, $nom_projet, $numero_projet, $type_projet,
            $montant_demande, $a_paracheve, $email, $date_livraison,
            $demande_par, $statut_paiement, $fichier, $note, $texte_email
        ]);
        
        $paiement_id = $pdo->lastInsertId();
        
        // Déclencher l'automatisation email
        include_once 'mailer_engine.php';
        $paiement_data = [
            'id' => $paiement_id,
            'nom_projet' => $nom_projet,
            'numero_projet' => $numero_projet,
            'montant_demande' => $montant_demande,
            'email' => $email,
            'texte_email' => $texte_email,
            'statut_paiement' => $statut_paiement
        ];
        
        triggerAutomation('paiement', $paiement_id, 'changement_statut', $paiement_data);
        
        $_SESSION['success'] = "Paiement créé et email envoyé avec succès !";
        
    } elseif ($action === 'update') {
        // Mettre à jour un paiement existant
        $id = $_POST['id'];
        $chantier_id = $_POST['chantier_id'] ?: null;
        $nom_projet = $_POST['nom_projet'];
        $numero_projet = $_POST['numero_projet'] ?: null;
        $type_projet = $_POST['type_projet'] ?: null;
        $montant_demande = $_POST['montant_demande'];
        $a_paracheve = $_POST['a_paracheve'] ?: null;
        $email = $_POST['email'] ?: null;
        $date_livraison = $_POST['date_livraison'] ?: null;
        $demande_par = $_POST['demande_par'] ?: null;
        $statut_paiement = $_POST['statut_paiement'];
        $note = $_POST['note'] ?: null;
        $texte_email = $_POST['texte_email'] ?: null;
        
        // Récupérer l'ancien statut pour savoir si on doit déclencher une automatisation
        $stmt = $pdo->prepare("SELECT statut_paiement FROM paiements WHERE id = ?");
        $stmt->execute([$id]);
        $old_statut = $stmt->fetchColumn();
        
        // Gérer l'upload de fichier
        $fichier_update = "";
        if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/paiements/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
            $fichier = uniqid('paiement_') . '.' . $file_extension;
            move_uploaded_file($_FILES['fichier']['tmp_name'], $upload_dir . $fichier);
            $fichier_update = ", fichier = ?";
        }
        
        $sql = "
            UPDATE paiements SET
                chantier_id = ?, nom_projet = ?, numero_projet = ?, type_projet = ?,
                montant_demande = ?, a_paracheve = ?, email = ?, date_livraison = ?,
                demande_par = ?, statut_paiement = ?, note = ?, texte_email = ?
                $fichier_update
            WHERE id = ?
        ";
        
        $params = [
            $chantier_id, $nom_projet, $numero_projet, $type_projet,
            $montant_demande, $a_paracheve, $email, $date_livraison,
            $demande_par, $statut_paiement, $note, $texte_email
        ];
        
        if ($fichier_update) {
            $params[] = $fichier;
        }
        $params[] = $id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Déclencher l'automatisation si le statut a changé
        if ($old_statut !== $statut_paiement) {
            include_once 'mailer_engine.php';
            $paiement_data = [
                'id' => $id,
                'nom_projet' => $nom_projet,
                'numero_projet' => $numero_projet,
                'montant_demande' => $montant_demande,
                'email' => $email,
                'texte_email' => $texte_email,
                'statut_paiement' => $statut_paiement
            ];
            
            triggerAutomation('paiement', $id, 'changement_statut', $paiement_data);
        }
        
        $_SESSION['success'] = "Paiement mis à jour avec succès !";
        
    } elseif ($action === 'delete') {
        // Supprimer un paiement
        $id = $_POST['id'];
        
        // Supprimer le fichier associé si existe
        $stmt = $pdo->prepare("SELECT fichier FROM paiements WHERE id = ?");
        $stmt->execute([$id]);
        $fichier = $stmt->fetchColumn();
        
        if ($fichier && file_exists('uploads/paiements/' . $fichier)) {
            unlink('uploads/paiements/' . $fichier);
        }
        
        $stmt = $pdo->prepare("DELETE FROM paiements WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Paiement supprimé avec succès !";
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = "Erreur : " . $e->getMessage();
    error_log("Erreur paiement: " . $e->getMessage());
}

header('Location: paiements_admin.php');
exit;
?>
