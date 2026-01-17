<?php
// action_rdv.php - Gestion des rendez-vous avec notification de modification
session_start();
require 'db.php';
require 'mailer_engine.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'create') {
        // CRÉATION D'UN NOUVEAU RENDEZ-VOUS
        $sql = "INSERT INTO rendez_vous (
            nom_client, no_soumission, numero_dossier, email, telephone, 
            date_rencontre, heure_rencontre, type_rencontre, rdv_avec, 
            adresse, statut, notes, soumission_fichier
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['nom_client'],
            $_POST['no_soumission'] ?? null,
            $_POST['numero_dossier'] ?? null,
            $_POST['email'],
            $_POST['telephone'],
            $_POST['date_rencontre'],
            $_POST['heure_rencontre'],
            $_POST['type_rencontre'],
            $_POST['rdv_avec'],
            $_POST['adresse'] ?? null,
            $_POST['statut'],
            $_POST['notes'] ?? null,
            $_POST['soumission_fichier'] ?? null
        ]);
        
        // Envoyer email de confirmation au client
        $data_email = [
            'nom' => $_POST['nom_client'],
            'date' => $_POST['date_rencontre'],
            'heure' => $_POST['heure_rencontre'],
            'type' => $_POST['type_rencontre'],
            'avec' => $_POST['rdv_avec'],
            'adresse' => $_POST['adresse'] ?? ''
        ];
        
        sendAutomatedEmail($_POST['email'], 'confirmation_rdv', $data_email);
        
        $_SESSION['message'] = "✅ Rendez-vous créé avec succès!";
        
    } elseif ($action == 'update') {
        // MODIFICATION D'UN RENDEZ-VOUS
        $id = $_POST['id'];
        
        // Récupérer les anciennes données pour comparaison
        $stmt = $pdo->prepare("SELECT * FROM rendez_vous WHERE id = ?");
        $stmt->execute([$id]);
        $oldData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Mise à jour
        $sql = "UPDATE rendez_vous SET 
            nom_client=?, no_soumission=?, numero_dossier=?, email=?, telephone=?,
            date_rencontre=?, heure_rencontre=?, type_rencontre=?, rdv_avec=?,
            adresse=?, statut=?, notes=?, soumission_fichier=?
            WHERE id=?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['nom_client'],
            $_POST['no_soumission'] ?? null,
            $_POST['numero_dossier'] ?? null,
            $_POST['email'],
            $_POST['telephone'],
            $_POST['date_rencontre'],
            $_POST['heure_rencontre'],
            $_POST['type_rencontre'],
            $_POST['rdv_avec'],
            $_POST['adresse'] ?? null,
            $_POST['statut'],
            $_POST['notes'] ?? null,
            $_POST['soumission_fichier'] ?? null,
            $id
        ]);
        
        // VÉRIFIER SI LA DATE OU L'HEURE A ÉTÉ MODIFIÉE
        $date_modifiee = ($oldData['date_rencontre'] != $_POST['date_rencontre']);
        $heure_modifiee = ($oldData['heure_rencontre'] != $_POST['heure_rencontre']);
        
        // OU si le statut est "Modifié"
        $statut_modifie = ($_POST['statut'] == 'Modifié');
        
        if (($date_modifiee || $heure_modifiee || $statut_modifie)) {
            // Envoyer email de notification au client
            $data_email = [
                'nom' => $_POST['nom_client'],
                'ancienne_date' => $oldData['date_rencontre'],
                'ancienne_heure' => $oldData['heure_rencontre'],
                'nouvelle_date' => $_POST['date_rencontre'],
                'nouvelle_heure' => $_POST['heure_rencontre'],
                'type' => $_POST['type_rencontre'],
                'avec' => $_POST['rdv_avec'],
                'adresse' => $_POST['adresse'] ?? ''
            ];
            
            sendAutomatedEmail($_POST['email'], 'rdv_modifie', $data_email);
        }
        
        $_SESSION['message'] = "✅ Rendez-vous modifié avec succès!";
    }
    
    header('Location: rendez_vous_admin.php');
    exit;
}
?>
