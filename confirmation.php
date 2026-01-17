<?php $id = $_GET['id'] ?? 0; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Soumission Reçue</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; display: flex; height: 100vh; justify-content: center; align-items: center; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 12px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-top: 5px solid #D32F2F; }
        h1 { color: #D32F2F; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Merci !</h1>
        <p>Nous avons bien reçu votre demande de soumission.</p>
        <p>Numéro de dossier : <strong>#<?= htmlspecialchars($id) ?></strong></p>
        <p>Nous vous contacterons sous peu (24h-48h).</p>
        <a href="index.php" style="color:#D32F2F;">Retour au site</a>
    </div>
</body>
</html>