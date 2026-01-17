<?php
/**
 * CALLBACK SUIVI - Gestion des réponses aux rappels
 * 
 * Ce fichier gère les clics sur les boutons de statut dans les emails de rappel
 * 
 * URL Format: callback_suivi.php?token=XXXXX&statut=En+réflexion
 */

require 'db.php';
require 'mailer_engine.php';

// Fonction de logging
function log_callback($message) {
    $log_file = 'logs/callback.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND);
}

// Récupération des paramètres
$token = $_GET['token'] ?? '';
$nouveau_statut = $_GET['statut'] ?? '';

// Validation basique
if (empty($token) || empty($nouveau_statut)) {
    die("Paramètres invalides");
}

// Sanitize
$token = htmlspecialchars($token);
$nouveau_statut = htmlspecialchars(urldecode($nouveau_statut));

try {
    // Vérifier le token
    $stmt = $pdo->prepare("
        SELECT r.*, s.id as soumission_id, s.nom_complet, s.email, s.email_supplementaire, s.statut_suivi
        FROM rappels_suivi r
        INNER JOIN soumissions s ON r.soumission_id = s.id
        WHERE r.token = ? AND r.statut = 'envoyé' AND r.expiration > NOW()
    ");
    $stmt->execute([$token]);
    $rappel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$rappel) {
        log_callback("Token invalide ou expiré: $token");
        header('Location: erreur.php?msg=lien_invalide');
        exit;
    }

    $soumission_id = $rappel['soumission_id'];
    $ancien_statut = $rappel['statut_suivi'];
    $nom_client = $rappel['nom_complet'];
    $email = $rappel['email'];
    $email_supp = $rappel['email_supplementaire'];

    // Vérifier si le statut est valide
    $stmt_statut = $pdo->prepare("SELECT id FROM statuts_suivi WHERE nom_statut = ? AND actif = 1");
    $stmt_statut->execute([$nouveau_statut]);
    if (!$stmt_statut->fetch()) {
        log_callback("Statut invalide: $nouveau_statut");
        die("Statut invalide");
    }

    // Mettre à jour le statut de la soumission
    $stmt_update = $pdo->prepare("UPDATE soumissions SET statut_suivi = ? WHERE id = ?");
    $stmt_update->execute([$nouveau_statut, $soumission_id]);

    // Enregistrer dans l'historique
    $stmt_historique = $pdo->prepare("
        INSERT INTO historique_suivi 
        (soumission_id, ancien_statut, nouveau_statut, commentaire, email_envoye, utilisateur)
        VALUES (?, ?, ?, ?, 0, 'Client via email')
    ");
    $stmt_historique->execute([
        $soumission_id,
        $ancien_statut,
        $nouveau_statut,
        "Changement de statut via rappel email (Token: $token)"
    ]);

    // Invalider le token (usage unique)
    $stmt_invalidate = $pdo->prepare("
        UPDATE rappels_suivi 
        SET statut = 'utilisé', 
            ip_reponse = ?, 
            date_reponse = NOW() 
        WHERE id = ?
    ");
    $stmt_invalidate->execute([
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $rappel['id']
    ]);

    log_callback("Callback réussi - Soumission #$soumission_id : $ancien_statut → $nouveau_statut");

    // Chercher le template email pour ce statut
    $stmt_template = $pdo->prepare("
        SELECT * FROM templates_email_suivi 
        WHERE statut_suivi = ? AND actif = 1 
        LIMIT 1
    ");
    $stmt_template->execute([$nouveau_statut]);
    $template = $stmt_template->fetch(PDO::FETCH_ASSOC);

    // Envoyer l'email de confirmation si template trouvé
    if ($template) {
        // Préparer les variables pour le template
        $variables = [
            '{nom_client}' => $nom_client,
            '{numero_soumission}' => 'SOU-' . str_pad($soumission_id, 6, '0', STR_PAD_LEFT),
            '{nouveau_statut}' => $nouveau_statut,
            '{date}' => date('d/m/Y'),
        ];

        // Remplacer les variables dans le sujet et le corps
        $sujet = str_replace(array_keys($variables), array_values($variables), $template['sujet']);
        $corps_html = str_replace(array_keys($variables), array_values($variables), $template['corps_html']);

        // Envoyer l'email
        $destinataires = [$email];
        if (!empty($email_supp) && filter_var($email_supp, FILTER_VALIDATE_EMAIL)) {
            $destinataires[] = $email_supp;
        }

        $mailer = new MailerEngine();
        $result = $mailer->envoyerEmail(
            $destinataires,
            $sujet,
            $corps_html
        );

        if ($result['success']) {
            // Mettre à jour l'historique pour indiquer que l'email a été envoyé
            $stmt_update_hist = $pdo->prepare("
                UPDATE historique_suivi 
                SET email_envoye = 1 
                WHERE soumission_id = ? 
                ORDER BY date_changement DESC 
                LIMIT 1
            ");
            $stmt_update_hist->execute([$soumission_id]);

            log_callback("Email de confirmation envoyé pour soumission #$soumission_id");
        } else {
            log_callback("ERREUR envoi email pour soumission #$soumission_id: " . $result['error']);
        }
    }

    // Redirection vers page de confirmation
    $pdo = null;
    
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Merci - Garage Expert</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                background: white;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                padding: 60px 40px;
                max-width: 600px;
                text-align: center;
            }
            .icon-success {
                width: 100px;
                height: 100px;
                background: #10B981;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 30px;
                animation: scaleIn 0.5s ease-out;
            }
            .icon-success i {
                color: white;
                font-size: 50px;
            }
            @keyframes scaleIn {
                0% { transform: scale(0); }
                50% { transform: scale(1.1); }
                100% { transform: scale(1); }
            }
            h1 {
                color: #1F2937;
                font-size: 32px;
                margin-bottom: 20px;
            }
            .status-badge {
                display: inline-block;
                background: #F3F4F6;
                color: #374151;
                padding: 12px 24px;
                border-radius: 30px;
                font-weight: 600;
                margin: 20px 0;
                font-size: 18px;
            }
            p {
                color: #6B7280;
                font-size: 16px;
                line-height: 1.6;
                margin-bottom: 15px;
            }
            .info-box {
                background: #F9FAFB;
                border-left: 4px solid #3B82F6;
                padding: 20px;
                margin: 30px 0;
                text-align: left;
                border-radius: 8px;
            }
            .info-box h3 {
                color: #1F2937;
                font-size: 18px;
                margin-bottom: 10px;
            }
            .info-box ul {
                list-style: none;
                padding-left: 0;
            }
            .info-box li {
                padding: 8px 0;
                color: #4B5563;
            }
            .info-box li i {
                color: #10B981;
                margin-right: 10px;
            }
            .btn {
                display: inline-block;
                background: #D32F2F;
                color: white;
                padding: 15px 40px;
                border-radius: 10px;
                text-decoration: none;
                font-weight: 600;
                margin-top: 20px;
                transition: all 0.3s;
            }
            .btn:hover {
                background: #B71C1C;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="icon-success">
                <i class="fas fa-check"></i>
            </div>
            
            <h1>Merci pour votre réponse!</h1>
            
            <p>Le statut de votre projet a été mis à jour avec succès.</p>
            
            <div class="status-badge">
                <i class="fas fa-tag"></i> <?= htmlspecialchars($nouveau_statut) ?>
            </div>
            
            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Prochaines étapes</h3>
                <ul>
                    <li><i class="fas fa-check-circle"></i> Votre soumission a été mise à jour</li>
                    <li><i class="fas fa-envelope"></i> Vous recevrez un email de confirmation</li>
                    <li><i class="fas fa-phone"></i> Notre équipe vous contactera sous peu</li>
                </ul>
            </div>
            
            <p style="margin-top: 30px;">
                <strong>Besoin d'aide ?</strong><br>
                N'hésitez pas à nous contacter pour toute question.
            </p>
            
            <a href="mailto:info@garageexpert.com" class="btn">
                <i class="fas fa-envelope"></i> Nous Contacter
            </a>
        </div>
    </body>
    </html>
    <?php

} catch (Exception $e) {
    log_callback("ERREUR: " . $e->getMessage());
    header('Location: erreur.php?msg=erreur_systeme');
    exit;
}
?>
