<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// Récupérer les statistiques
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM paiements")->fetchColumn(),
    'attente' => $pdo->query("SELECT COUNT(*) FROM paiements WHERE statut_paiement != 'Payé'")->fetchColumn(),
    'paye' => $pdo->query("SELECT COUNT(*) FROM paiements WHERE statut_paiement = 'Payé'")->fetchColumn(),
    'montant_total' => $pdo->query("SELECT SUM(montant_demande) FROM paiements WHERE statut_paiement != 'Payé'")->fetchColumn() ?: 0
];

// Récupérer les paiements avec infos chantier
$filter = $_GET['filter'] ?? 'tous';
$sql = "SELECT p.*, 
        (SELECT nom_projet FROM chantiers WHERE id = p.chantier_id LIMIT 1) as nom_chantier
        FROM paiements p WHERE 1=1";

if ($filter === 'attente') {
    $sql .= " AND statut_paiement != 'Payé'";
} elseif ($filter === 'paye') {
    $sql .= " AND statut_paiement = 'Payé'";
} elseif ($filter === 'acompte2') {
    $sql .= " AND statut_paiement = 'Acompte 2'";
} elseif ($filter === 'deuxieme') {
    $sql .= " AND statut_paiement = 'Deuxième paiement'";
} elseif ($filter === 'dernier') {
    $sql .= " AND (statut_paiement = 'Dernier 1' OR statut_paiement = 'Dernier 2' OR statut_paiement = 'Dernier 3')";
}

$sql .= " ORDER BY created_at DESC";
$paiements = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des chantiers pour le dropdown
$chantiers = $pdo->query("SELECT id, nom_projet FROM chantiers ORDER BY nom_projet")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiements à Percevoir - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #D32F2F;
            --primary-dark: #b71c1c;
            --dark: #1F2937;
            --light: #F3F4F6;
            --white: #FFFFFF;
            --text: #374151;
            --text-light: #6B7280;
            --success: #10B981;
            --warning: #F59E0B;
            --info: #3B82F6;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--light); color: var(--text); display: flex; height: 100vh; overflow: hidden; }

        /* SIDEBAR */
        .sidebar { width: 260px; background-color: var(--dark); color: var(--white); display: flex; flex-direction: column; transition: 0.3s; flex-shrink: 0; }
        .brand { padding: 25px; font-size: 20px; font-weight: 700; border-bottom: 1px solid #374151; display: flex; align-items: center; gap: 10px; color: var(--primary); }
        .brand span { color: white; }
        
        .nav-links { padding: 20px 10px; flex: 1; overflow-y: auto; }
        .nav-link {
            display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 15px;
            color: #D1D5DB; text-decoration: none; border-radius: 8px; margin-bottom: 5px;
            transition: 0.2s; border: none; background: none; font-size: 15px; cursor: pointer; text-align: left;
        }
        .nav-link:hover, .nav-link.active { background-color: #374151; color: var(--white); }
        .nav-link i { width: 20px; text-align: center; }
        
        .nav-divider { height: 1px; background: #374151; margin: 15px 0; }

        .user-profile { padding: 20px; border-top: 1px solid #374151; display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .user-info div { font-size: 14px; font-weight: 600; }
        .user-info small { font-size: 12px; color: #9CA3AF; }

        /* MAIN CONTENT */
        .main { flex: 1; overflow-y: auto; padding: 30px; display: flex; flex-direction: column; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h2 { font-size: 24px; font-weight: 700; color: var(--dark); }
        
        /* STATS CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .stat-card h3 { color: var(--text-light); font-size: 14px; font-weight: 500; margin-bottom: 8px; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: var(--dark); }
        .stat-card.primary .value { color: var(--primary); }
        .stat-card.success .value { color: var(--success); }
        .stat-card.warning .value { color: var(--warning); }

        /* FILTERS */
        .filters { background: var(--white); padding: 20px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .filter-btn { padding: 10px 20px; border: 2px solid #E5E7EB; background: white; border-radius: 8px; cursor: pointer; transition: 0.2s; text-decoration: none; color: var(--text); font-weight: 500; font-size: 14px; }
        .filter-btn:hover, .filter-btn.active { background: var(--primary); color: white; border-color: var(--primary); }
        
        /* TABLE */
        .table-container { background: var(--white); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #F9FAFB; border-bottom: 1px solid #E5E7EB; }
        th { text-align: left; padding: 15px 20px; font-size: 12px; font-weight: 600; color: var(--text-light); text-transform: uppercase; }
        td { padding: 15px 20px; border-bottom: 1px solid #E5E7EB; font-size: 14px; color: var(--text); }
        tr:hover { background-color: #F9FAFB; }

        /* BADGES */
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .b-blue { background: #DBEAFE; color: #1E40AF; }
        .b-green { background: #D1FAE5; color: #065F46; }
        .b-orange { background: #FEF3C7; color: #92400E; }
        .b-red { background: #FEE2E2; color: #991B1B; }
        .b-purple { background: #EDE9FE; color: #5B21B6; }
        .b-yellow { background: #FEF08A; color: #854D0E; }
        .b-cyan { background: #CFFAFE; color: #164E63; }

        /* BUTTONS */
        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; margin-right: 5px; }
        .btn-view { background: #EFF6FF; color: var(--info); }
        .btn-view:hover { background: var(--info); color: white; }
        .btn-edit { background: #F3F4F6; color: var(--text); }
        .btn-edit:hover { background: var(--dark); color: white; }
        
        .btn-primary { background: var(--primary); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary:hover { background: var(--primary-dark); }

        /* MODAL */
        .modal { display: none; position: fixed; z-index: 50; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(4px); justify-content: center; align-items: center; overflow-y: auto; padding: 20px; }
        .modal.open { display: flex; }
        .modal-card { background: white; border-radius: 16px; width: 100%; max-width: 800px; max-height: 90vh; overflow-y: auto; padding: 30px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative; margin: auto; }
        .modal-close { position: absolute; top: 20px; right: 20px; font-size: 28px; cursor: pointer; color: var(--text-light); }
        
        /* FORM */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group-full { grid-column: 1 / -1; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 5px; }
        .form-input, .form-select, textarea { width: 100%; padding: 10px 12px; border: 2px solid #E5E7EB; border-radius: 8px; font-size: 14px; outline: none; transition: 0.2s; font-family: inherit; }
        .form-input:focus, .form-select:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(211, 47, 47, 0.1); }
        
        .section-header { margin: 20px 0 15px 0; padding-bottom: 8px; border-bottom: 2px solid #E5E7EB; color: var(--primary); font-weight: 700; text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-helmet-safety"></i>
            <span>Garage Expert</span>
        </div>
        
        <nav class="nav-links">
            <a href="dashboard.php" class="nav-link">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>
            
            <div class="nav-divider"></div>
            
            <a href="rendez_vous_admin.php" class="nav-link">
                <i class="fa-solid fa-calendar-check"></i> Rendez-vous
            </a>
            
            <a href="paiements_admin.php" class="nav-link active">
                <i class="fa-solid fa-dollar-sign"></i> Paiements
            </a>
            
            <a href="soumissions_truss_admin.php" class="nav-link">
                <i class="fa-solid fa-house-chimney"></i> Soumissions Truss
            </a>
            
            <div class="nav-divider"></div>
            
            <a href="automatisations.php" class="nav-link">
                <i class="fa-solid fa-bolt"></i> Automatisations
            </a>
            
            <a href="config_smtp.php" class="nav-link">
                <i class="fa-solid fa-envelope-circle-check"></i> Config SMTP
            </a>
        </nav>

        <div class="user-profile">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
            <div class="user-info">
                <div><?php echo $_SESSION['user_name']; ?></div>
                <small>Administrateur</small>
            </div>
            <a href="logout.php" style="color: #EF4444; text-decoration: none; font-size: 12px; margin-left: auto;"><i class="fa-solid fa-power-off"></i></a>
        </div>
    </aside>

    <main class="main">
        
        <div class="header">
            <h2><i class="fa-solid fa-dollar-sign"></i> Paiements à Percevoir</h2>
            <button class="btn-primary" onclick="openModal()">
                <i class="fa-solid fa-plus"></i> Demander un Paiement
            </button>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <h3>Total Paiements</h3>
                <div class="value"><?= $stats['total'] ?></div>
            </div>
            <div class="stat-card warning">
                <h3>En Attente</h3>
                <div class="value"><?= $stats['attente'] ?></div>
            </div>
            <div class="stat-card success">
                <h3>Payés</h3>
                <div class="value"><?= $stats['paye'] ?></div>
            </div>
            <div class="stat-card">
                <h3>Montant À Percevoir</h3>
                <div class="value"><?= number_format($stats['montant_total'], 2) ?> $</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <a href="?filter=tous" class="filter-btn <?= $filter === 'tous' ? 'active' : '' ?>">Tous</a>
            <a href="?filter=attente" class="filter-btn <?= $filter === 'attente' ? 'active' : '' ?>">En Attente</a>
            <a href="?filter=paye" class="filter-btn <?= $filter === 'paye' ? 'active' : '' ?>">Payés</a>
            <a href="?filter=acompte2" class="filter-btn <?= $filter === 'acompte2' ? 'active' : '' ?>">Acompte 2</a>
            <a href="?filter=deuxieme" class="filter-btn <?= $filter === 'deuxieme' ? 'active' : '' ?>">Deuxième Paiement</a>
            <a href="?filter=dernier" class="filter-btn <?= $filter === 'dernier' ? 'active' : '' ?>">Dernier Paiement</a>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Projet</th>
                        <th>Client</th>
                        <th>Montant</th>
                        <th>Demandé par</th>
                        <th>Statut</th>
                        <th>Date Livraison</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 40px;">
                            <i class="fa-solid fa-folder-open" style="font-size: 48px; color: #D1D5DB; margin-bottom: 10px;"></i>
                            <p style="color: #9CA3AF;">Aucun paiement trouvé</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($paiements as $p): ?>
                        <?php
                        $badgeClass = match($p['statut_paiement']) {
                            'Acompte 2' => 'b-orange',
                            'Payé' => 'b-green',
                            'Deuxième paiement' => 'b-cyan',
                            'Aucun paiement' => 'b-red',
                            'Dernier 1', 'Dernier 2', 'Dernier 3' => 'b-red',
                            'Acompte 3' => 'b-yellow',
                            'Demandé lors de bienvenue' => 'b-blue',
                            'En cours de paiement Interac' => 'b-purple',
                            default => 'b-blue'
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nom_projet']) ?></strong><br>
                                <?php if ($p['numero_projet']): ?>
                                <small style="color: #9CA3AF;">#<?= htmlspecialchars($p['numero_projet']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['email'] ?? '-') ?></td>
                            <td><strong><?= number_format($p['montant_demande'], 2) ?> $</strong></td>
                            <td><?= htmlspecialchars($p['demande_par'] ?? '-') ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($p['statut_paiement']) ?></span></td>
                            <td><?= $p['date_livraison'] ? date('d/m/Y', strtotime($p['date_livraison'])) : '-' ?></td>
                            <td>
                                <button onclick='viewPaiement(<?= json_encode($p) ?>)' class="action-btn btn-view">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <button onclick='editPaiement(<?= json_encode($p) ?>)' class="action-btn btn-edit">
                                    <i class="fa-solid fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

    <!-- Modal Créer/Modifier -->
    <div id="paiementModal" class="modal">
        <div class="modal-card">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h3 style="margin-bottom: 20px; color: var(--primary);" id="modalTitle">Demander un Paiement</h3>
            
            <form id="paiementForm" action="action_paiement.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="paiementId">
                
                <div class="section-header">Informations Projet</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Chantier *</label>
                        <select name="chantier_id" id="chantier_id" class="form-select">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($chantiers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom_projet']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom du Projet *</label>
                        <input type="text" name="nom_projet" id="nom_projet" class="form-input" required>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Numéro de Projet</label>
                        <input type="text" name="numero_projet" id="numero_projet" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type de Projet</label>
                        <input type="text" name="type_projet" id="type_projet" class="form-input">
                    </div>
                </div>
                
                <div class="section-header">Montants</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Montant Demandé *</label>
                        <input type="number" name="montant_demande" id="montant_demande" class="form-input" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">À Parachevé</label>
                        <input type="number" name="a_paracheve" id="a_paracheve" class="form-input" step="0.01">
                    </div>
                </div>
                
                <div class="section-header">Client & Livraison</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Email Client</label>
                        <input type="email" name="email" id="email" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date de Livraison</label>
                        <input type="date" name="date_livraison" id="date_livraison" class="form-input">
                    </div>
                </div>
                
                <div class="section-header">Gestion</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Demandé par</label>
                        <select name="demande_par" id="demande_par" class="form-select">
                            <option value="">-- Choisir --</option>
                            <option value="Katherine Descarreaux">Katherine Descarreaux</option>
                            <option value="Najoua El Hachimi">Najoua El Hachimi</option>
                            <option value="Yves Laprise">Yves Laprise</option>
                            <option value="Albert Laprise">Albert Laprise</option>
                            <option value="Mathias Lacaille">Mathias Lacaille</option>
                            <option value="Emanuelle Lambert">Emanuelle Lambert</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Paiement * (Email Auto)</label>
                        <select name="statut_paiement" id="statut_paiement" class="form-select" required>
                            <option value="Acompte 2">Acompte 2 (30%)</option>
                            <option value="Payé">Payé</option>
                            <option value="Deuxième paiement">Deuxième paiement (60%)</option>
                            <option value="Aucun paiement">Aucun paiement</option>
                            <option value="Dernier 1">Dernier 1</option>
                            <option value="Dernier 2">Dernier 2</option>
                            <option value="Dernier 3">Dernier 3</option>
                            <option value="Acompte 3">Acompte 3</option>
                            <option value="Demandé lors de bienvenue">Demandé lors de bienvenue</option>
                            <option value="En cours de paiement Interac">En cours de paiement Interac</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group form-group-full">
                    <label class="form-label">Fichier</label>
                    <input type="file" name="fichier" id="fichier" class="form-input">
                </div>
                
                <div class="form-group form-group-full">
                    <label class="form-label">Note</label>
                    <textarea name="note" id="note" class="form-input" rows="2"></textarea>
                </div>
                
                <div class="form-group form-group-full">
                    <label class="form-label">Texte à Ajouter au Courriel</label>
                    <textarea name="texte_email" id="texte_email" class="form-input" rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 20px;">
                    <i class="fa-solid fa-save"></i> Enregistrer
                </button>
            </form>
        </div>
    </div>

    <!-- Modal View -->
    <div id="viewModal" class="modal">
        <div class="modal-card" style="max-width: 600px;">
            <span class="modal-close" onclick="closeViewModal()">&times;</span>
            <h3 style="margin-bottom: 20px; color: var(--primary);">Détails du Paiement</h3>
            
            <div style="background: #F9FAFB; padding: 20px; border-radius: 10px; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #E5E7EB;">
                    <span style="color: #6B7280;">Projet</span>
                    <strong id="view_nom_projet"></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #E5E7EB;">
                    <span style="color: #6B7280;">Montant</span>
                    <strong id="view_montant" style="color: var(--primary);"></strong>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #E5E7EB;">
                    <span style="color: #6B7280;">Statut</span>
                    <span id="view_statut"></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #E5E7EB;">
                    <span style="color: #6B7280;">Email</span>
                    <span id="view_email"></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #E5E7EB;">
                    <span style="color: #6B7280;">Demandé par</span>
                    <span id="view_demande_par"></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                    <span style="color: #6B7280;">Date Livraison</span>
                    <span id="view_date_livraison"></span>
                </div>
            </div>
            
            <div id="view_texte_email" style="background: #EFF6FF; padding: 15px; border-radius: 8px; margin-top: 15px; display: none;">
                <strong style="color: #1E40AF;">Texte Email:</strong>
                <p id="view_texte_email_content" style="margin-top: 10px;"></p>
            </div>
            
            <div id="view_note" style="background: #FEF3C7; padding: 15px; border-radius: 8px; margin-top: 15px; display: none;">
                <strong style="color: #92400E;">Note:</strong>
                <p id="view_note_content" style="margin-top: 10px;"></p>
            </div>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('paiementModal').classList.add('open');
            document.getElementById('modalTitle').textContent = 'Demander un Paiement';
            document.getElementById('formAction').value = 'create';
            document.getElementById('paiementForm').reset();
            document.getElementById('paiementId').value = '';
        }

        function closeModal() {
            document.getElementById('paiementModal').classList.remove('open');
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('open');
        }

        function viewPaiement(data) {
            document.getElementById('view_nom_projet').textContent = data.nom_projet;
            document.getElementById('view_montant').textContent = parseFloat(data.montant_demande).toFixed(2) + ' $';
            document.getElementById('view_statut').innerHTML = '<span class="badge b-green">' + data.statut_paiement + '</span>';
            document.getElementById('view_email').textContent = data.email || '-';
            document.getElementById('view_demande_par').textContent = data.demande_par || '-';
            document.getElementById('view_date_livraison').textContent = data.date_livraison || '-';
            
            if (data.texte_email) {
                document.getElementById('view_texte_email').style.display = 'block';
                document.getElementById('view_texte_email_content').textContent = data.texte_email;
            } else {
                document.getElementById('view_texte_email').style.display = 'none';
            }
            
            if (data.note) {
                document.getElementById('view_note').style.display = 'block';
                document.getElementById('view_note_content').textContent = data.note;
            } else {
                document.getElementById('view_note').style.display = 'none';
            }
            
            document.getElementById('viewModal').classList.add('open');
        }

        function editPaiement(data) {
            document.getElementById('modalTitle').textContent = 'Modifier le Paiement';
            document.getElementById('formAction').value = 'update';
            document.getElementById('paiementId').value = data.id;
            
            document.getElementById('chantier_id').value = data.chantier_id || '';
            document.getElementById('nom_projet').value = data.nom_projet;
            document.getElementById('numero_projet').value = data.numero_projet || '';
            document.getElementById('type_projet').value = data.type_projet || '';
            document.getElementById('montant_demande').value = data.montant_demande;
            document.getElementById('a_paracheve').value = data.a_paracheve || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('date_livraison').value = data.date_livraison || '';
            document.getElementById('demande_par').value = data.demande_par || '';
            document.getElementById('statut_paiement').value = data.statut_paiement;
            document.getElementById('note').value = data.note || '';
            document.getElementById('texte_email').value = data.texte_email || '';
            
            openModal();
        }

        // Close modal on outside click
        window.onclick = e => {
            if (e.target.id === 'paiementModal') closeModal();
            if (e.target.id === 'viewModal') closeViewModal();
        };
    </script>

</body>
</html>
