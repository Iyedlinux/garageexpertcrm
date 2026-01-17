<?php $msg = $_GET['msg'] ?? 'Une erreur est survenue.'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Erreur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #FEE2E2; display: flex; height: 100vh; justify-content: center; align-items: center; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 12px; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { color: #DC2626; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Oups !</h1>
        <p><?= htmlspecialchars($msg) ?></p>
        <br>
        <a href="javascript:history.back()">Retourner au formulaire</a>
    </div>
</body>
</html>