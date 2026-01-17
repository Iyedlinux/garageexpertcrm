<?php
// confirmer_permis.php - Permet au client de confirmer qu'il a reçu son permis
require 'db.php';

$token = $_GET['token'] ?? '';
$chantier_id = $_GET['chantier'] ?? 0;

// Récupérer le chantier
$stmt = $pdo->prepare("
    SELECT c.*, s.nom_complet, s.email 
    FROM chantiers c
    LEFT JOIN soumissions s ON c.soumission_id = s.id
    WHERE c.id = ? AND MD5(CONCAT(c.id, c.email_client, 'secret_key')) = ?
");
$stmt->execute([$chantier_id, $token]);
$chantier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chantier) {
    die("Accès non autorisé");
}

$success = false;

// Traitement de la confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Mettre à jour le statut du permis
    $stmt = $pdo->prepare("UPDATE chantiers SET statut_permis = 'Par le client reçu' WHERE id = ?");
    $stmt->execute([$chantier_id]);
    
    // Envoyer notification à l'admin
    mail("info@garageexpert.ca", 
         "Permis reçu - " . $chantier['num_contrat'], 
         "Le client " . $chantier['nom_complet'] . " confirme avoir reçu son permis pour le contrat " . $chantier['num_contrat'],
         "From: Garage CRM");
    
    $success = true;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de permis</title>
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
            max-width: 600px;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            text-align: center;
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
            font-size: 16px;
            color: #6B7280;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .info-box {
            background: #F3F4F6;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: left;
        }
        .info-box p {
            margin: 5px 0;
            font-size: 14px;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            padding: 15px 40px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            border: none;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6B7280;
            margin-left: 10px;
        }
        .success-message {
            background: #D1FAE5;
            color: #065F46;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #10B981;
            margin-bottom: 20px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($success): ?>
            <div class="icon">✅</div>
            <h1>Confirmation enregistrée !</h1>
            <div class="success-message">
                <strong>Merci pour votre confirmation.</strong>
                <p style="margin-top: 10px;">Notre équipe a été notifiée et nous pourrons maintenant planifier la suite de votre projet.</p>
            </div>
            <a href="mon_garage.php?token=<?= urlencode($token) ?>" class="btn">
                Retour à mon projet
            </a>
        <?php else: ?>
            <div class="icon">📋</div>
            <h1>Confirmation de permis</h1>
            
            <div class="info-box">
                <p><strong>Contrat:</strong> <?= htmlspecialchars($chantier['num_contrat']) ?></p>
                <p><strong>Client:</strong> <?= htmlspecialchars($chantier['nom_complet']) ?></p>
                <p><strong>Statut actuel:</strong> <?= htmlspecialchars($chantier['statut_permis']) ?></p>
            </div>
            
            <p>Avez-vous reçu votre permis de construction de la municipalité ?</p>
            <p>Merci de confirmer dès que vous l'avez en main pour que nous puissions planifier le début des travaux.</p>
            
            <form method="POST">
                <button type="submit" class="btn">
                    ✅ Oui, j'ai reçu mon permis
                </button>
                <a href="mon_garage.php?token=<?= urlencode($token) ?>" class="btn btn-secondary">
                    Retour
                </a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
