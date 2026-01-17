<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// Récupérer les données
$categorie_filter = $_GET['cat'] ?? 'all';

try {
    // Catégories
    $categories = $pdo->query("SELECT * FROM inventaire_categories WHERE actif = 1 ORDER BY ordre")->fetchAll(PDO::FETCH_ASSOC);
    
    // Items inventaire
    if ($categorie_filter === 'all') {
        $items = $pdo->query("
            SELECT i.*, c.nom as categorie_nom, c.couleur as categorie_couleur 
            FROM inventaire i 
            LEFT JOIN inventaire_categories c ON i.categorie_id = c.id 
            ORDER BY c.ordre, i.nom
        ")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("
            SELECT i.*, c.nom as categorie_nom, c.couleur as categorie_couleur 
            FROM inventaire i 
            LEFT JOIN inventaire_categories c ON i.categorie_id = c.id 
            WHERE i.categorie_id = ?
            ORDER BY i.nom
        ");
        $stmt->execute([$categorie_filter]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Statistiques
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'En stock' THEN 1 ELSE 0 END) as en_stock,
            SUM(CASE WHEN statut = 'Stock bas' THEN 1 ELSE 0 END) as stock_bas,
            SUM(CASE WHEN statut = 'Rupture' THEN 1 ELSE 0 END) as rupture,
            SUM(quantite * COALESCE(prix_unitaire, 0)) as valeur_totale
        FROM inventaire
    ")->fetch(PDO::FETCH_ASSOC);
    
    // Alertes non lues
    $alertes_count = $pdo->query("SELECT COUNT(*) FROM inventaire_alertes WHERE lue = 0")->fetchColumn();
    
} catch (Exception $e) {
    $error = $e->getMessage();
    $categories = [];
    $items = [];
    $stats = ['total' => 0, 'en_stock' => 0, 'stock_bas' => 0, 'rupture' => 0, 'valeur_totale' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inventaire | Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#D32F2F;--success:#10B981;--warning:#F59E0B;--danger:#EF4444}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#f5f5f5;padding:20px}
        .container{max-width:1800px;margin:0 auto}
        .page-header{background:white;padding:30px;border-radius:12px;margin-bottom:30px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .page-header h1{color:var(--primary);font-size:28px;display:flex;align-items:center;gap:15px;margin-bottom:10px}
        .btn-back{display:inline-flex;align-items:center;gap:10px;padding:10px 20px;background:#f5f5f5;color:#333;text-decoration:none;border-radius:8px;margin-bottom:20px;transition:0.3s}
        .btn-back:hover{background:#e0e0e0}
        .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px}
        .stat-card{background:white;padding:20px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .stat-card .value{font-size:32px;font-weight:700;color:var(--primary)}
        .stat-card h3{font-size:14px;color:#666;margin-bottom:8px}
        .categories-tabs{display:flex;gap:10px;margin-bottom:30px;flex-wrap:wrap;background:white;padding:20px;border-radius:12px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .cat-tab{padding:12px 24px;border-radius:8px;border:2px solid #e0e0e0;background:white;cursor:pointer;font-weight:600;transition:0.3s;display:flex;align-items:center;gap:10px}
        .cat-tab:hover{transform:translateY(-2px);box-shadow:0 4px 8px rgba(0,0,0,0.1)}
        .cat-tab.active{border-color:var(--primary);background:var(--primary);color:white}
        .actions-bar{display:flex;justify-content:space-between;margin-bottom:20px;gap:15px;flex-wrap:wrap}
        .search-box{position:relative;flex:1;max-width:400px}
        .search-box input{width:100%;padding:12px 40px 12px 15px;border:1px solid #ddd;border-radius:8px}
        .search-box i{position:absolute;right:15px;top:50%;transform:translateY(-50%);color:#999}
        .btn{padding:12px 24px;border-radius:8px;border:none;cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:10px;text-decoration:none;transition:0.3s}
        .btn-primary{background:var(--primary);color:white}
        .btn-primary:hover{background:#b71c1c;transform:translateY(-2px)}
        .btn-success{background:var(--success);color:white}
        .btn-warning{background:var(--warning);color:white}
        .table-container{background:white;border-radius:12px;overflow-x:auto;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        table{width:100%;border-collapse:collapse;min-width:1200px}
        thead{background:#f8f9fa}
        th{text-align:left;padding:15px;font-weight:600;font-size:12px;text-transform:uppercase}
        td{padding:15px;border-bottom:1px solid #f0f0f0;font-size:14px}
        tr:hover{background:#f8f9fa}
        .badge{padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;display:inline-block}
        .badge-success{background:#d4edda;color:#155724}
        .badge-warning{background:#fff3cd;color:#856404}
        .badge-danger{background:#f8d7da;color:#721c24}
        .badge-info{background:#d1ecf1;color:#0c5460}
        .action-btns{display:flex;gap:5px}
        .action-btn{width:32px;height:32px;border-radius:6px;border:none;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:0.2s}
        .btn-view{background:#e3f2fd;color:#1976d2}
        .btn-view:hover{background:#1976d2;color:white}
        .btn-edit{background:#fff3e0;color:#f57c00}
        .btn-edit:hover{background:#f57c00;color:white}
        .btn-delete{background:#ffebee;color:#c62828}
        .btn-delete:hover{background:#c62828;color:white}
        .empty-state{text-align:center;padding:60px;color:#999}
        .empty-state i{font-size:64px;margin-bottom:20px}
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
        
        <div class="page-header">
            <h1><i class="fas fa-boxes-stacked"></i> Gestion de l'Inventaire</h1>
            <p>Gérez votre stock de matériaux et produits</p>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Articles</h3>
                <div class="value"><?= $stats['total'] ?></div>
            </div>
            <div class="stat-card">
                <h3>En Stock</h3>
                <div class="value" style="color:var(--success)"><?= $stats['en_stock'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Stock Bas</h3>
                <div class="value" style="color:var(--warning)"><?= $stats['stock_bas'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Ruptures</h3>
                <div class="value" style="color:var(--danger)"><?= $stats['rupture'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Valeur Totale</h3>
                <div class="value" style="font-size:24px"><?= number_format($stats['valeur_totale'], 2) ?> $</div>
            </div>
        </div>

        <!-- Catégories -->
        <div class="categories-tabs">
            <a href="?cat=all" class="cat-tab <?= $categorie_filter === 'all' ? 'active' : '' ?>">
                <i class="fas fa-th"></i> Tout
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="?cat=<?= $cat['id'] ?>" class="cat-tab <?= $categorie_filter == $cat['id'] ? 'active' : '' ?>" style="<?= $categorie_filter == $cat['id'] ? 'border-color: ' . $cat['couleur'] . '; background: ' . $cat['couleur'] : '' ?>">
                <i class="fas fa-<?= $cat['icone'] ?>"></i> <?= htmlspecialchars($cat['nom']) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Actions -->
        <div class="actions-bar">
            <div class="search-box">
                <input type="text" id="search" placeholder="Rechercher un article...">
                <i class="fas fa-search"></i>
            </div>
            <div style="display:flex;gap:10px">
                <?php if ($alertes_count > 0): ?>
                <button class="btn btn-warning" onclick="location='inventaire_alertes.php'">
                    <i class="fas fa-bell"></i> Alertes (<?= $alertes_count ?>)
                </button>
                <?php endif; ?>
                <button class="btn btn-success" onclick="location='inventaire_commandes.php'">
                    <i class="fas fa-shopping-cart"></i> Commandes
                </button>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Ajouter un Article
                </button>
            </div>
        </div>

        <!-- Tableau -->
        <div class="table-container">
            <table id="inventaireTable">
                <thead>
                    <tr>
                        <th>Article</th>
                        <th>Catégorie</th>
                        <th>Type/Marque</th>
                        <th>Modèle</th>
                        <th>Couleur</th>
                        <th>Quantité</th>
                        <th>Statut</th>
                        <th>Prix Unit.</th>
                        <th>Valeur</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr><td colspan="10"><div class="empty-state"><i class="fas fa-box-open"></i><h3>Aucun article</h3><p>Ajoutez votre premier article d'inventaire</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach($items as $item): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($item['nom']) ?></strong></td>
                            <td><span class="badge" style="background:<?= $item['categorie_couleur'] ?>22;color:<?= $item['categorie_couleur'] ?>"><?= htmlspecialchars($item['categorie_nom']) ?></span></td>
                            <td><?= $item['type'] ? htmlspecialchars($item['type']) . ($item['marque'] ? ' / ' . $item['marque'] : '') : '—' ?></td>
                            <td><?= $item['modele'] ? htmlspecialchars($item['modele']) : '—' ?></td>
                            <td><?= $item['couleur'] ? htmlspecialchars($item['couleur']) : '—' ?></td>
                            <td><strong><?= $item['quantite'] ?></strong> <?= $item['unite'] ?></td>
                            <td>
                                <?php 
                                $badge_class = 'badge-info';
                                if ($item['statut'] === 'En stock') $badge_class = 'badge-success';
                                elseif ($item['statut'] === 'Stock bas') $badge_class = 'badge-warning';
                                elseif ($item['statut'] === 'Rupture') $badge_class = 'badge-danger';
                                ?>
                                <span class="badge <?= $badge_class ?>"><?= $item['statut'] ?></span>
                            </td>
                            <td><?= $item['prix_unitaire'] ? number_format($item['prix_unitaire'], 2) . ' $' : '—' ?></td>
                            <td><?= $item['prix_unitaire'] ? number_format($item['quantite'] * $item['prix_unitaire'], 2) . ' $' : '—' ?></td>
                            <td>
                                <div class="action-btns">
                                    <button class="action-btn btn-view" onclick="viewItem(<?= $item['id'] ?>)" title="Voir"><i class="fas fa-eye"></i></button>
                                    <button class="action-btn btn-edit" onclick="editItem(<?= $item['id'] ?>)" title="Modifier"><i class="fas fa-edit"></i></button>
                                    <button class="action-btn btn-delete" onclick="deleteItem(<?= $item['id'] ?>)" title="Supprimer"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.getElementById('search').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('#inventaireTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
        
        function openAddModal() {
            window.location = 'inventaire_form.php';
        }
        
        function viewItem(id) {
            window.location = 'inventaire_view.php?id=' + id;
        }
        
        function editItem(id) {
            window.location = 'inventaire_form.php?id=' + id;
        }
        
        function deleteItem(id) {
            if(!confirm('Supprimer cet article?')) return;
            fetch('action_inventaire.php', {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action=delete&id='+id
            }).then(r=>r.json()).then(d=>{
                if(d.success) location.reload();
                else alert('Erreur: ' + d.message);
            });
        }
    </script>
</body>
</html>
