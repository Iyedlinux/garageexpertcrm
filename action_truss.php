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
        // Créer une nouvelle soumission Truss
        $stmt = $pdo->prepare("
            INSERT INTO soumissions_truss (
                nom_projet, email, telephone, adresse_livraison, soumission_existante,
                type_batiment, batiment_autre, dimensions, excedant_toiture, excedant_autre,
                nombre_versants, versants_autre, type_fermes, type_fermes_detail, type_fermes_autre,
                pente_toiture, pente_autre, largeur_fascia, fascia_autre, livraison,
                pieces_jointes, autres_requetes, repondu_par, date_soumission, fichier_soumission,
                no_soumission, texte_email, statut, montant_soumission
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $_POST['nom_projet'], $_POST['email'], $_POST['telephone'] ?? null,
            $_POST['adresse_livraison'] ?? null, $_POST['soumission_existante'] ?? null,
            $_POST['type_batiment'], $_POST['batiment_autre'] ?? null,
            $_POST['dimensions'], $_POST['excedant_toiture'], $_POST['excedant_autre'] ?? null,
            $_POST['nombre_versants'], $_POST['versants_autre'] ?? null,
            $_POST['type_fermes'], $_POST['type_fermes_detail'], $_POST['type_fermes_autre'] ?? null,
            $_POST['pente_toiture'], $_POST['pente_autre'] ?? null,
            $_POST['largeur_fascia'], $_POST['fascia_autre'] ?? null,
            $_POST['livraison'], null, // pieces_jointes géré séparément
            $_POST['autres_requetes'] ?? null, $_POST['repondu_par'] ?? null,
            $_POST['date_soumission'] ?? null, null, // fichier_soumission géré séparément
            $_POST['no_soumission'] ?? null, $_POST['texte_email'] ?? null,
            $_POST['statut'], $_POST['montant_soumission'] ?? null
        ]);
        
        $soum_id = $pdo->lastInsertId();
        
        // Déclencher l'automatisation
        include_once 'mailer_engine.php';
        $soum_data = [
            'id' => $soum_id,
            'email' => $_POST['email'],
            'nom_client' => $_POST['nom_projet'],
            'statut' => $_POST['statut']
        ];
        triggerAutomation('soumission_truss', $soum_id, 'nouveau_record', $soum_data);
        
        $_SESSION['success'] = "Soumission Truss créée avec succès !";
        
    } elseif ($action === 'update') {
        // Mettre à jour une soumission Truss
        $id = $_POST['id'];
        
        // Récupérer l'ancien statut
        $stmt = $pdo->prepare("SELECT statut FROM soumissions_truss WHERE id = ?");
        $stmt->execute([$id]);
        $old_statut = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("
            UPDATE soumissions_truss SET
                nom_projet = ?, email = ?, telephone = ?, adresse_livraison = ?, soumission_existante = ?,
                type_batiment = ?, batiment_autre = ?, dimensions = ?, excedant_toiture = ?, excedant_autre = ?,
                nombre_versants = ?, versants_autre = ?, type_fermes = ?, type_fermes_detail = ?, type_fermes_autre = ?,
                pente_toiture = ?, pente_autre = ?, largeur_fascia = ?, fascia_autre = ?, livraison = ?,
                autres_requetes = ?, repondu_par = ?, date_soumission = ?, no_soumission = ?, texte_email = ?,
                statut = ?, montant_soumission = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['nom_projet'], $_POST['email'], $_POST['telephone'] ?? null,
            $_POST['adresse_livraison'] ?? null, $_POST['soumission_existante'] ?? null,
            $_POST['type_batiment'], $_POST['batiment_autre'] ?? null,
            $_POST['dimensions'], $_POST['excedant_toiture'], $_POST['excedant_autre'] ?? null,
            $_POST['nombre_versants'], $_POST['versants_autre'] ?? null,
            $_POST['type_fermes'], $_POST['type_fermes_detail'], $_POST['type_fermes_autre'] ?? null,
            $_POST['pente_toiture'], $_POST['pente_autre'] ?? null,
            $_POST['largeur_fascia'], $_POST['fascia_autre'] ?? null,
            $_POST['livraison'],
            $_POST['autres_requetes'] ?? null, $_POST['repondu_par'] ?? null,
            $_POST['date_soumission'] ?? null, $_POST['no_soumission'] ?? null,
            $_POST['texte_email'] ?? null, $_POST['statut'], $_POST['montant_soumission'] ?? null,
            $id
        ]);
        
        // Déclencher l'automatisation si le statut a changé
        if ($old_statut !== $_POST['statut']) {
            include_once 'mailer_engine.php';
            $soum_data = [
                'id' => $id,
                'email' => $_POST['email'],
                'nom_client' => $_POST['nom_projet'],
                'statut' => $_POST['statut']
            ];
            triggerAutomation('soumission_truss', $id, 'changement_statut', $soum_data);
        }
        
        $_SESSION['success'] = "Soumission Truss mise à jour avec succès !";
        
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM soumissions_truss WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Soumission Truss supprimée avec succès !";
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = "Erreur : " . $e->getMessage();
    error_log("Erreur Truss: " . $e->getMessage());
}

header('Location: soumissions_truss_admin.php');
exit;
?>
