<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// Récupérer les données
$projets = $pdo->query("SELECT * FROM usine_murs ORDER BY date_modification DESC")->fetchAll(PDO::FETCH_ASSOC);
$statuts = $pdo->query("SELECT * FROM statuts_workflow WHERE tableau = 'usine_murs' AND actif = 1 ORDER BY ordre")->fetchAll(PDO::FETCH_ASSOC);
$stats = [
    'total' => count($projets),
    'en_cours' => count(array_filter($projets, fn($p) => strpos(strtolower($p['status']), 'cours') !== false)),
    'termines' => count(array_filter($projets, fn($p) => strpos(strtolower($p['status']), 'termin') !== false)),
    'hold' => count(array_filter($projets, fn($p) => $p['hold'] == 1))
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Usine Murs | Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#D32F2F;--success:#10B981;--warning:#F59E0B}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#f5f5f5;padding:20px}
        .container{max-width:1600px;margin:0 auto}
        .page-header{background:white;padding:30px;border-radius:12px;margin-bottom:30px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .page-header h1{color:var(--primary);font-size:28px;display:flex;align-items:center;gap:15px;margin-bottom:10px}
        .btn-back{display:inline-flex;align-items:center;gap:10px;padding:10px 20px;background:#f5f5f5;color:#333;text-decoration:none;border-radius:8px;margin-bottom:20px}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px}
        .stat-card{background:white;padding:20px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .stat-card .value{font-size:32px;font-weight:700;color:var(--primary)}
        .actions-bar{display:flex;justify-content:space-between;margin-bottom:20px;gap:15px}
        .search-box{position:relative;flex:1;max-width:400px}
        .search-box input{width:100%;padding:12px 40px 12px 15px;border:1px solid #ddd;border-radius:8px}
        .btn{padding:12px 24px;border-radius:8px;border:none;cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:10px}
        .btn-primary{background:var(--primary);color:white}
        .table-container{background:white;border-radius:12px;overflow-x:auto;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        table{width:100%;border-collapse:collapse;min-width:1200px}
        thead{background:#f8f9fa}
        th{text-align:left;padding:15px;font-weight:600;font-size:12px;text-transform:uppercase}
        td{padding:15px;border-bottom:1px solid #f0f0f0}
        tr:hover{background:#f8f9fa}
        .badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600}
        .badge-warning{background:#fff3cd;color:#856404}
        .action-btns{display:flex;gap:5px}
        .action-btn{width:32px;height:32px;border-radius:6px;border:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
        .btn-view{background:#e3f2fd;color:#1976d2}
        .btn-edit{background:#fff3e0;color:#f57c00}
        .btn-delete{background:#ffebee;color:#c62828}
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour</a>
        <div class="page-header">
            <h1><i class="fas fa-industry"></i> Usine Murs</h1>
            <p>Gestion de la production des murs</p>
        </div>
        <div class="stats-grid">
            <div class="stat-card"><h3>Total</h3><div class="value"><?= $stats['total'] ?></div></div>
            <div class="stat-card"><h3>En Cours</h3><div class="value"><?= $stats['en_cours'] ?></div></div>
            <div class="stat-card"><h3>Terminés</h3><div class="value"><?= $stats['termines'] ?></div></div>
            <div class="stat-card"><h3>Hold</h3><div class="value"><?= $stats['hold'] ?></div></div>
        </div>
        <div class="actions-bar">
            <div class="search-box"><input type="text" id="search" placeholder="Rechercher..."></div>
            <button class="btn btn-primary" onclick="window.location='usine_murs_form.php'"><i class="fas fa-plus"></i> Nouveau</button>
        </div>
        <div class="table-container">
            <table>
                <thead><tr><th>Projet</th><th>Client</th><th>Status</th><th>Contrat</th><th>Plans</th><th>Hold</th><th>Prévu</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($projets as $p): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['nom_projet']) ?></strong></td>
                        <td><?= htmlspecialchars($p['client_nom'] ?? '—') ?></td>
                        <td><?= $p['status'] ?></td>
                        <td><?= $p['contrat'] ?></td>
                        <td><?= $p['plans'] ?></td>
                        <td><?= $p['hold'] ? '<span class="badge badge-warning">HOLD</span>' : '—' ?></td>
                        <td><?= $p['prevu_le'] ? date('d/m/Y', strtotime($p['prevu_le'])) : '—' ?></td>
                        <td><div class="action-btns">
                            <button class="action-btn btn-view" onclick="location='usine_murs_view.php?id=<?= $p['id'] ?>'"><i class="fas fa-eye"></i></button>
                            <button class="action-btn btn-edit" onclick="location='usine_murs_form.php?id=<?= $p['id'] ?>'"><i class="fas fa-edit"></i></button>
                            <button class="action-btn btn-delete" onclick="deleteProjet(<?= $p['id'] ?>)"><i class="fas fa-trash"></i></button>
                        </div></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        document.getElementById('search').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
        function deleteProjet(id) {
            if(!confirm('Supprimer?')) return;
            fetch('action_usine_murs.php', {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action=delete&id='+id
            }).then(r=>r.json()).then(d=>{if(d.success) location.reload();});
        }
    </script>
</body>
</html>
