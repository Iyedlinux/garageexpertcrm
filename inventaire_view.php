<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: inventaire.php'); exit; }

try {
    $stmt = $pdo->prepare("
        SELECT i.*, c.nom as categorie_nom, c.couleur as categorie_couleur, f.nom as fournisseur_nom
        FROM inventaire i 
        LEFT JOIN inventaire_categories c ON i.categorie_id = c.id
        LEFT JOIN fournisseurs f ON i.fournisseur_id = f.id
        WHERE i.id = ?
    ");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) die("Article non trouvé");
    
    // Mouvements récents
    $stmt = $pdo->prepare("
        SELECT * FROM inventaire_mouvements 
        WHERE inventaire_id = ? 
        ORDER BY date_mouvement DESC 
        LIMIT 20
    ");
    $stmt->execute([$id]);
    $mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Alertes actives
    $stmt = $pdo->prepare("
        SELECT * FROM inventaire_alertes 
        WHERE inventaire_id = ? AND lue = 0 
        ORDER BY date_creation DESC
    ");
    $stmt->execute([$id]);
    $alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die("Erreur: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($item['nom']) ?> | Inventaire</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#D32F2F;--success:#10B981;--warning:#F59E0B;--danger:#EF4444}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#f5f5f5;padding:20px}
        .container{max-width:1200px;margin:0 auto}
        .btn-back{display:inline-flex;align-items:center;gap:10px;padding:10px 20px;background:#f5f5f5;color:#333;text-decoration:none;border-radius:8px;margin-bottom:20px;transition:0.3s}
        .btn-back:hover{background:#e0e0e0}
        .header{background:white;padding:30px;border-radius:12px;margin-bottom:20px;box-shadow:0 2px 8px rgba(0,0,0,0.1);display:flex;justify-content:space-between;align-items:center}
        .header h1{color:var(--primary);font-size:28px;display:flex;align-items:center;gap:15px}
        .actions{display:flex;gap:10px}
        .btn{padding:10px 20px;border:none;border-radius:8px;cursor:pointer;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:0.3s}
        .btn-primary{background:var(--primary);color:white}
        .btn-success{background:var(--success);color:white}
        .btn-warning{background:var(--warning);color:white}
        .btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,0.2)}
        .grid{display:grid;grid-template-columns:2fr 1fr;gap:20px}
        .card{background:white;padding:30px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.1)}
        .section-title{font-size:18px;font-weight:700;margin-bottom:20px;padding-bottom:10px;border-bottom:2px solid #e0e0e0;display:flex;align-items:center;gap:10px}
        .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px 30px}
        .info-item{padding:12px 0;border-bottom:1px dashed #e0e0e0}
        .info-label{font-size:13px;color:#666;margin-bottom:4px}
        .info-value{font-size:16px;font-weight:600;color:#333}
        .badge{padding:6px 12px;border-radius:20px;font-size:13px;font-weight:600;display:inline-block}
        .badge-success{background:#d4edda;color:#155724}
        .badge-warning{background:#fff3cd;color:#856404}
        .badge-danger{background:#f8d7da;color:#721c24}
        .badge-info{background:#d1ecf1;color:#0c5460}
        .stat-card{text-align:center;padding:20px;background:#f8f9fa;border-radius:8px;margin-bottom:15px}
        .stat-value{font-size:32px;font-weight:700;color:var(--primary)}
        .stat-label{font-size:14px;color:#666;margin-top:5px}
        .timeline{position:relative;padding-left:30px}
        .timeline-item{margin-bottom:20px;position:relative}
        .timeline-item:before{content:'';position:absolute;left:-30px;top:5px;width:12px;height:12px;background:var(--primary);border-radius:50%}
        .timeline-item:after{content:'';position:absolute;left:-25px;top:17px;width:2px;height:calc(100% + 5px);background:#e0e0e0}
        .timeline-item:last-child:after{display:none}
        .timeline-date{font-size:12px;color:#999;margin-bottom:4px}
        .timeline-content{font-size:14px;color:#333}
        .alert-item{padding:15px;border-radius:8px;margin-bottom:10px;display:flex;align-items:start;gap:12px}
        .alert-item.warning{background:#fff3cd;border-left:4px solid var(--warning)}
        .alert-item.critical{background:#f8d7da;border-left:4px solid var(--danger)}
        .empty{text-align:center;padding:40px;color:#999}
        .empty i{font-size:48px;margin-bottom:15px}
    </style>
</head>
<body>
    <div class="container">
        <a href="inventaire.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour à l'Inventaire</a>
        
        <div class="header">
            <h1>
                <i class="fas fa-box"></i>
                <?= htmlspecialchars($item['nom']) ?>
            </h1>
            <div class="actions">
                <button class="btn btn-success" onclick="openMouvementModal()">
                    <i class="fas fa-exchange-alt"></i> Mouvement
                </button>
                <a href="inventaire_form.php?id=<?= $id ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Modifier
                </a>
            </div>
        </div>
        
        <div class="grid">
            <div>
                <div class="card">
                    <div class="section-title"><i class="fas fa-info-circle"></i> Informations</div>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Catégorie</div>
                            <div class="info-value">
                                <span class="badge" style="background:<?= $item['categorie_couleur'] ?>22;color:<?= $item['categorie_couleur'] ?>">
                                    <?= htmlspecialchars($item['categorie_nom']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Référence</div>
                            <div class="info-value"><?= $item['reference'] ?: '—' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Type</div>
                            <div class="info-value"><?= $item['type'] ?: '—' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Marque</div>
                            <div class="info-value"><?= $item['marque'] ?: '—' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Modèle</div>
                            <div class="info-value"><?= $item['modele'] ?: '—' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Couleur</div>
                            <div class="info-value"><?= $item['couleur'] ?: '—' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Fournisseur</div>
                            <div class="info-value"><?= $item['fournisseur_nom'] ?: '—' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Emplacement</div>
                            <div class="info-value"><?= $item['emplacement'] ?: '—' ?></div>
                        </div>
                        
                        <?php if ($item['bdle_ouvert'] || $item['bdle_plein']): ?>
                        <div class="info-item">
                            <div class="info-label">Bundles Ouverts</div>
                            <div class="info-value"><?= $item['bdle_ouvert'] ?: '0' ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Bundles Pleins</div>
                            <div class="info-value"><?= $item['bdle_plein'] ?: '0' ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($item['description']): ?>
                    <div style="margin-top:20px;padding-top:20px;border-top:2px solid #e0e0e0">
                        <div class="info-label">Description</div>
                        <div style="margin-top:8px;color:#333"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($item['notes']): ?>
                    <div style="margin-top:20px;padding-top:20px;border-top:2px solid #e0e0e0">
                        <div class="info-label">Notes</div>
                        <div style="margin-top:8px;color:#333"><?= nl2br(htmlspecialchars($item['notes'])) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="card" style="margin-top:20px">
                    <div class="section-title"><i class="fas fa-history"></i> Mouvements Récents</div>
                    
                    <?php if (empty($mouvements)): ?>
                        <div class="empty">
                            <i class="fas fa-exchange-alt"></i>
                            <p>Aucun mouvement enregistré</p>
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach($mouvements as $m): ?>
                            <div class="timeline-item">
                                <div class="timeline-date"><?= date('d/m/Y H:i', strtotime($m['date_mouvement'])) ?></div>
                                <div class="timeline-content">
                                    <strong><?= $m['type_mouvement'] ?></strong> : <?= $m['quantite'] ?> <?= $item['unite'] ?>
                                    <br><small style="color:#666"><?= $m['quantite_avant'] ?> → <?= $m['quantite_apres'] ?> <?= $item['unite'] ?></small>
                                    <?php if ($m['motif']): ?>
                                    <br><small style="color:#999"><?= htmlspecialchars($m['motif']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div>
                <div class="stat-card">
                    <div class="stat-value"><?= $item['quantite'] ?></div>
                    <div class="stat-label"><?= $item['unite'] ?> en stock</div>
                </div>
                
                <?php if ($item['prix_unitaire']): ?>
                <div class="stat-card">
                    <div class="stat-value" style="font-size:24px"><?= number_format($item['prix_unitaire'], 2) ?> $</div>
                    <div class="stat-label">Prix unitaire</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-value" style="font-size:24px"><?= number_format($item['quantite'] * $item['prix_unitaire'], 2) ?> $</div>
                    <div class="stat-label">Valeur totale</div>
                </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="section-title"><i class="fas fa-chart-line"></i> Statut</div>
                    
                    <?php 
                    $badge_class = 'badge-info';
                    if ($item['statut'] === 'En stock') $badge_class = 'badge-success';
                    elseif ($item['statut'] === 'Stock bas') $badge_class = 'badge-warning';
                    elseif ($item['statut'] === 'Rupture') $badge_class = 'badge-danger';
                    ?>
                    <div style="text-align:center;margin-bottom:20px">
                        <span class="badge <?= $badge_class ?>" style="font-size:16px;padding:10px 20px"><?= $item['statut'] ?></span>
                    </div>
                    
                    <?php if ($item['quantite_min']): ?>
                    <div class="info-item">
                        <div class="info-label">Seuil Minimum</div>
                        <div class="info-value"><?= $item['quantite_min'] ?> <?= $item['unite'] ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($item['quantite_max']): ?>
                    <div class="info-item">
                        <div class="info-label">Stock Maximum</div>
                        <div class="info-value"><?= $item['quantite_max'] ?> <?= $item['unite'] ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($item['date_maj']): ?>
                    <div class="info-item">
                        <div class="info-label">Dernière MAJ</div>
                        <div class="info-value"><?= date('d/m/Y', strtotime($item['date_maj'])) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($alertes)): ?>
                <div class="card" style="margin-top:20px">
                    <div class="section-title"><i class="fas fa-bell"></i> Alertes Actives</div>
                    
                    <?php foreach($alertes as $alerte): ?>
                    <div class="alert-item <?= $alerte['niveau'] == 'Critique' ? 'critical' : 'warning' ?>">
                        <i class="fas fa-exclamation-triangle" style="color:<?= $alerte['niveau'] == 'Critique' ? 'var(--danger)' : 'var(--warning)' ?>"></i>
                        <div>
                            <strong><?= $alerte['type_alerte'] ?></strong>
                            <div style="font-size:13px;color:#666;margin-top:4px"><?= htmlspecialchars($alerte['message']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function openMouvementModal() {
            const type = prompt('Type de mouvement:\n1 = Entrée\n2 = Sortie\n3 = Ajustement');
            if (!type) return;
            
            const types = {1: 'Entrée', 2: 'Sortie', 3: 'Ajustement'};
            const typeMouvement = types[type];
            if (!typeMouvement) {
                alert('Type invalide');
                return;
            }
            
            const quantite = prompt('Quantité:');
            if (!quantite) return;
            
            const motif = prompt('Motif (optionnel):') || '';
            
            fetch('action_inventaire_COMPLET.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=mouvement&inventaire_id=<?= $id ?>&type_mouvement=' + typeMouvement + '&quantite=' + quantite + '&motif=' + encodeURIComponent(motif)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Mouvement enregistré! Nouvelle quantité: ' + data.nouvelle_quantite);
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>
