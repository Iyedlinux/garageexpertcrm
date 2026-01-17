<?php
session_start();
require_once 'db.php';

// Vérifier la session
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit;
}

// Récupérer le template
$template_id = $_GET['id'] ?? null;
if (!$template_id) {
    die("ID du template manquant");
}

$stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
$stmt->execute([$template_id]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$template) {
    die("Template non trouvé");
}

// Variables de test pour l'aperçu
$variables_test = [
    'nom' => 'Jean Dupont',
    'email' => 'jean.dupont@example.com',
    'telephone' => '514-123-4567',
    'link' => '#',
    'date' => date('d/m/Y'),
    'modele' => 'Garage Double 24x24',
    'dimensions' => '24 pieds x 24 pieds',
    'adresse_projet' => 'Montréal, QC'
];

// Remplacer les variables dans le sujet et le corps
$sujet = $template['sujet'];
$corps = $template['corps'];

foreach ($variables_test as $var => $valeur) {
    $sujet = str_replace('{{' . $var . '}}', $valeur, $sujet);
    $corps = str_replace('{{' . $var . '}}', $valeur, $corps);
}

// Template HTML complet avec header et footer Garage Expert
$header = "
<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #eee; border-radius: 8px; overflow: hidden;'>
    <div style='background-color: #D32F2F; padding: 20px; text-align: center;'>
        <h1 style='color: white; margin: 0;'>Garage Expert</h1>
    </div>
    <div style='padding: 20px; color: #333;'>";

$footer = "
    <br><p>Cordialement,<br><strong>L'équipe Garage Expert</strong></p>
    </div>
    <div style='background-color: #f9f9f9; padding: 10px; text-align: center; font-size: 12px; color: #888;'>
        &copy; " . date('Y') . " Garage Expert. Tous droits réservés.
    </div>
</div>";

$email_complet = $header . $corps . $footer;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aperçu - <?= htmlspecialchars($template['nom']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .preview-container {
            max-width: 900px;
            margin: 0 auto;
        }

        .preview-header {
            background: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .preview-header h1 {
            font-size: 20px;
            color: #1f2937;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-close {
            background: #EF4444;
            color: white;
        }

        .btn-close:hover {
            background: #DC2626;
        }

        .email-info {
            background: #FEF3C7;
            padding: 15px;
            border-left: 4px solid #F59E0B;
            margin-bottom: 20px;
        }

        .email-info p {
            margin: 5px 0;
            font-size: 14px;
        }

        .email-info strong {
            color: #92400E;
        }

        .subject-bar {
            background: white;
            padding: 15px 20px;
            border-bottom: 2px solid #e5e7eb;
        }

        .subject-bar strong {
            color: #6B7280;
            font-size: 12px;
            text-transform: uppercase;
        }

        .subject-bar div {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
            margin-top: 5px;
        }

        .email-preview {
            background: white;
            padding: 30px;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .variables-used {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .variables-used h3 {
            color: #1f2937;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .variable-item {
            background: #F3F4F6;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            font-size: 13px;
        }

        .variable-name {
            font-family: 'Courier New', monospace;
            color: #4F46E5;
            font-weight: 600;
        }

        .variable-value {
            color: #6B7280;
        }

        .info-box {
            background: #DBEAFE;
            border: 1px solid #3B82F6;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }

        .info-box p {
            color: #1E40AF;
            font-size: 14px;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="preview-container">
        <div class="preview-header">
            <h1>📧 Aperçu du Template: <?= htmlspecialchars($template['nom']) ?></h1>
            <button onclick="window.close()" class="btn btn-close">Fermer</button>
        </div>

        <div class="email-info">
            <p><strong>⚠️ APERÇU DE TEST</strong></p>
            <p>Les variables affichées ci-dessous sont des exemples. Lors de l'envoi réel, elles seront remplacées par les vraies valeurs du client.</p>
        </div>

        <div class="subject-bar">
            <strong>Sujet de l'email</strong>
            <div><?= htmlspecialchars($sujet) ?></div>
        </div>

        <div class="email-preview">
            <?= $email_complet ?>
        </div>

        <div class="variables-used">
            <h3>🔖 Variables utilisées dans cet aperçu</h3>
            <?php foreach ($variables_test as $var => $valeur): ?>
            <div class="variable-item">
                <span class="variable-name">{{<?= $var ?>}}</span>
                <span class="variable-value"><?= htmlspecialchars($valeur) ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="info-box">
            <p>💡 <strong>Astuce:</strong> Modifiez le template dans l'éditeur pour voir les changements en temps réel. Rafraîchissez cette page pour voir les modifications.</p>
        </div>
    </div>
</body>
</html>
