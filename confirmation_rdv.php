<?php $id = $_GET['id'] ?? 0; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f3f4f6; display: flex; height: 100vh; justify-content: center; align-items: center; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 12px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 400px; }
        h1 { color: #10B981; }
        .btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #1F2937; color: white; text-decoration: none; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>✅ Rendez-vous Confirmé</h1>
        <p>Votre demande a été enregistrée avec succès sous la référence <strong>#<?= htmlspecialchars($id) ?></strong>.</p>
        <p>Un courriel de confirmation vous a été envoyé.</p>
        <a href="index.php" class="btn">Retour</a>
    </div>
</body>
</html>