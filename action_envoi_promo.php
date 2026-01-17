<?php
session_start();
require 'db.php';
require 'mailer_engine.php'; // IMPORTANT: Charger le mailer engine

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'count') {
        // Compter les destinataires selon les filtres
        $statuts = $_POST['statuts'] ?? [];
        $sources = $_POST['sources'] ?? [];
        $date_debut = $_POST['date_debut'] ?? null;
        $date_fin = $_POST['date_fin'] ?? null;
        $unique_emails = $_POST['unique_emails'] ?? '1';
        
        $sql = "SELECT " . ($unique_emails === '1' ? 'DISTINCT ' : '') . "
                    nom_complet as nom, 
                    email, 
                    telephone 
                FROM soumissions 
                WHERE 1=1";
        
        $params = [];
        
        // Filtre par statut
        if (!empty($statuts)) {
            $placeholders = str_repeat('?,', count($statuts) - 1) . '?';
            $sql .= " AND statut_admin IN ($placeholders)";
            $params = array_merge($params, $statuts);
        }
        
        // Filtre par source
        if (!empty($sources)) {
            $placeholders = str_repeat('?,', count($sources) - 1) . '?';
            $sql .= " AND source_connaissance IN ($placeholders)";
            $params = array_merge($params, $sources);
        }
        
        // Filtre par date
        if ($date_debut) {
            $sql .= " AND date_soumission >= ?";
            $params[] = $date_debut;
        }
        
        if ($date_fin) {
            $sql .= " AND date_soumission <= ?";
            $params[] = $date_fin . ' 23:59:59';
        }
        
        // Exclure les emails invalides
        $sql .= " AND email IS NOT NULL AND email != '' AND email LIKE '%@%'";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'count' => count($clients),
            'emails' => $clients
        ]);
        
    } elseif ($action === 'send') {
        // Envoyer un email
        $template_id = $_POST['template_id'];
        $destinataire_email = $_POST['email'];
        $destinataire_nom = $_POST['nom'] ?? '';
        $telephone = $_POST['telephone'] ?? '';
        
        // Récupérer le template
        $stmt = $pdo->prepare("SELECT * FROM email_templates_promo WHERE id = ? AND actif = 1");
        $stmt->execute([$template_id]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            echo json_encode(['success' => false, 'message' => 'Template non trouvé']);
            exit;
        }
        
        // Remplacer les variables
        $sujet = $template['sujet'];
        $corps = $template['corps'];
        
        $variables = [
            '{nom}' => $destinataire_nom,
            '{email}' => $destinataire_email,
            '{telephone}' => $telephone,
            '{date}' => date('d/m/Y')
        ];
        
        foreach ($variables as $key => $value) {
            $sujet = str_replace($key, $value, $sujet);
            $corps = str_replace($key, $value, $corps);
        }
        
        // *** CORRECTION: Utiliser la fonction sendMailSMTP du mailer_engine ***
        try {
            // Vérifier que l'email est valide
            if (!filter_var($destinataire_email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Email invalide: " . $destinataire_email);
            }
            
            // Envoyer l'email en utilisant la fonction du mailer_engine
            $result = sendMailSMTP($destinataire_email, $sujet, $corps);
            
            if (!$result) {
                throw new Exception("Échec de l'envoi de l'email");
            }
            
            // Logger l'envoi réussi
            $stmt_log = $pdo->prepare("
                INSERT INTO email_promo_logs 
                (template_id, destinataire_email, destinataire_nom, sujet, statut, envoye_par)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt_log->execute([
                $template_id,
                $destinataire_email,
                $destinataire_nom,
                $sujet,
                'envoye',
                $_SESSION['user_email']
            ]);
            
            // Mettre à jour les stats
            $stmt_stats = $pdo->prepare("
                INSERT INTO email_promo_stats (template_id, total_envoyes, total_erreurs, derniere_campagne)
                VALUES (?, 1, 0, NOW())
                ON DUPLICATE KEY UPDATE 
                    total_envoyes = total_envoyes + 1,
                    derniere_campagne = NOW()
            ");
            $stmt_stats->execute([$template_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Email envoyé avec succès'
            ]);
            
        } catch (Exception $e) {
            // Logger l'erreur avec plus de détails
            $error_message = $e->getMessage();
            
            $stmt_log = $pdo->prepare("
                INSERT INTO email_promo_logs 
                (template_id, destinataire_email, destinataire_nom, sujet, statut, message_erreur, envoye_par)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt_log->execute([
                $template_id,
                $destinataire_email,
                $destinataire_nom,
                $sujet,
                'erreur',
                $error_message,
                $_SESSION['user_email']
            ]);
            
            // Mettre à jour les stats
            $stmt_stats = $pdo->prepare("
                INSERT INTO email_promo_stats (template_id, total_envoyes, total_erreurs, derniere_campagne)
                VALUES (?, 0, 1, NOW())
                ON DUPLICATE KEY UPDATE 
                    total_erreurs = total_erreurs + 1,
                    derniere_campagne = NOW()
            ");
            $stmt_stats->execute([$template_id]);
            
            // Retourner l'erreur détaillée pour debugging
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de l\'envoi',
                'error_details' => $error_message,
                'email' => $destinataire_email
            ]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur système: ' . $e->getMessage()
    ]);
}
?>