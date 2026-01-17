<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// Récupérer toutes les automatisations
try {
    $automatisations = $pdo->query("
        SELECT a.*, t.nom as template_nom 
        FROM automatisations a 
        LEFT JOIN email_templates t ON a.email_template_id = t.code 
        ORDER BY a.ordre_execution ASC, a.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $templates = $pdo->query("SELECT * FROM email_templates ORDER BY type, nom")->fetchAll(PDO::FETCH_ASSOC);
    
    // Stats
    $count_active = count(array_filter($automatisations, fn($a) => $a['is_active'] == 1));
    $logs_recent = $pdo->query("
        SELECT l.*, a.nom as auto_nom 
        FROM automatisation_logs l 
        JOIN automatisations a ON l.automatisation_id = a.id 
        ORDER BY l.execution_time DESC 
        LIMIT 20
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die("Erreur: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Automatisations | Garage Expert</title>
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
        
        .nav-links { padding: 20px 10px; flex: 1; }
        .nav-btn {
            display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 15px;
            color: #D1D5DB; text-decoration: none; border-radius: 8px; margin-bottom: 5px;
            transition: 0.2s; border: none; background: none; font-size: 15px; cursor: pointer; text-align: left;
        }
        .nav-btn:hover { background-color: #374151; color: var(--white); }
        .nav-btn.active { background-color: #374151; color: var(--white); }
        .nav-btn i { width: 20px; text-align: center; }
        .nav-btn.active i { color: var(--primary); }

        .user-profile { padding: 20px; border-top: 1px solid #374151; display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .user-info div { font-size: 14px; font-weight: 600; }
        .user-info small { font-size: 12px; color: #9CA3AF; }
        .logout { color: #EF4444; text-decoration: none; font-size: 12px; margin-left: auto; }

        /* MAIN */
        .main { flex: 1; overflow-y: auto; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h2 { font-size: 24px; font-weight: 700; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .stat-info h3 { font-size: 24px; font-weight: 700; color: var(--dark); }
        .stat-info p { font-size: 14px; color: var(--text-light); }

        .card { background: var(--white); border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-title { font-size: 18px; font-weight: 600; color: var(--dark); }

        /* TABLES */
        .table-container { background: var(--white); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #F9FAFB; border-bottom: 1px solid #E5E7EB; }
        th { text-align: left; padding: 15px 20px; font-size: 12px; font-weight: 600; color: var(--text-light); text-transform: uppercase; letter-spacing: 0.05em; }
        td { padding: 15px 20px; border-bottom: 1px solid #E5E7EB; font-size: 14px; color: var(--text); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background-color: #F9FAFB; }

        /* BADGES */
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .b-green { background: #D1FAE5; color: #065F46; }
        .b-red { background: #FEE2E2; color: #991B1B; }
        .b-blue { background: #DBEAFE; color: #1E40AF; }
        .b-orange { background: #FEF3C7; color: #92400E; }
        .b-purple { background: #EDE9FE; color: #5B21B6; }

        /* BUTTONS */
        .btn { padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: 500; transition: 0.2s; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: #6B7280; color: white; }
        .btn-secondary:hover { background: #4B5563; }
        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #059669; }

        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; margin-right: 5px; }
        .btn-edit { background: #F3F4F6; color: var(--text); }
        .btn-edit:hover { background: var(--dark); color: white; }
        .btn-delete { background: #FEE2E2; color: #991B1B; }
        .btn-delete:hover { background: #DC2626; color: white; }
        .btn-toggle { background: #E0E7FF; color: #4338CA; }
        .btn-toggle:hover { background: #4338CA; color: white; }

        /* TOGGLE SWITCH */
        .switch { position: relative; display: inline-block; width: 50px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: var(--success); }
        input:checked + .slider:before { transform: translateX(26px); }

        /* MODAL */
        .modal { display: none; position: fixed; z-index: 50; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(4px); justify-content: center; align-items: center; }
        .modal.open { display: flex; }
        .modal-card { background: white; border-radius: 16px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; padding: 30px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative; }
        .modal-close { position: absolute; top: 20px; right: 20px; font-size: 24px; cursor: pointer; color: var(--text-light); }
        
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 5px; }
        .form-input, .form-select, textarea { width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 6px; font-size: 14px; outline: none; transition: 0.2s; }
        .form-input:focus, .form-select:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(211, 47, 47, 0.1); }

        .empty-state { padding: 60px 20px; text-align: center; color: var(--text-light); }
        .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-helmet-safety"></i>
            <span>Garage Expert</span>
        </div>
        <nav class="nav-links">
            <a href="dashboard.php" class="nav-btn">
                <i class="fa-solid fa-chart-line"></i> Tableau de bord
            </a>
            <button onclick="location.href='automatisations.php'" class="nav-btn active">
                <i class="fa-solid fa-robot"></i> Automatisations
            </button>
            <a href="config_smtp.php" class="nav-btn">
                <i class="fa-solid fa-envelope"></i> Config SMTP
            </a>
        </nav>
        <div class="user-profile">
            <div class="avatar"><?= strtoupper(substr($_SESSION['user_email'], 0, 1)) ?></div>
            <div class="user-info">
                <div><?= htmlspecialchars($_SESSION['user_email']) ?></div>
                <small>Administrateur</small>
            </div>
            <a href="logout.php" class="logout" title="Déconnexion"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </aside>

    <main class="main">
        <div class="header">
            <h2><i class="fa-solid fa-robot"></i> Gestion des Automatisations</h2>
            <button onclick="openNewAutomation()" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Nouvelle Automatisation
            </button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: #DBEAFE; color: var(--info);">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <div class="stat-info">
                    <h3><?= count($automatisations) ?></h3>
                    <p>Automatisations totales</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #D1FAE5; color: var(--success);">
                    <i class="fa-solid fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $count_active ?></h3>
                    <p>Actives</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #FEF3C7; color: var(--warning);">
                    <i class="fa-solid fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h3><?= count($templates) ?></h3>
                    <p>Templates Email</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Liste des Automatisations</h3>
            </div>
            
            <?php if (empty($automatisations)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-robot"></i>
                    <p>Aucune automatisation configurée</p>
                    <button onclick="openNewAutomation()" class="btn btn-primary" style="margin-top: 20px;">
                        Créer ma première automatisation
                    </button>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Type</th>
                            <th>Déclencheur</th>
                            <th>Action</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($automatisations as $auto): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($auto['nom']) ?></strong>
                                <?php if ($auto['description']): ?>
                                <br><small style="color: #9CA3AF;"><?= htmlspecialchars($auto['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $type_colors = [
                                    'soumission' => 'b-blue',
                                    'chantier' => 'b-purple',
                                    'email' => 'b-orange',
                                    'notification' => 'b-green'
                                ];
                                $badge_class = $type_colors[$auto['type']] ?? 'b-blue';
                                ?>
                                <span class="badge <?= $badge_class ?>"><?= ucfirst($auto['type']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($auto['declencheur']) ?></td>
                            <td><?= htmlspecialchars($auto['action_type']) ?></td>
                            <td>
                                <label class="switch">
                                    <input type="checkbox" <?= $auto['is_active'] ? 'checked' : '' ?> 
                                           onchange="toggleAutomation(<?= $auto['id'] ?>, this.checked)">
                                    <span class="slider"></span>
                                </label>
                            </td>
                            <td>
                                <button onclick='editAutomation(<?= json_encode($auto) ?>)' class="action-btn btn-edit" title="Modifier">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button onclick="deleteAutomation(<?= $auto['id'] ?>)" class="action-btn btn-delete" title="Supprimer">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-history"></i> Logs d'Exécution (20 derniers)</h3>
            </div>
            
            <?php if (empty($logs_recent)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-file-lines"></i>
                    <p>Aucun log disponible</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Automatisation</th>
                            <th>Entité</th>
                            <th>Statut</th>
                            <th>Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs_recent as $log): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($log['execution_time'])) ?></td>
                            <td><?= htmlspecialchars($log['auto_nom']) ?></td>
                            <td><?= $log['entity_type'] ?> #<?= $log['entity_id'] ?></td>
                            <td>
                                <?php
                                $status_badges = [
                                    'success' => 'b-green',
                                    'error' => 'b-red',
                                    'pending' => 'b-orange'
                                ];
                                $badge = $status_badges[$log['status']] ?? 'b-blue';
                                ?>
                                <span class="badge <?= $badge ?>"><?= ucfirst($log['status']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($log['message'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <!-- MODAL Automatisation -->
    <div id="modalAuto" class="modal">
        <div class="modal-card">
            <span class="modal-close" onclick="closeModal('modalAuto')">&times;</span>
            <h3 id="modalTitle" style="margin-bottom: 20px;">Nouvelle Automatisation</h3>
            
            <form id="formAuto" action="action_automatisation.php" method="POST">
                <input type="hidden" name="action" id="auto_action" value="create">
                <input type="hidden" name="id" id="auto_id">
                
                <div class="form-group">
                    <label class="form-label">Nom de l'automatisation *</label>
                    <input type="text" name="nom" id="auto_nom" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="auto_description" class="form-input" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Type *</label>
                    <select name="type" id="auto_type" class="form-select" required>
                        <option value="soumission">Soumission</option>
                        <option value="chantier">Chantier</option>
                        <option value="email">Email</option>
                        <option value="notification">Notification</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Déclencheur *</label>
                    <select name="declencheur" id="auto_declencheur" class="form-select" required>
                        <option value="nouveau_record">Nouveau record créé</option>
                        <option value="changement_statut">Changement de statut</option>
                        <option value="date_atteinte">Date atteinte</option>
                        <option value="manuel">Manuel</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Champ à vérifier</label>
                    <input type="text" name="condition_field" id="auto_condition_field" class="form-input" placeholder="Ex: statut_admin">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Valeur conditionnelle</label>
                    <input type="text" name="condition_value" id="auto_condition_value" class="form-input" placeholder="Ex: Nouveau">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Type d'action *</label>
                    <select name="action_type" id="auto_action_type" class="form-select" required>
                        <option value="send_email">Envoyer Email</option>
                        <option value="update_field">Mettre à jour un champ</option>
                        <option value="create_task">Créer une tâche</option>
                        <option value="notification">Notification interne</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Template Email</label>
                    <select name="email_template_id" id="auto_email_template" class="form-select">
                        <option value="">-- Aucun --</option>
                        <?php foreach ($templates as $tpl): ?>
                            <option value="<?= $tpl['code'] ?>"><?= htmlspecialchars($tpl['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Configuration JSON</label>
                    <textarea name="action_config" id="auto_action_config" class="form-input" rows="3" placeholder='{"to": "email@example.com"}'></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Ordre d'exécution</label>
                    <input type="number" name="ordre_execution" id="auto_ordre" class="form-input" value="0">
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" name="is_active" id="auto_is_active" value="1" checked>
                        <span class="form-label" style="margin: 0;">Activer l'automatisation</span>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-save"></i> Enregistrer
                </button>
            </form>
        </div>
    </div>

    <script>
        function closeModal(id) {
            document.getElementById(id).classList.remove('open');
        }

        function openNewAutomation() {
            document.getElementById('modalTitle').textContent = 'Nouvelle Automatisation';
            document.getElementById('auto_action').value = 'create';
            document.getElementById('formAuto').reset();
            document.getElementById('auto_id').value = '';
            document.getElementById('modalAuto').classList.add('open');
        }

        function editAutomation(data) {
            document.getElementById('modalTitle').textContent = 'Modifier l\'Automatisation';
            document.getElementById('auto_action').value = 'update';
            document.getElementById('auto_id').value = data.id;
            document.getElementById('auto_nom').value = data.nom;
            document.getElementById('auto_description').value = data.description || '';
            document.getElementById('auto_type').value = data.type;
            document.getElementById('auto_declencheur').value = data.declencheur;
            document.getElementById('auto_condition_field').value = data.condition_field || '';
            document.getElementById('auto_condition_value').value = data.condition_value || '';
            document.getElementById('auto_action_type').value = data.action_type;
            document.getElementById('auto_email_template').value = data.email_template_id || '';
            document.getElementById('auto_action_config').value = data.action_config || '';
            document.getElementById('auto_ordre').value = data.ordre_execution || 0;
            document.getElementById('auto_is_active').checked = data.is_active == 1;
            document.getElementById('modalAuto').classList.add('open');
        }

        function toggleAutomation(id, isActive) {
            fetch('action_automatisation.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=toggle&id=${id}&is_active=${isActive ? 1 : 0}`
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    alert('Statut mis à jour');
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }

        function deleteAutomation(id) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cette automatisation ?')) return;
            
            fetch('action_automatisation.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=delete&id=${id}`
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    alert('Automatisation supprimée');
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }

        window.onclick = e => { 
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('open');
            }
        };
    </script>

</body>
</html>
