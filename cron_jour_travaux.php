<?php
// cron_jour_travaux.php
// À exécuter tous les jours à 7h00 du matin
// Commande CRON: 0 7 * * * /usr/bin/php /chemin/vers/cron_jour_travaux.php

require_once 'db.php';
require_once 'mailer_engine.php';

// Date d'aujourd'hui
$aujourd_hui = date('Y-m-d');

// Récupérer tous les chantiers dont les travaux commencent aujourd'hui
$sql = "SELECT c.*, s.nom_complet, s.email, s.telephone 
        FROM chantiers c
        LEFT JOIN soumissions s ON c.soumission_id = s.id
        WHERE c.periode_debut = ? 
        AND c.preference_notification = 'courriel'
        AND c.statut_global != 'Terminé'
        AND c.chef_equipe IS NOT NULL
        AND c.chef_equipe != ''";

$stmt = $pdo->prepare($sql);
$stmt->execute([$aujourd_hui]);
$chantiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$count = 0;

foreach ($chantiers as $chantier) {
    // Récupérer les infos du chef d'équipe
    $stmt_staff = $pdo->prepare("SELECT nom, telephone FROM staff WHERE nom = ? LIMIT 1");
    $stmt_staff->execute([$chantier['chef_equipe']]);
    $chef = $stmt_staff->fetch(PDO::FETCH_ASSOC);
    
    if (!$chef) {
        // Si pas trouvé dans la table staff, utiliser les valeurs par défaut
        $chef = [
            'nom' => $chantier['chef_equipe'],
            'telephone' => 'Veuillez contacter le bureau'
        ];
    }
    
    $data_email = [
        'nom' => $chantier['nom_complet'],
        'num_contrat' => $chantier['num_contrat'],
        'type_projet' => $chantier['type_projet'],
        'chef_equipe_nom' => $chef['nom'],
        'chef_equipe_telephone' => $chef['telephone'],
        'charge_projet_nom' => 'Emanuelle Lambert', // À paramétrer selon le chantier
        'charge_projet_telephone' => '514-XXX-XXXX' // À paramétrer
    ];
    
    // Envoyer l'email
    $result = sendAutomatedEmail($chantier['email'], 'jour_des_travaux', $data_email);
    
    if ($result) {
        $count++;
        
        // Log
        file_put_contents(
            'logs/cron_jour_travaux.log', 
            date('Y-m-d H:i:s') . " - Email envoyé à " . $chantier['email'] . " pour le chantier #" . $chantier['id'] . "\n",
            FILE_APPEND
        );
        
        // Marquer que l'email a été envoyé (optionnel, ajouter un champ dans la table)
        // $pdo->prepare("UPDATE chantiers SET email_jour_travaux_envoye = 1 WHERE id = ?")->execute([$chantier['id']]);
    }
}

// Log final
file_put_contents(
    'logs/cron_jour_travaux.log', 
    date('Y-m-d H:i:s') . " - CRON exécuté: $count emails envoyés\n",
    FILE_APPEND
);

echo "CRON jour des travaux: $count emails envoyés\n";
?>
