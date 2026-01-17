<?php
/**
 * cron_4_jours_avant.php - Notification 4 jours avant travaux
 * VERSION 3.0
 * 
 * À exécuter quotidiennement via cron:
 * 0 8 * * * php /chemin/vers/cron_4_jours_avant.php
 * 
 * MODIFICATION 3 du document:
 * - 4 jours avant, notification interne pour confirmer ou changer la date
 * - Notification pour demander le 2e paiement
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer_engine.php';

// Date dans 4 jours
$date_cible = date('Y-m-d', strtotime('+4 days'));

try {
    // Récupérer les chantiers qui commencent dans 4 jours et qui sont "Cédulé" (pas encore confirmés)
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COALESCE(c.nom_client, s.nom_complet) as client_nom,
               COALESCE(c.email_client, s.email) as client_email
        FROM chantiers c
        LEFT JOIN soumissions s ON c.soumission_id = s.id
        WHERE DATE(c.periode_debut) = ?
        AND c.statut_suivi IN ('Cédulé', 'Projets cédulés')
    ");
    $stmt->execute([$date_cible]);
    $chantiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;

    foreach ($chantiers as $chantier) {
        $nom_client = $chantier['client_nom'] ?? 'Client';
        $num_contrat = $chantier['num_contrat'] ?? 'N/A';
        $email_client = $chantier['client_email'] ?? '';
        $date_debut = date('d/m/Y', strtotime($chantier['periode_debut']));
        
        // Variables pour l'email
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'date_debut' => $date_debut
        ];
        
        // 1. Notification interne (admin)
        $message_admin = "
            <h2 style='color: #D32F2F;'>⏰ Rappel - Travaux dans 4 jours</h2>
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <p><strong>Contrat:</strong> $num_contrat</p>
                <p><strong>Client:</strong> $nom_client</p>
                <p><strong>Email:</strong> $email_client</p>
                <p><strong>Date début:</strong> $date_debut</p>
            </div>
            <p><strong>Actions requises:</strong></p>
            <ul>
                <li>✅ Confirmer la date avec le client OU</li>
                <li>📅 Modifier la date si nécessaire</li>
                <li>💰 S'assurer que le 2e paiement a été demandé</li>
            </ul>
        ";
        
        sendCustomEmail('info@garageexpert.ca', "⏰ Rappel 4 jours - Confirmer ou modifier - $num_contrat", $message_admin);
        
        // 2. Notification Mathias pour 2e paiement
        try {
            sendAutomatedEmail('mathias@garageexpert.ca', 'notif_4_jours_avant', $vars);
        } catch (Exception $e) {
            error_log("Erreur notif Mathias: " . $e->getMessage());
        }
        
        // 3. Log notification
        try {
            $pdo->prepare("
                INSERT INTO notifications_log (chantier_id, type_notification, message, date_creation, lu) 
                VALUES (?, '4_jours_avant', ?, NOW(), 0)
            ")->execute([
                $chantier['id'], 
                "Rappel 4 jours avant - Confirmer date et demander 2e paiement"
            ]);
        } catch (PDOException $e) {}
        
        $count++;
    }

    echo "✅ Cron exécuté: $count notification(s) envoyée(s) pour les travaux du $date_cible\n";
    
    // Log d'exécution
    file_put_contents(__DIR__ . '/logs/cron_4_jours.log', 
        date('Y-m-d H:i:s') . " - $count notifications pour $date_cible\n", 
        FILE_APPEND
    );

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    error_log("Erreur cron 4 jours: " . $e->getMessage());
}
?>
