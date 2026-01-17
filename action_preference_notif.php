<?php
// action_preference_notif.php - Gère le choix de préférence de notification du client
require 'db.php';

$token = $_GET['token'] ?? '';
$preference = $_GET['preference'] ?? '';

if (empty($token) || empty($preference)) {
    die("Paramètres invalides");
}

// Récupérer le chantier associé au token
$stmt = $pdo->prepare("
    SELECT id 
    FROM chantiers 
    WHERE MD5(CONCAT(id, email_client, 'Garage2024SecureKey!')) = ?
");
$stmt->execute([$token]);
$chantier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chantier) {
    die("Chantier introuvable");
}

// Mettre à jour la préférence
$preference_value = ($preference == 'courriel') ? 'courriel' : 'plateforme';

$stmt = $pdo->prepare("
    UPDATE chantiers 
    SET preference_notification = ? 
    WHERE id = ?
");
$stmt->execute([$preference_value, $chantier['id']]);

$message = ($preference == 'courriel') 
    ? "Vous recevrez vos notifications par courriel"  
    : "Vous suivrez votre projet uniquement sur la plateforme Mon Garage";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préférence enregistrée</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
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
            padding: 50px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 500px;
        }
        .icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        h1 {
            font-size: 28px;
            color: #1F2937;
            margin-bottom: 15px;
        }
        p {
            font-size: 18px;
            color: #6B7280;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">✅</div>
        <h1>Préférence enregistrée !</h1>
        <p><?= htmlspecialchars($message) ?></p>
        <a href="mon_garage.php?token=<?= urlencode($token) ?>" class="btn">
            Voir mon projet
        </a>
    </div>
</body>
</html>
