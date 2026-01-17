<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

try {
    $commandes = $pdo->query("
        SELECT c.*, f.nom as fournisseur_nom,
        COUNT(d.id) as nb_articles,
        SUM(d.quantite_commandee) as total_quantite
        FROM inventaire_commandes c
        LEFT JOIN fournisseurs f ON c.fournisseur_id = f.id
        LEFT JOIN inventaire_commandes_details d ON c.id = d.commande_id
        GROUP BY c.id
        ORDER BY c.date_creation DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $fournisseurs = $pdo->query("SELECT id, nom, email FROM fournisseurs WHERE actif = 1 ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    
    $stats = [
        'total' => count($commandes),
        'en_cours' => count(array_filter($commandes, fn($c) => !in_array($c['statut'], ['Reçue', 'Annulée']))),
        'recues' => count(array_filter($commandes, fn($c) => $c['statut'] == 'Reçue'))
    ];
    
} catch (Exception $e) {
    $commandes = [];
    $fournisseurs = [];
    $stats = ['total' => 0, 'en_cours' => 0, 'recues' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Commandes Inventaire | Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#D32F2F;--success:#10B981;--warning:#F59E0B;--info:#3B82F6}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#f5f5f5;padding:20px}
        .container{max-width:1600px;margin:0 auto}
        .btn-back{display:inline-flex;align-items:center;gap:10px;padding:10px 20px;background:#f5f5f5;color:#333;text-decoration:none;border-radius:8px;margin-bottom:20px;transition:0.3s}
        .btn-back:hover{background:#e0e0e0}
        .header{background:white;padding:30px;border-radius:12px;margin-bottom:30px;box-shadow:0 2px 4px rgba(0,0,0,0.1);display:flex;justify-content:space-between;align-items:center}
        .header h1{color:var(--primary);font-size:28px;display:flex;align-items:center;gap:15px}
        .btn{padding:12px 24px;border:none;border-radius:8px;cursor:pointer;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:10px;transition:0.3s}
        .btn-primary{background:var(--primary);color:white}
        .btn-primary:hover{background:#b71c1c;transform:translateY(-2px)}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px}
        .stat-card{background:white;padding:20px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1);text-align:center}
        .stat-value{font-size:36px;font-weight:700;margin-bottom:5px}
        .stat-label{font-size:14px;color:#666}
        .table-container{background:white;border-radius:12px;overflow-x:auto;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        table{width:100%;border-collapse:collapse;min-width:1000px}
        thead{background:#f8f9fa}
        th{text-align:left;padding:15px;font-weight:600;font-size:12px;text-transform:uppercase}
        td{padding:15px;border-bottom:1px solid #f0f0f0;font-size:14px}
        tr:hover{background:#f8f9fa}
        .badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;display:inline-block}
        .badge-success{background:#d4edda;color:#155724}
        .badge-warning{background:#fff3cd;color:#856404}
        .badge-info{background:#d1ecf1;color:#0c5460}
        .badge-danger{background:#f8d7da;color:#721c24}
        .action-btn{width:32px;height:32px;border-radius:6px;border:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:0.2s;margin-right:5px}
        .btn-view{background:#e3f2fd;color:#1976d2}
        .btn-view:hover{background:#1976d2;color:white}
        .empty{text-align:center;padding:60px;color:#999}
        .empty i{font-size:64px;margin-bottom:20px}
    </style>
</head>
<body>
    <div class="container">
        <a href="inventaire.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour à l'Inventaire</a>
        
        <div class="header">
            <h1><i class="fas fa-shopping-cart"></i> Commandes Fournisseurs</h1>
            <button class="btn btn-primary" onclick="alert('Fonctionnalité en développement')">
                <i class="fas fa-plus"></i> Nouvelle Commande
            </button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value" style="color:var(--primary)"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Commandes</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--warning)"><?= $stats['en_cours'] ?></div>
                <div class="stat-label">En Cours</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--success)"><?= $stats['recues'] ?></div>
                <div class="stat-label">Reçues</div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>N° Commande</th>
                        <th>Fournisseur</th>
                        <th>Date Commande</th>
                        <th>Réception Prévue</th>
                        <th>Articles</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($commandes)): ?>
                        <tr><td colspan="8"><div class="empty"><i class="fas fa-shopping-cart"></i><h3>Aucune commande</h3><p>Créez votre première commande fournisseur</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach($commandes as $cmd): ?>
                        <tr>
                            <td><strong>#<?= $cmd['numero_commande'] ?: $cmd['id'] ?></strong></td>
                            <td><?= htmlspecialchars($cmd['fournisseur_nom'] ?: 'Sans fournisseur') ?></td>
                            <td><?= $cmd['date_commande'] ? date('d/m/Y', strtotime($cmd['date_commande'])) : '—' ?></td>
                            <td><?= $cmd['date_reception_prevue'] ? date('d/m/Y', strtotime($cmd['date_reception_prevue'])) : '—' ?></td>
                            <td><?= $cmd['nb_articles'] ?> article(s)</td>
                            <td><?= $cmd['montant_total'] ? number_format($cmd['montant_total'], 2) . ' $' : '—' ?></td>
                            <td>
                                <?php 
                                $badge_class = 'badge-info';
                                if ($cmd['statut'] == 'Reçue') $badge_class = 'badge-success';
                                elseif ($cmd['statut'] == 'Annulée') $badge_class = 'badge-danger';
                                elseif ($cmd['statut'] == 'En transit') $badge_class = 'badge-warning';
                                ?>
                                <span class="badge <?= $badge_class ?>"><?= $cmd['statut'] ?></span>
                            </td>
                            <td>
                                <button class="action-btn btn-view" onclick="alert('Détails commande #<?= $cmd['id'] ?>')" title="Voir">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
