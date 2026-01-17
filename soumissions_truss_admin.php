<?php
session_start();
require 'db.php';

// CORRECTION ICI : On vérifie user_email au lieu de user_id
if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// Récupérer les statistiques
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM soumissions_truss")->fetchColumn(),
    'a_faire' => $pdo->query("SELECT COUNT(*) FROM soumissions_truss WHERE statut = 'À faire'")->fetchColumn(),
    'envoye' => $pdo->query("SELECT COUNT(*) FROM soumissions_truss WHERE statut = 'Envoyé'")->fetchColumn(),
    'termine' => $pdo->query("SELECT COUNT(*) FROM soumissions_truss WHERE statut = 'Terminé'")->fetchColumn()
];

// Récupérer la liste des soumissions
$filter = $_GET['filter'] ?? 'tous';
$sql = "SELECT * FROM soumissions_truss WHERE 1=1";

if ($filter === 'a_faire') {
    $sql .= " AND statut = 'À faire'";
} elseif ($filter === 'envoye') {
    $sql .= " AND statut = 'Envoyé'";
} elseif ($filter === 'termine') {
    $sql .= " AND statut = 'Terminé'";
}

$sql .= " ORDER BY created_at DESC";
$soumissions = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soumissions Truss - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #F3F4F6; display: flex; height: 100vh; overflow: hidden; }
        
        .sidebar { width: 260px; background: #1F2937; color: white; display: flex; flex-direction: column; flex-shrink: 0; }
        .brand { padding: 25px; font-size: 20px; font-weight: 700; border-bottom: 1px solid #374151; display: flex; align-items: center; gap: 10px; color: #D32F2F; }
        .nav-links { padding: 20px 10px; flex: 1; overflow-y: auto; }
        .nav-link { display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 15px; color: #D1D5DB; text-decoration: none; border-radius: 8px; margin-bottom: 5px; transition: 0.2s; }
        .nav-link:hover, .nav-link.active { background-color: #374151; color: white; }
        
        .main-content { flex: 1; overflow-y: auto; padding: 30px; }
        .header { background: white; padding: 25px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .header h1 { color: #1F2937; font-size: 24px; margin-bottom: 5px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .stat-card .value { font-size: 32px; font-weight: 700; color: #1F2937; }
        .stat-card h3 { color: #6B7280; font-size: 14px; margin-bottom: 5px; }
        
        .filters { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
        .filter-btn { padding: 10px 20px; border: 2px solid #E5E7EB; background: white; border-radius: 8px; cursor: pointer; text-decoration: none; color: #374151; }
        .filter-btn.active { background: #D32F2F; color: white; border-color: #D32F2F; }
        
        .table-container { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F9FAFB; padding: 15px; text-align: left; font-weight: 600; color: #374151; border-bottom: 2px solid #E5E7EB; }
        td { padding: 15px; border-bottom: 1px solid #E5E7EB; font-size: 14px; }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-warning { background: #FEF3C7; color: #92400E; }
        .badge-success { background: #D1FAE5; color: #065F46; }
        .badge-info { background: #DBEAFE; color: #1E40AF; }
        .badge-purple { background: #EDE9FE; color: #5B21B6; }
        
        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; margin-right: 5px; }
        .btn-view { background: #EFF6FF; color: #3B82F6; }
        .btn-edit { background: #F3F4F6; color: #374151; }
        .btn-new { background: #D32F2F; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; margin-left: auto; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 16px; padding: 30px; width: 100%; max-width: 800px; max-height: 90vh; overflow-y: auto; position: relative; }
        .close-btn { position: absolute; top: 20px; right: 20px; background: none; border: none; font-size: 24px; cursor: pointer; }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 14px; }
        .form-group-full { grid-column: 1 / -1; }
        .section-title { font-weight: 700; color: #D32F2F; margin: 20px 0 10px; border-bottom: 1px solid #eee; padding-bottom: 5px; }
        .view-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #eee; }
        .view-label { color: #6B7280; }
        .view-val { font-weight: 600; text-align: right; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="brand"><i class="fa-solid fa-helmet-safety"></i> <span style="margin-left:8px">Garage Expert</span></div>
        <nav class="nav-links">
            <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
            <a href="rendez_vous_admin.php" class="nav-link"><i class="fa-solid fa-calendar-check"></i> Rendez-vous</a>
            <a href="paiements_admin.php" class="nav-link"><i class="fa-solid fa-dollar-sign"></i> Paiements</a>
            <a href="soumissions_truss_admin.php" class="nav-link active"><i class="fa-solid fa-house-chimney"></i> Soumissions Truss</a>
            <a href="automatisations.php" class="nav-link"><i class="fa-solid fa-bolt"></i> Automatisations</a>
            <a href="config_smtp.php" class="nav-link"><i class="fa-solid fa-envelope-circle-check"></i> Config SMTP</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Soumissions Truss (Fermes de toit)</h1>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><h3>Total</h3><div class="value"><?= $stats['total'] ?></div></div>
            <div class="stat-card"><h3>À faire</h3><div class="value" style="color:#F59E0B"><?= $stats['a_faire'] ?></div></div>
            <div class="stat-card"><h3>Envoyées</h3><div class="value" style="color:#3B82F6"><?= $stats['envoye'] ?></div></div>
            <div class="stat-card"><h3>Terminées</h3><div class="value" style="color:#10B981"><?= $stats['termine'] ?></div></div>
        </div>

        <div class="filters">
            <a href="?filter=tous" class="filter-btn <?= $filter === 'tous' ? 'active' : '' ?>">Tous</a>
            <a href="?filter=a_faire" class="filter-btn <?= $filter === 'a_faire' ? 'active' : '' ?>">À faire</a>
            <a href="?filter=envoye" class="filter-btn <?= $filter === 'envoye' ? 'active' : '' ?>">Envoyées</a>
            <button class="btn-new" onclick="openModal()"><i class="fa-solid fa-plus"></i> Nouvelle</button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Projet</th>
                        <th>Client</th>
                        <th>Détails</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($soumissions)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:30px; color:#999;">Aucune soumission.</td></tr>
                    <?php else: ?>
                        <?php foreach ($soumissions as $soum): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($soum['nom_projet']) ?></strong>
                                <?php if($soum['no_soumission']): ?><br><small>#<?= htmlspecialchars($soum['no_soumission']) ?></small><?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($soum['email']) ?><br><small><?= htmlspecialchars($soum['telephone'] ?? '') ?></small></td>
                            <td><?= htmlspecialchars($soum['dimensions'] ?? '-') ?> <br> <small><?= htmlspecialchars($soum['type_batiment'] ?? '') ?></small></td>
                            <td>
                                <?php
                                $badge = match($soum['statut']) {
                                    'À faire' => 'badge-warning',
                                    'Envoyé' => 'badge-info',
                                    'Terminé' => 'badge-success',
                                    default => 'badge-purple'
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= htmlspecialchars($soum['statut']) ?></span>
                            </td>
                            <td>
                                <button class="action-btn btn-view" onclick='viewSoum(<?= json_encode($soum) ?>)'><i class="fa-solid fa-eye"></i></button>
                                <button class="action-btn btn-edit" onclick="editSoum(<?= $soum['id'] ?>)"><i class="fa-solid fa-pen"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal" id="soumModal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal('soumModal')">&times;</button>
            <h2 id="modalTitle" style="color:#D32F2F; margin-bottom:20px;">Nouvelle Soumission</h2>
            
            <form id="soumForm" action="action_truss.php" method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="soumId">
                
                <div class="section-title">Client</div>
                <div class="form-row">
                    <div class="form-group"><label>Nom Projet</label><input type="text" name="nom_projet" id="nom_projet" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" id="email" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Téléphone</label><input type="text" name="telephone" id="telephone"></div>
                    <div class="form-group"><label>Adresse Livraison</label><input type="text" name="adresse_livraison" id="adresse_livraison"></div>
                </div>

                <div class="section-title">Technique</div>
                <div class="form-row">
                    <div class="form-group"><label>Type Bâtiment</label><select name="type_batiment" id="type_batiment"><option value="Garage détaché">Garage détaché</option><option value="Maison">Maison</option></select></div>
                    <div class="form-group"><label>Dimensions</label><input type="text" name="dimensions" id="dimensions"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Versants</label><input type="text" name="nombre_versants" id="nombre_versants"></div>
                    <div class="form-group"><label>Pente</label><input type="text" name="pente_toiture" id="pente_toiture"></div>
                </div>
                
                <div class="section-title">Admin</div>
                <div class="form-row">
                    <div class="form-group"><label>Statut</label>
                        <select name="statut" id="statut" required>
                            <option value="À faire">À faire</option>
                            <option value="Envoyé">Envoyé</option>
                            <option value="Terminé">Terminé</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Répondu par</label><input type="text" name="repondu_par" id="repondu_par"></div>
                </div>
                <div class="form-group form-group-full"><label>Texte email</label><textarea name="texte_email" id="texte_email" rows="2"></textarea></div>

                <input type="hidden" name="batiment_autre" id="batiment_autre">
                <input type="hidden" name="soumission_existante" id="soumission_existante">
                <input type="hidden" name="livraison" id="livraison">
                <input type="hidden" name="versants_autre" id="versants_autre">
                <input type="hidden" name="type_fermes" id="type_fermes">
                <input type="hidden" name="type_fermes_detail" id="type_fermes_detail">
                <input type="hidden" name="type_fermes_autre" id="type_fermes_autre">
                <input type="hidden" name="pente_autre" id="pente_autre">
                <input type="hidden" name="excedant_toiture" id="excedant_toiture">
                <input type="hidden" name="excedant_autre" id="excedant_autre">
                <input type="hidden" name="largeur_fascia" id="largeur_fascia">
                <input type="hidden" name="fascia_autre" id="fascia_autre">
                <input type="hidden" name="autres_requetes" id="autres_requetes">
                <input type="hidden" name="no_soumission" id="no_soumission">
                <input type="hidden" name="montant_soumission" id="montant_soumission">

                <button type="submit" class="btn-new" style="width:100%; justify-content:center;">Enregistrer</button>
            </form>
        </div>
    </div>

    <div class="modal" id="viewModal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal('viewModal')">&times;</button>
            <h2 style="color:#D32F2F; margin-bottom:20px;">Détails</h2>
            <div id="viewContent"></div>
        </div>
    </div>

    <script>
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function openModal() {
            document.getElementById('soumModal').classList.add('active');
            document.getElementById('modalTitle').innerText = "Nouvelle Soumission";
            document.getElementById('formAction').value = "create";
            document.getElementById('soumForm').reset();
        }

        function editSoum(id) {
            fetch('get_truss.php?id=' + id)
            .then(res => res.json())
            .then(data => {
                if(data.error) { alert(data.error); return; }
                
                document.getElementById('soumModal').classList.add('active');
                document.getElementById('modalTitle').innerText = "Modifier Soumission";
                document.getElementById('formAction').value = "update";
                document.getElementById('soumId').value = data.id;

                Object.keys(data).forEach(key => {
                    let el = document.getElementById(key);
                    if(el) el.value = data[key] || '';
                });
            });
        }

        function viewSoum(data) {
            let html = '';
            for (const [key, value] of Object.entries(data)) {
                if(value && key !== 'id' && key !== 'created_at') {
                    let formattedKey = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    html += `<div class="view-row"><span class="view-label">${formattedKey}</span><span class="view-val">${value}</span></div>`;
                }
            }
            document.getElementById('viewContent').innerHTML = html;
            document.getElementById('viewModal').classList.add('active');
        }

        window.onclick = e => { if(e.target.classList.contains('modal')) e.target.classList.remove('active'); };
    </script>

</body>
</html>