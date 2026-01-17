<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// Récupérer tous les templates
try {
    $stmt = $pdo->query("
        SELECT t.*, 
               COALESCE(s.total_envoyes, 0) as total_envoyes,
               COALESCE(s.total_erreurs, 0) as total_erreurs,
               s.derniere_campagne
        FROM email_templates_promo t
        LEFT JOIN email_promo_stats s ON t.id = s.template_id
        ORDER BY t.date_creation DESC
    ");
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur: " . $e->getMessage();
    $templates = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Templates Emails Promotionnels | Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #D32F2F;
            --primary-dark: #b71c1c;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --info: #3B82F6;
            --dark: #1F2937;
            --light: #F3F4F6;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--light); color: #333; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        
        .page-header { 
            background: white; 
            padding: 30px; 
            border-radius: 12px; 
            margin-bottom: 30px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-header h1 { 
            margin: 0; 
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
            transition: 0.3s; 
        }
        .btn-back:hover { background: #e0e0e0; }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
        }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }
        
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
        .stat-card h3 { margin: 0 0 10px 0; color: #666; font-size: 14px; font-weight: 500; }
        .stat-card .stat-value { font-size: 36px; font-weight: 700; margin: 10px 0; }
        
        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        .template-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: 0.3s;
            position: relative;
        }
        .template-card:hover { transform: translateY(-5px); box-shadow: 0 4px 16px rgba(0,0,0,0.15); }
        
        .template-header {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .template-header.promotion { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .template-header.information { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .template-header.evenement { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .template-header.maintenance { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
        
        .template-header h3 { margin: 0 0 5px 0; font-size: 20px; }
        .template-header .sujet { font-size: 14px; opacity: 0.9; }
        
        .template-body {
            padding: 20px;
        }
        
        .template-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .template-stats .stat {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
        }
        
        .template-preview {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            max-height: 150px;
            overflow: hidden;
            position: relative;
            font-size: 13px;
            line-height: 1.6;
        }
        
        .template-preview::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 50px;
            background: linear-gradient(transparent, #f9fafb);
        }
        
        .template-actions {
            display: flex;
            gap: 10px;
            justify-content: space-between;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.3s;
            flex: 1;
            justify-content: center;
        }
        
        .btn-edit { background: var(--info); color: white; }
        .btn-edit:hover { background: #2563eb; }
        
        .btn-send { background: var(--success); color: white; }
        .btn-send:hover { background: #059669; }
        
        .btn-delete { background: var(--danger); color: white; }
        .btn-delete:hover { background: #dc2626; }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }
        
        input:checked + .slider { background-color: var(--success); }
        input:checked + .slider:before { transform: translateX(26px); }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-active { background: #D1FAE5; color: #065F46; }
        .badge-inactive { background: #FEE2E2; color: #991B1B; }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 0;
            border-radius: 12px;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            background: var(--primary);
            color: white;
            padding: 25px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 { margin: 0; font-size: 24px; }
        
        .close {
            color: white;
            font-size: 32px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
            transition: 0.3s;
        }
        .close:hover { transform: rotate(90deg); }
        
        .modal-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #E5E7EB;
            border-radius: 8px;
            font-size: 15px;
            transition: 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-group textarea {
            min-height: 300px;
            font-family: 'Courier New', monospace;
        }
        
        .variables-help {
            background: #FEF3C7;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 14px;
        }
        
        .variables-help strong { color: #92400E; }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #9CA3AF;
        }
        
        .empty-state i { font-size: 64px; margin-bottom: 20px; }
        .empty-state h3 { margin-bottom: 10px; color: #6B7280; }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>
        
        <div class="page-header">
            <div>
                <h1>
                    <i class="fas fa-envelope"></i>
                    Templates Emails Promotionnels
                </h1>
                <p style="margin: 10px 0 0 0; color: #666;">Créez et gérez vos templates d'emails marketing</p>
            </div>
            <button class="btn-primary" onclick="openCreateModal()">
                <i class="fas fa-plus"></i>
                Nouveau Template
            </button>
        </div>
        
        <?php
        // Calculer les statistiques
        $total_templates = count($templates);
        $templates_actifs = count(array_filter($templates, fn($t) => $t['actif']));
        $total_envoyes = array_sum(array_column($templates, 'total_envoyes'));
        $total_erreurs = array_sum(array_column($templates, 'total_erreurs'));
        ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Templates</h3>
                <div class="stat-value" style="color: var(--primary);"><?= $total_templates ?></div>
            </div>
            <div class="stat-card">
                <h3>Templates Actifs</h3>
                <div class="stat-value" style="color: var(--success);"><?= $templates_actifs ?></div>
            </div>
            <div class="stat-card">
                <h3>Emails Envoyés</h3>
                <div class="stat-value" style="color: var(--info);"><?= number_format($total_envoyes) ?></div>
            </div>
            <div class="stat-card">
                <h3>Taux de Succès</h3>
                <div class="stat-value" style="color: var(--success);">
                    <?= $total_envoyes > 0 ? round((($total_envoyes - $total_erreurs) / $total_envoyes) * 100, 1) : 100 ?>%
                </div>
            </div>
        </div>
        
        <?php if (empty($templates)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Aucun template d'email</h3>
                <p>Créez votre premier template pour commencer vos campagnes promotionnelles</p>
                <button class="btn-primary" onclick="openCreateModal()" style="margin-top: 20px;">
                    <i class="fas fa-plus"></i> Créer un template
                </button>
            </div>
        <?php else: ?>
            <div class="templates-grid">
                <?php foreach ($templates as $template): ?>
                    <div class="template-card">
                        <div class="template-header <?= strtolower($template['categorie']) ?>">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <h3><?= htmlspecialchars($template['nom']) ?></h3>
                                    <div class="sujet"><?= htmlspecialchars($template['sujet']) ?></div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" 
                                           <?= $template['actif'] ? 'checked' : '' ?> 
                                           onchange="toggleTemplate(<?= $template['id'] ?>, this.checked)">
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="template-body">
                            <div class="template-stats">
                                <div class="stat">
                                    <i class="fas fa-paper-plane"></i>
                                    <span><?= number_format($template['total_envoyes']) ?> envoyés</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <span><?= number_format($template['total_erreurs']) ?> erreurs</span>
                                </div>
                            </div>
                            
                            <div class="template-preview">
                                <?= substr(strip_tags($template['corps']), 0, 200) ?>...
                            </div>
                            
                            <div style="margin-bottom: 15px;">
                                <span class="badge <?= $template['actif'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $template['actif'] ? 'Actif' : 'Inactif' ?>
                                </span>
                                <span style="margin-left: 10px; font-size: 13px; color: #6B7280;">
                                    <?= ucfirst($template['categorie']) ?>
                                </span>
                            </div>
                            
                            <div class="template-actions">
                                <button class="btn btn-edit" onclick="editTemplate(<?= htmlspecialchars(json_encode($template)) ?>)">
                                    <i class="fas fa-edit"></i> Modifier
                                </button>
                                <button class="btn btn-send" onclick="window.location.href='envoi_promo.php?template_id=<?= $template['id'] ?>'">
                                    <i class="fas fa-paper-plane"></i> Envoyer
                                </button>
                                <button class="btn btn-delete" onclick="deleteTemplate(<?= $template['id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Modal Création/Édition -->
    <div id="templateModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Nouveau Template Email</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="templateForm" onsubmit="saveTemplate(event)">
                    <input type="hidden" id="template_id" name="template_id">
                    
                    <div class="form-group">
                        <label>Nom du Template *</label>
                        <input type="text" id="nom" name="nom" required placeholder="Ex: Promotion Été 2024">
                    </div>
                    
                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select id="categorie" name="categorie" required>
                            <option value="promotion">Promotion</option>
                            <option value="information">Information</option>
                            <option value="evenement">Événement</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Sujet de l'Email *</label>
                        <input type="text" id="sujet" name="sujet" required placeholder="Ex: 🎉 Promotion exclusive - 20% de rabais">
                    </div>
                    
                    <div class="form-group">
                        <label>Corps de l'Email (HTML) *</label>
                        <textarea id="corps" name="corps" required placeholder="Utilisez du HTML pour formater votre email"></textarea>
                        
                        <div class="variables-help">
                            <strong>Variables disponibles:</strong><br>
                            <code>{nom}</code> - Nom du client<br>
                            <code>{email}</code> - Email du client<br>
                            <code>{telephone}</code> - Téléphone du client<br>
                            <code>{date}</code> - Date du jour
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" class="btn" onclick="closeModal()" style="background: #6B7280; color: white;">
                            Annuler
                        </button>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i>
                            Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function openCreateModal() {
            document.getElementById('templateForm').reset();
            document.getElementById('template_id').value = '';
            document.getElementById('modalTitle').textContent = 'Nouveau Template Email';
            document.getElementById('templateModal').style.display = 'block';
        }
        
        function editTemplate(template) {
            document.getElementById('template_id').value = template.id;
            document.getElementById('nom').value = template.nom;
            document.getElementById('categorie').value = template.categorie;
            document.getElementById('sujet').value = template.sujet;
            document.getElementById('corps').value = template.corps;
            document.getElementById('modalTitle').textContent = 'Modifier le Template';
            document.getElementById('templateModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('templateModal').style.display = 'none';
        }
        
        function saveTemplate(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            fetch('action_template_promo.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Template enregistré avec succès !');
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                alert('Erreur lors de l\'enregistrement');
                console.error(error);
            });
        }
        
        function toggleTemplate(id, actif) {
            fetch('action_template_promo.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=toggle&id=${id}&actif=${actif ? 1 : 0}`
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    alert('Erreur lors de la modification du statut');
                    location.reload();
                }
            });
        }
        
        function deleteTemplate(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce template ?')) {
                fetch('action_template_promo.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=delete&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Template supprimé !');
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }
        
        // Fermer modal en cliquant en dehors
        window.onclick = function(event) {
            const modal = document.getElementById('templateModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
