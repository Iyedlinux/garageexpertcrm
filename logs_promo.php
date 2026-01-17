<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// Pagination
$page = $_GET['page'] ?? 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filtres
$filter_template = $_GET['template'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$filter_date = $_GET['date'] ?? '';

// Construction de la requête
$where = [];
$params = [];

if ($filter_template) {
    $where[] = "l.template_id = ?";
    $params[] = $filter_template;
}

if ($filter_statut) {
    $where[] = "l.statut = ?";
    $params[] = $filter_statut;
}

if ($filter_date) {
    $where[] = "DATE(l.date_envoi) = ?";
    $params[] = $filter_date;
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Récupérer les logs
try {
    $sql = "SELECT l.*, t.nom as template_nom 
            FROM email_promo_logs l
            LEFT JOIN email_templates_promo t ON l.template_id = t.id
            $where_clause
            ORDER BY l.date_envoi DESC
            LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compter le total
    $count_sql = "SELECT COUNT(*) FROM email_promo_logs l $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total = $count_stmt->fetchColumn();
    $total_pages = ceil($total / $limit);
    
    // Statistiques globales
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'envoye' THEN 1 ELSE 0 END) as envoyes,
            SUM(CASE WHEN statut = 'erreur' THEN 1 ELSE 0 END) as erreurs,
            COUNT(DISTINCT template_id) as templates_utilises
        FROM email_promo_logs
    ")->fetch(PDO::FETCH_ASSOC);
    
    // Templates disponibles
    $templates = $pdo->query("SELECT id, nom FROM email_templates_promo ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Erreur: " . $e->getMessage();
    $logs = [];
    $stats = ['total' => 0, 'envoyes' => 0, 'erreurs' => 0, 'templates_utilises' => 0];
    $templates = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs Emails Promotionnels | Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #D32F2F;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --info: #3B82F6;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #F3F4F6; color: #333; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        
        .page-header { 
            background: white; 
            padding: 30px; 
            border-radius: 12px; 
            margin-bottom: 30px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .page-header h1 { 
            margin: 0 0 10px 0; 
            color: var(--primary); 
            font-size: 28px; 
            display: flex; 
            align-items: center; 
            gap: 15px; 
        }
        
        .btn-back { 
            display: inline-flex; 
            align-items: center; 
            gap: 10px; 
            padding: 10px 20px; 
            background: #f5f5f5; 
            color: #333; 
            text-decoration: none; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            transition: 0.3s; 
        }
        .btn-back:hover { background: #e0e0e0; }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }
        
        .stat-card { 
            background: white; 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
            text-align: center;
        }
        
        .stat-card h3 { 
            margin: 0 0 10px 0; 
            color: #666; 
            font-size: 14px; 
            font-weight: 500; 
        }
        
        .stat-card .stat-value { 
            font-size: 36px; 
            font-weight: 700; 
            margin: 10px 0; 
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filters h3 {
            margin: 0 0 15px 0;
            color: #374151;
            font-size: 18px;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #374151;
            font-size: 14px;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #E5E7EB;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn-filter {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }
        
        .btn-filter:hover {
            background: #b71c1c;
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: #F9FAFB;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #E5E7EB;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #E5E7EB;
        }
        
        tbody tr:hover {
            background: #F9FAFB;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #D1FAE5;
            color: #065F46;
        }
        
        .badge-error {
            background: #FEE2E2;
            color: #991B1B;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 15px;
            background: white;
            border: 1px solid #E5E7EB;
            border-radius: 6px;
            text-decoration: none;
            color: #374151;
            transition: 0.3s;
        }
        
        .pagination a:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .pagination .active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9CA3AF;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .error-details {
            color: var(--danger);
            font-size: 13px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="emails_promo.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Retour aux templates
        </a>
        
        <div class="page-header">
            <h1>
                <i class="fas fa-history"></i>
                Logs d'Envois d'Emails
            </h1>
            <p style="margin: 10px 0 0 0; color: #666;">Historique complet de tous les envois promotionnels</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Envois</h3>
                <div class="stat-value" style="color: var(--info);"><?= number_format($stats['total']) ?></div>
            </div>
            <div class="stat-card">
                <h3>Envoyés avec Succès</h3>
                <div class="stat-value" style="color: var(--success);"><?= number_format($stats['envoyes']) ?></div>
            </div>
            <div class="stat-card">
                <h3>Erreurs</h3>
                <div class="stat-value" style="color: var(--danger);"><?= number_format($stats['erreurs']) ?></div>
            </div>
            <div class="stat-card">
                <h3>Taux de Succès</h3>
                <div class="stat-value" style="color: var(--success);">
                    <?= $stats['total'] > 0 ? round(($stats['envoyes'] / $stats['total']) * 100, 1) : 100 ?>%
                </div>
            </div>
        </div>
        
        <div class="filters">
            <h3><i class="fas fa-filter"></i> Filtres</h3>
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Template</label>
                        <select name="template">
                            <option value="">Tous les templates</option>
                            <?php foreach ($templates as $tpl): ?>
                                <option value="<?= $tpl['id'] ?>" <?= $filter_template == $tpl['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($tpl['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Statut</label>
                        <select name="statut">
                            <option value="">Tous les statuts</option>
                            <option value="envoye" <?= $filter_statut == 'envoye' ? 'selected' : '' ?>>Envoyé</option>
                            <option value="erreur" <?= $filter_statut == 'erreur' ? 'selected' : '' ?>>Erreur</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i> Filtrer
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="table-container">
            <?php if (empty($logs)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucun log trouvé</h3>
                    <p>Les logs d'envois apparaîtront ici</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Template</th>
                            <th>Destinataire</th>
                            <th>Sujet</th>
                            <th>Statut</th>
                            <th>Envoyé par</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($log['date_envoi'])) ?></td>
                                <td><?= htmlspecialchars($log['template_nom'] ?: 'Template supprimé') ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($log['destinataire_nom']) ?></strong><br>
                                    <small style="color: #6B7280;"><?= htmlspecialchars($log['destinataire_email']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($log['sujet']) ?></td>
                                <td>
                                    <?php if ($log['statut'] == 'envoye'): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i> Envoyé
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-error">
                                            <i class="fas fa-exclamation-circle"></i> Erreur
                                        </span>
                                        <?php if ($log['message_erreur']): ?>
                                            <div class="error-details"><?= htmlspecialchars($log['message_erreur']) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($log['envoye_par']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=1<?= $filter_template ? "&template=$filter_template" : '' ?><?= $filter_statut ? "&statut=$filter_statut" : '' ?><?= $filter_date ? "&date=$filter_date" : '' ?>">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                            <a href="?page=<?= $page - 1 ?><?= $filter_template ? "&template=$filter_template" : '' ?><?= $filter_statut ? "&statut=$filter_statut" : '' ?><?= $filter_date ? "&date=$filter_date" : '' ?>">
                                <i class="fas fa-angle-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <span class="active"><?= $page ?> / <?= $total_pages ?></span>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?><?= $filter_template ? "&template=$filter_template" : '' ?><?= $filter_statut ? "&statut=$filter_statut" : '' ?><?= $filter_date ? "&date=$filter_date" : '' ?>">
                                <i class="fas fa-angle-right"></i>
                            </a>
                            <a href="?page=<?= $total_pages ?><?= $filter_template ? "&template=$filter_template" : '' ?><?= $filter_statut ? "&statut=$filter_statut" : '' ?><?= $filter_date ? "&date=$filter_date" : '' ?>">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
