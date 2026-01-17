<?php
session_start();
require 'db.php';

// CORRECTION ICI : On vérifie user_email au lieu de user_id
if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM rendez_vous")->fetchColumn(),
    'a_faire' => $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'À faire'")->fetchColumn(),
    'termine' => $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'Terminé'")->fetchColumn(),
    'aujourdhui' => $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE DATE(date_rencontre) = CURDATE()")->fetchColumn()
];

$filter = $_GET['filter'] ?? 'tous';
$sql = "SELECT * FROM rendez_vous WHERE 1=1";

if ($filter === 'aujourdhui') {
    $sql .= " AND DATE(date_rencontre) = CURDATE()";
} elseif ($filter === 'semaine') {
    $sql .= " AND WEEK(date_rencontre) = WEEK(CURDATE())";
} elseif ($filter === 'a_faire') {
    $sql .= " AND statut = 'À faire'";
} elseif ($filter === 'termine') {
    $sql .= " AND statut = 'Terminé'";
}

$sql .= " ORDER BY date_rencontre DESC, heure_rencontre DESC";
$rdvs = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Rendez-vous - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #D32F2F; --primary-dark: #b71c1c; --dark: #1F2937; --light: #F3F4F6; --white: #FFFFFF; --text: #374151; --text-light: #6B7280; --success: #10B981; --warning: #F59E0B; --info: #3B82F6; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--light); color: var(--text); display: flex; height: 100vh; overflow: hidden; }
        
        .sidebar { width: 260px; background: var(--dark); color: white; display: flex; flex-direction: column; flex-shrink: 0; }
        .brand { padding: 25px; font-size: 20px; font-weight: 700; border-bottom: 1px solid #374151; display: flex; align-items: center; gap: 10px; color: var(--primary); }
        .nav-links { padding: 20px 10px; flex: 1; overflow-y: auto; }
        .nav-link { display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 15px; color: #D1D5DB; text-decoration: none; border-radius: 8px; margin-bottom: 5px; transition: 0.2s; }
        .nav-link:hover, .nav-link.active { background-color: #374151; color: white; }
        
        .main-content { flex: 1; overflow-y: auto; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h2 { font-size: 24px; font-weight: 700; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .stat-card h3 { color: var(--text-light); font-size: 14px; margin-bottom: 5px; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: var(--dark); }
        
        .filters { background: var(--white); padding: 20px; border-radius: 12px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
        .filter-btn { padding: 10px 20px; border: 2px solid #E5E7EB; background: white; border-radius: 8px; cursor: pointer; text-decoration: none; color: var(--text); }
        .filter-btn.active { background: var(--primary); color: white; border-color: var(--primary); }
        
        .table-container { background: var(--white); border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F9FAFB; padding: 15px; text-align: left; font-weight: 600; color: var(--text-light); border-bottom: 2px solid #E5E7EB; }
        td { padding: 15px; border-bottom: 1px solid #E5E7EB; font-size: 14px; }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-warning { background: #FEF3C7; color: #92400E; }
        .badge-success { background: #D1FAE5; color: #065F46; }
        .badge-danger { background: #FEE2E2; color: #991B1B; }
        
        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; margin-right: 5px; }
        .btn-view { background: #EFF6FF; color: var(--info); }
        .btn-edit { background: #F3F4F6; color: var(--text); }
        .btn-new { background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 16px; padding: 30px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; position: relative; }
        .close-btn { position: absolute; top: 20px; right: 20px; background: none; border: none; font-size: 24px; cursor: pointer; }
        
        .form-input, .form-select, textarea { width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 14px; margin-bottom: 15px; }
        .form-label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; }
        
        .view-row { display: flex; justify-content: space-between; border-bottom: 1px dashed #E5E7EB; padding: 10px 0; font-size: 14px; }
        .view-val { font-weight: 600; text-align: right; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="brand"><i class="fa-solid fa-helmet-safety"></i> <span style="margin-left:8px">Garage Expert</span></div>
        <nav class="nav-links">
            <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
            <a href="rendez_vous_admin.php" class="nav-link active"><i class="fa-solid fa-calendar-check"></i> Rendez-vous</a>
            <a href="paiements_admin.php" class="nav-link"><i class="fa-solid fa-dollar-sign"></i> Paiements</a>
            <a href="soumissions_truss_admin.php" class="nav-link"><i class="fa-solid fa-house-chimney"></i> Soumissions Truss</a>
            <a href="automatisations.php" class="nav-link"><i class="fa-solid fa-bolt"></i> Automatisations</a>
            <a href="config_smtp.php" class="nav-link"><i class="fa-solid fa-envelope-circle-check"></i> Config SMTP</a>
        </nav>
    </div>

    <div class="main-content">
        <div class="header">
            <h2>Gestion des Rendez-vous</h2>
            <button class="btn-new" onclick="openModal()"><i class="fa-solid fa-plus"></i> Nouveau</button>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><h3>Total</h3><div class="value"><?= $stats['total'] ?></div></div>
            <div class="stat-card"><h3>À faire</h3><div class="value" style="color:#F59E0B"><?= $stats['a_faire'] ?></div></div>
            <div class="stat-card"><h3>Terminés</h3><div class="value" style="color:#10B981"><?= $stats['termine'] ?></div></div>
            <div class="stat-card"><h3>Aujourd'hui</h3><div class="value"><?= $stats['aujourdhui'] ?></div></div>
        </div>

        <div class="filters">
            <a href="?filter=tous" class="filter-btn <?= $filter === 'tous' ? 'active' : '' ?>">Tous</a>
            <a href="?filter=aujourdhui" class="filter-btn <?= $filter === 'aujourdhui' ? 'active' : '' ?>">Aujourd'hui</a>
            <a href="?filter=semaine" class="filter-btn <?= $filter === 'semaine' ? 'active' : '' ?>">Cette semaine</a>
            <a href="?filter=a_faire" class="filter-btn <?= $filter === 'a_faire' ? 'active' : '' ?>">À faire</a>
            <a href="?filter=termine" class="filter-btn <?= $filter === 'termine' ? 'active' : '' ?>">Terminés</a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Type</th>
                        <th>Avec</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rdvs)): ?>
                    <tr><td colspan="7" style="text-align:center; padding:40px; color:#999;">Aucun rendez-vous trouvé</td></tr>
                    <?php else: ?>
                        <?php foreach ($rdvs as $rdv): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($rdv['nom_client']) ?></strong><br>
                                <small style="color:#9CA3AF"><?= htmlspecialchars($rdv['email']) ?></small>
                            </td>
                            <td><?= date('d/m/Y', strtotime($rdv['date_rencontre'])) ?></td>
                            <td><?= substr($rdv['heure_rencontre'], 0, 5) ?></td>
                            <td><?= htmlspecialchars($rdv['type_rencontre']) ?></td>
                            <td><?= htmlspecialchars($rdv['rdv_avec']) ?></td>
                            <td>
                                <?php $badge = match($rdv['statut']) { 'À faire'=>'badge-warning', 'Terminé'=>'badge-success', default=>'badge-danger' }; ?>
                                <span class="badge <?= $badge ?>"><?= htmlspecialchars($rdv['statut']) ?></span>
                            </td>
                            <td>
                                <button class="action-btn btn-view" onclick='viewRdv(<?= json_encode($rdv) ?>)'><i class="fa-solid fa-eye"></i></button>
                                <button class="action-btn btn-edit" onclick='editRdv(<?= json_encode($rdv) ?>)'><i class="fa-solid fa-pen"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal" id="rdvModal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal('rdvModal')">&times;</button>
            <h2 id="modalTitle" style="margin-bottom:20px; color:var(--primary);">Nouveau Rendez-vous</h2>
            <form id="rdvForm" action="action_rdv.php" method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="rdvId">
                
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                    <div><label class="form-label">Nom client *</label><input type="text" name="nom_client" id="nom_client" class="form-input" required></div>
                    <div><label class="form-label">No Soumission</label><input type="text" name="no_soumission" id="no_soumission" class="form-input"></div>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                    <div><label class="form-label">Email *</label><input type="email" name="email" id="email" class="form-input" required></div>
                    <div><label class="form-label">Téléphone *</label><input type="tel" name="telephone" id="telephone" class="form-input" required></div>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                    <div><label class="form-label">Date *</label><input type="date" name="date_rencontre" id="date_rencontre" class="form-input" required></div>
                    <div><label class="form-label">Heure *</label><input type="time" name="heure_rencontre" id="heure_rencontre" class="form-input" required></div>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                    <div>
                        <label class="form-label">Type *</label>
                        <select name="type_rencontre" id="type_rencontre" class="form-select" required>
                            <option value="virtuel">Virtuel</option>
                            <option value="en présentiel, Québec">Présentiel - Québec</option>
                            <option value="en présentiel L'Épiphanie">Présentiel - L'Épiphanie</option>
                            <option value="téléphonique">Téléphonique</option>
                            <option value="Chez le client">Chez le client</option>
                            <option value="Présentiel Usine">Présentiel - Usine</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Conseiller *</label>
                        <select name="rdv_avec" id="rdv_avec" class="form-select" required>
                            <option value="Yves Laprise">Yves Laprise</option>
                            <option value="Emanuelle Lambert">Emanuelle Lambert</option>
                            <option value="Katherine Descarreaux">Katherine Descarreaux</option>
                        </select>
                    </div>
                </div>
                
                <div><label class="form-label">Adresse (si chez client)</label><input type="text" name="adresse" id="adresse" class="form-input"></div>
                
                <div>
                    <label class="form-label">Statut *</label>
                    <select name="statut" id="statut" class="form-select" required>
                        <option value="À faire">À faire</option>
                        <option value="Terminé">Terminé</option>
                        <option value="ne s'est pas présenté">Ne s'est pas présenté</option>
                        <option value="Annulé par le client">Annulé par le client</option>
                    </select>
                </div>
                
                <div><label class="form-label">Notes internes</label><textarea name="notes" id="notes" class="form-input" rows="2"></textarea></div>
                
                <button type="submit" class="btn-new" style="width: 100%; justify-content:center;">Enregistrer</button>
            </form>
        </div>
    </div>

    <div class="modal" id="viewModal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal('viewModal')">&times;</button>
            <h2 style="margin-bottom:20px; color:var(--primary);">Détails</h2>
            <div class="view-row"><span style="color:#666">Client</span><span style="font-weight:600" id="v_nom"></span></div>
            <div class="view-row"><span style="color:#666">Email</span><span style="font-weight:600" id="v_email"></span></div>
            <div class="view-row"><span style="color:#666">Tél</span><span style="font-weight:600" id="v_tel"></span></div>
            <div class="view-row"><span style="color:#666">Date</span><span style="font-weight:600" id="v_date"></span></div>
            <div class="view-row"><span style="color:#666">Type</span><span style="font-weight:600" id="v_type"></span></div>
            <div class="view-row"><span style="color:#666">Avec</span><span style="font-weight:600" id="v_avec"></span></div>
            <div class="view-row"><span style="color:#666">Statut</span><span style="font-weight:600" id="v_statut"></span></div>
            <div style="margin-top:15px; background:#f9fafb; padding:10px; border-radius:5px;"><small>NOTES</small><p id="v_notes" style="font-size:14px; margin-top:5px;"></p></div>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('rdvModal').classList.add('active');
            document.getElementById('modalTitle').innerText = "Nouveau Rendez-vous";
            document.getElementById('formAction').value = "create";
            document.getElementById('rdvForm').reset();
        }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        
        function viewRdv(data) {
            document.getElementById('v_nom').innerText = data.nom_client;
            document.getElementById('v_email').innerText = data.email;
            document.getElementById('v_tel').innerText = data.telephone;
            document.getElementById('v_date').innerText = data.date_rencontre + ' à ' + data.heure_rencontre;
            document.getElementById('v_type').innerText = data.type_rencontre;
            document.getElementById('v_avec').innerText = data.rdv_avec;
            document.getElementById('v_statut').innerText = data.statut;
            document.getElementById('v_notes').innerText = data.notes || 'Aucune note';
            document.getElementById('viewModal').classList.add('active');
        }

        function editRdv(data) {
            document.getElementById('modalTitle').innerText = "Modifier Rendez-vous";
            document.getElementById('formAction').value = "update";
            document.getElementById('rdvId').value = data.id;
            
            document.getElementById('nom_client').value = data.nom_client;
            document.getElementById('no_soumission').value = data.no_soumission || '';
            document.getElementById('email').value = data.email;
            document.getElementById('telephone').value = data.telephone;
            document.getElementById('date_rencontre').value = data.date_rencontre;
            document.getElementById('heure_rencontre').value = data.heure_rencontre;
            document.getElementById('type_rencontre').value = data.type_rencontre;
            document.getElementById('rdv_avec').value = data.rdv_avec;
            document.getElementById('adresse').value = data.adresse || '';
            document.getElementById('statut').value = data.statut;
            document.getElementById('notes').value = data.notes || '';
            
            document.getElementById('rdvModal').classList.add('active');
        }
        
        window.onclick = e => { if(e.target.classList.contains('modal')) e.target.classList.remove('active'); };
    </script>

</body>
</html>