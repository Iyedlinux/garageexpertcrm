<?php
// approuver_plans.php - Permet au client d'approuver les plans ou d'ajouter des commentaires
session_start();
require 'db.php';
require 'mailer_engine.php';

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

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'approuver') {
        // Approuver les plans
        $stmt = $pdo->prepare("UPDATE chantiers SET statut_plan = 'Approuvé' WHERE id = ?");
        $stmt->execute([$chantier_id]);
        
        // Envoyer notification à l'admin
        mail("info@garageexpert.ca", 
             "Plans approuvés - " . $chantier['num_contrat'], 
             "Le client " . $chantier['nom_complet'] . " a approuvé les plans pour le contrat " . $chantier['num_contrat'],
             "From: Garage CRM");
        
        $message = "Merci ! Vos plans ont été approuvés.";
        $success = true;
        
    } elseif ($action == 'commentaires') {
        // Ajouter des commentaires pour modifications
        $commentaires = $_POST['commentaires'];
        
        $stmt = $pdo->prepare("UPDATE chantiers SET statut_plan = 'En cour de modification', documents_manquants_plans = ? WHERE id = ?");
        $stmt->execute([$commentaires, $chantier_id]);
        
        // Envoyer notification à l'admin
        mail("info@garageexpert.ca", 
             "Modifications demandées - " . $chantier['num_contrat'], 
             "Le client " . $chantier['nom_complet'] . " demande des modifications:\n\n" . $commentaires,
             "From: Garage CRM");
        
        $message = "Vos commentaires ont été transmis à notre dessinatrice. Vous recevrez les plans modifiés sous peu.";
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approbation des plans</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 50px auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }
        h1 {
            font-size: 32px;
            color: #1F2937;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #6B7280;
            margin-bottom: 30px;
        }
        .info-box {
            background: #F3F4F6;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .info-box p {
            margin: 5px 0;
            color: #374151;
        }
        .plans-section {
            background: #EFF6FF;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #3B82F6;
            margin-bottom: 30px;
        }
        .plans-section h3 {
            color: #1E40AF;
            margin-bottom: 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #E5E7EB;
            border-radius: 8px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            resize: vertical;
        }
        textarea:focus {
            outline: none;
            border-color: #3B82F6;
        }
        .btn-container {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 15px 30px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .btn-approve {
            background: #10B981;
            color: white;
        }
        .btn-modify {
            background: #F59E0B;
            color: white;
        }
        .btn-back {
            background: #6B7280;
            color: white;
        }
        .success-message {
            background: #D1FAE5;
            color: #065F46;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #10B981;
            margin-bottom: 20px;
        }
    </style>
    <script>
        function showCommentsForm() {
            document.getElementById('commentsForm').style.display = 'block';
            document.getElementById('approveBtn').style.display = 'none';
        }
        
        function hideCommentsForm() {
            document.getElementById('commentsForm').style.display = 'none';
            document.getElementById('approveBtn').style.display = 'inline-block';
        }
    </script>
</head>
<body>
    <div class="container">
        <?php if (isset($success)): ?>
        <div class="success-message">
            <strong>✅ <?= htmlspecialchars($message) ?></strong>
        </div>
        <a href="mon_garage.php?token=<?= urlencode($token) ?>" class="btn btn-back">Retour à mon projet</a>
        <?php else: ?>
        
        <h1>📐 Approbation des plans</h1>
        <p class="subtitle">Contrat: <?= htmlspecialchars($chantier['num_contrat']) ?></p>
        
        <div class="info-box">
            <p><strong>Client:</strong> <?= htmlspecialchars($chantier['nom_complet']) ?></p>
            <p><strong>Type de projet:</strong> <?= htmlspecialchars($chantier['type_projet']) ?></p>
            <p><strong>Statut actuel des plans:</strong> <?= htmlspecialchars($chantier['statut_plan']) ?></p>
        </div>
        
        <div class="plans-section">
            <h3>Vos plans sont prêts !</h3>
            <p>Veuillez consulter attentivement les plans ci-joints. Vous pouvez soit les approuver directement, soit demander des modifications.</p>
            <?php if ($chantier['plans_fichier']): ?>
            <p style="margin-top: 15px;">
                <a href="uploads/<?= htmlspecialchars($chantier['plans_fichier']) ?>" target="_blank" 
                   style="color: #1E40AF; text-decoration: underline;">
                    📄 Télécharger les plans
                </a>
            </p>
            <?php endif; ?>
        </div>
        
        <div class="btn-container" id="mainButtons">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="approuver">
                <button type="submit" class="btn btn-approve" id="approveBtn">
                    ✅ Approuver les plans
                </button>
            </form>
            
            <button type="button" class="btn btn-modify" onclick="showCommentsForm()">
                ✏️ Demander des modifications
            </button>
        </div>
        
        <form method="POST" id="commentsForm" style="display: none; margin-top: 20px;">
            <input type="hidden" name="action" value="commentaires">
            <div class="form-group">
                <label for="commentaires">Décrivez les modifications souhaitées :</label>
                <textarea name="commentaires" id="commentaires" rows="6" required 
                          placeholder="Exemple: Augmenter la largeur de la porte principale, ajouter une fenêtre sur le côté gauche, etc."></textarea>
            </div>
            <div class="btn-container">
                <button type="submit" class="btn btn-modify">
                    📤 Envoyer mes commentaires
                </button>
                <button type="button" class="btn btn-back" onclick="hideCommentsForm()">
                    Annuler
                </button>
            </div>
        </form>
        
        <?php endif; ?>
    </div>
</body>
</html>
