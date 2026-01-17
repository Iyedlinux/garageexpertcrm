<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

try {
    // Alertes actives
    $alertes = $pdo->query("
        SELECT a.*, i.nom as article, i.quantite, i.unite, c.nom as categorie, c.couleur
        FROM inventaire_alertes a
        JOIN inventaire i ON a.inventaire_id = i.id
        JOIN inventaire_categories c ON i.categorie_id = c.id
        WHERE a.lue = 0
        ORDER BY 
            FIELD(a.niveau, 'Critique', 'Avertissement', 'Info'),
            a.date_creation DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Stats
    $stats = [
        'critique' => count(array_filter($alertes, fn($a) => $a['niveau'] == 'Critique')),
        'avertissement' => count(array_filter($alertes, fn($a) => $a['niveau'] == 'Avertissement')),
        'info' => count(array_filter($alertes, fn($a) => $a['niveau'] == 'Info'))
    ];
    
} catch (Exception $e) {
    $alertes = [];
    $stats = ['critique' => 0, 'avertissement' => 0, 'info' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Alertes Inventaire | Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#D32F2F;--success:#10B981;--warning:#F59E0B;--danger:#EF4444;--info:#3B82F6}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#f5f5f5;padding:20px}
        .container{max-width:1400px;margin:0 auto}
        .btn-back{display:inline-flex;align-items:center;gap:10px;padding:10px 20px;background:#f5f5f5;color:#333;text-decoration:none;border-radius:8px;margin-bottom:20px;transition:0.3s}
        .btn-back:hover{background:#e0e0e0}
        .header{background:white;padding:30px;border-radius:12px;margin-bottom:30px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .header h1{color:var(--primary);font-size:28px;margin-bottom:10px;display:flex;align-items:center;gap:15px}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px}
        .stat-card{background:white;padding:20px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1);text-align:center}
        .stat-value{font-size:36px;font-weight:700;margin-bottom:5px}
        .stat-label{font-size:14px;color:#666}
        .alert-list{display:grid;gap:15px}
        .alert-item{background:white;padding:25px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1);border-left:5px solid;display:flex;gap:20px;align-items:start;transition:0.3s}
        .alert-item:hover{transform:translateY(-2px);box-shadow:0 4px 8px rgba(0,0,0,0.15)}
        .alert-item.critique{border-left-color:var(--danger)}
        .alert-item.avertissement{border-left-color:var(--warning)}
        .alert-item.info{border-left-color:var(--info)}
        .alert-icon{width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0}
        .alert-icon.critique{background:#fee2e2;color:var(--danger)}
        .alert-icon.avertissement{background:#fef3c7;color:var(--warning)}
        .alert-icon.info{background:#dbeafe;color:var(--info)}
        .alert-content{flex:1}
        .alert-header{display:flex;justify-content:space-between;align-items:start;margin-bottom:10px}
        .alert-type{font-size:18px;font-weight:700;color:#333}
        .alert-date{font-size:12px;color:#999}
        .alert-message{font-size:15px;color:#666;margin-bottom:12px}
        .alert-details{display:flex;gap:20px;font-size:13px;color:#999}
        .alert-actions{display:flex;gap:10px}
        .btn{padding:8px 16px;border:none;border-radius:6px;cursor:pointer;font-weight:600;font-size:13px;transition:0.3s;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
        .btn-primary{background:var(--primary);color:white}
        .btn-success{background:var(--success);color:white}
        .btn:hover{transform:translateY(-1px);box-shadow:0 2px 8px rgba(0,0,0,0.2)}
        .empty{text-align:center;padding:60px;background:white;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .empty i{font-size:64px;color:#ddd;margin-bottom:20px}
        .empty h3{color:#999;margin-bottom:10px}
        .badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;display:inline-block}
    </style>
</head>
<body>
    <div class="container">
        <a href="inventaire.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour à l'Inventaire</a>
        
        <div class="header">
            <h1><i class="fas fa-bell"></i> Alertes Inventaire</h1>
            <p>Gérez les alertes de stock et notifications importantes</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value" style="color:var(--danger)"><?= $stats['critique'] ?></div>
                <div class="stat-label">Alertes Critiques</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--warning)"><?= $stats['avertissement'] ?></div>
                <div class="stat-label">Avertissements</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--info)"><?= $stats['info'] ?></div>
                <div class="stat-label">Informations</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color:var(--primary)"><?= count($alertes) ?></div>
                <div class="stat-label">Total Alertes</div>
            </div>
        </div>

        <?php if (empty($alertes)): ?>
            <div class="empty">
                <i class="fas fa-check-circle"></i>
                <h3>Aucune alerte active</h3>
                <p>Tous vos articles sont en bon état!</p>
            </div>
        <?php else: ?>
            <div class="alert-list">
                <?php foreach($alertes as $alerte): ?>
                <div class="alert-item <?= strtolower($alerte['niveau']) ?>">
                    <div class="alert-icon <?= strtolower($alerte['niveau']) ?>">
                        <?php if ($alerte['niveau'] == 'Critique'): ?>
                            <i class="fas fa-exclamation-circle"></i>
                        <?php elseif ($alerte['niveau'] == 'Avertissement'): ?>
                            <i class="fas fa-exclamation-triangle"></i>
                        <?php else: ?>
                            <i class="fas fa-info-circle"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div class="alert-content">
                        <div class="alert-header">
                            <div>
                                <div class="alert-type"><?= htmlspecialchars($alerte['type_alerte']) ?></div>
                                <span class="badge" style="background:<?= $alerte['couleur'] ?>22;color:<?= $alerte['couleur'] ?>">
                                    <?= htmlspecialchars($alerte['categorie']) ?>
                                </span>
                            </div>
                            <div class="alert-date"><?= date('d/m/Y H:i', strtotime($alerte['date_creation'])) ?></div>
                        </div>
                        
                        <div class="alert-message"><?= htmlspecialchars($alerte['message']) ?></div>
                        
                        <div class="alert-details">
                            <span><i class="fas fa-box"></i> <?= htmlspecialchars($alerte['article']) ?></span>
                            <span><i class="fas fa-chart-line"></i> <?= $alerte['quantite'] ?> <?= $alerte['unite'] ?></span>
                        </div>
                        
                        <div class="alert-actions" style="margin-top:15px">
                            <a href="inventaire_view.php?id=<?= $alerte['inventaire_id'] ?>" class="btn btn-primary">
                                <i class="fas fa-eye"></i> Voir l'Article
                            </a>
                            <button class="btn btn-success" onclick="markAsRead(<?= $alerte['id'] ?>)">
                                <i class="fas fa-check"></i> Marquer Lu
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align:center;margin-top:30px">
                <button class="btn btn-success" onclick="markAllAsRead()" style="padding:12px 24px;font-size:15px">
                    <i class="fas fa-check-double"></i> Marquer Toutes Comme Lues
                </button>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function markAsRead(id) {
            if (!confirm('Marquer cette alerte comme lue?')) return;
            
            fetch('action_inventaire_COMPLET.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=mark_alert_read&id=' + id
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
        
        function markAllAsRead() {
            if (!confirm('Marquer toutes les alertes comme lues?')) return;
            
            fetch('action_inventaire_COMPLET.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=mark_all_alerts_read'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>
