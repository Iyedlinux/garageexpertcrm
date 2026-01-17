<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// Récupérer tous les statuts
$stmt = $pdo->query("SELECT * FROM statuts_suivi ORDER BY ordre, nom_statut");
$statuts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les templates
$stmt_templates = $pdo->query("SELECT * FROM templates_email_suivi ORDER BY statut_suivi");
$templates = $stmt_templates->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Statuts de Suivi - Garage Expert</title>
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
        body { font-family: 'Inter', sans-serif; background-color: var(--light); color: var(--text); }

        .header {
            background: white;
            padding: 20px 40px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .header h1 {
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px 40px;
        }

        .section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-secondary {
            background: var(--text-light);
            color: white;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th {
            background: var(--light);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #E5E7EB;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--light);
        }

        tr:hover {
            background: #F9FAFB;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            color: white;
        }

        .color-picker {
            width: 50px;
            height: 35px;
            border: 2px solid #ddd;
            border-radius: 6px;
            cursor: pointer;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            animation: slideDown 0.3s;
        }

        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--success);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            padding: 8px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .action-btn:hover {
            transform: scale(1.05);
        }

        .edit-btn {
            background: var(--info);
            color: white;
        }

        .delete-btn {
            background: #EF4444;
            color: white;
        }

        .back-btn {
            background: var(--text-light);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: var(--dark);
            transform: translateX(-5px);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-tags"></i> Gestion des Statuts de Suivi</h1>
    </div>

    <div class="container">
        <a href="dashboard_FINAL.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Retour au Dashboard
        </a>

        <!-- Section Statuts -->
        <div class="section">
            <div class="section-title">
                <span><i class="fas fa-list"></i> Statuts de Suivi</span>
                <button class="btn btn-primary" onclick="openModal('modalAjoutStatut')">
                    <i class="fas fa-plus"></i> Ajouter un Statut
                </button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Ordre</th>
                        <th>Statut</th>
                        <th>Description</th>
                        <th>Couleur</th>
                        <th>Email associé</th>
                        <th>Actif</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($statuts as $statut): ?>
                    <tr>
                        <td><?= $statut['ordre'] ?></td>
                        <td>
                            <span class="status-badge" style="background-color: <?= htmlspecialchars($statut['couleur']) ?>">
                                <?= htmlspecialchars($statut['nom_statut']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($statut['description']) ?></td>
                        <td>
                            <input type="color" value="<?= htmlspecialchars($statut['couleur']) ?>" class="color-picker" disabled>
                        </td>
                        <td>
                            <?php
                            $template_associe = array_filter($templates, function($t) use ($statut) {
                                return $t['statut_suivi'] == $statut['nom_statut'];
                            });
                            echo !empty($template_associe) ? '✅ Configuré' : '❌ Aucun';
                            ?>
                        </td>
                        <td>
                            <label class="toggle-switch">
                                <input type="checkbox" <?= $statut['actif'] ? 'checked' : '' ?> 
                                       onchange="toggleStatut(<?= $statut['id'] ?>, this.checked)">
                                <span class="slider"></span>
                            </label>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="action-btn edit-btn" onclick="editStatut(<?= $statut['id'] ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn delete-btn" onclick="deleteStatut(<?= $statut['id'] ?>, '<?= htmlspecialchars($statut['nom_statut']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Section Templates Email -->
        <div class="section">
            <div class="section-title">
                <span><i class="fas fa-envelope"></i> Templates d'Email Automatiques</span>
                <button class="btn btn-primary" onclick="openModal('modalAjoutTemplate')">
                    <i class="fas fa-plus"></i> Ajouter un Template
                </button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Statut</th>
                        <th>Nom du Template</th>
                        <th>Sujet</th>
                        <th>Actif</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $template): ?>
                    <tr>
                        <td><?= htmlspecialchars($template['statut_suivi']) ?></td>
                        <td><?= htmlspecialchars($template['nom_template']) ?></td>
                        <td><?= htmlspecialchars($template['sujet']) ?></td>
                        <td>
                            <label class="toggle-switch">
                                <input type="checkbox" <?= $template['actif'] ? 'checked' : '' ?> 
                                       onchange="toggleTemplate(<?= $template['id'] ?>, this.checked)">
                                <span class="slider"></span>
                            </label>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="action-btn edit-btn" onclick="editTemplate(<?= $template['id'] ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn" style="background: var(--warning); color: white;" 
                                        onclick="previewTemplate(<?= $template['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Ajout Statut -->
    <div id="modalAjoutStatut" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('modalAjoutStatut')">&times;</span>
            <h2 style="margin-bottom: 20px; color: var(--dark);">
                <i class="fas fa-plus-circle"></i> Ajouter un Nouveau Statut
            </h2>
            <form id="formAjoutStatut">
                <div class="form-group">
                    <label>Nom du Statut *</label>
                    <input type="text" name="nom_statut" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"></textarea>
                </div>
                <div class="form-group">
                    <label>Couleur</label>
                    <input type="color" name="couleur" value="#3B82F6">
                </div>
                <div class="form-group">
                    <label>Ordre d'affichage</label>
                    <input type="number" name="ordre" value="0">
                </div>
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 10px;">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Ajout Template -->
    <div id="modalAjoutTemplate" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('modalAjoutTemplate')">&times;</span>
            <h2 style="margin-bottom: 20px; color: var(--dark);">
                <i class="fas fa-envelope-open"></i> Ajouter un Template Email
            </h2>
            <form id="formAjoutTemplate">
                <div class="form-group">
                    <label>Statut Associé *</label>
                    <select name="statut_suivi" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($statuts as $statut): ?>
                        <option value="<?= htmlspecialchars($statut['nom_statut']) ?>">
                            <?= htmlspecialchars($statut['nom_statut']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nom du Template *</label>
                    <input type="text" name="nom_template" required>
                </div>
                <div class="form-group">
                    <label>Sujet de l'Email *</label>
                    <input type="text" name="sujet" required>
                </div>
                <div class="form-group">
                    <label>Corps de l'Email (HTML) *</label>
                    <textarea name="corps_html" rows="10" required></textarea>
                    <small style="color: var(--text-light);">
                        Variables disponibles : {nom_client}, {numero_soumission}, {nouveau_statut}, {date}
                    </small>
                </div>
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 10px;">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        function toggleStatut(id, actif) {
            fetch('action_gestion_suivi.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=toggle_statut&id=${id}&actif=${actif ? 1 : 0}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Statut mis à jour');
                } else {
                    alert('Erreur: ' + data.error);
                }
            });
        }

        function toggleTemplate(id, actif) {
            fetch('action_gestion_suivi.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=toggle_template&id=${id}&actif=${actif ? 1 : 0}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Template mis à jour');
                } else {
                    alert('Erreur: ' + data.error);
                }
            });
        }

        document.getElementById('formAjoutStatut').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'ajouter_statut');
            
            fetch('action_gestion_suivi.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Statut ajouté avec succès');
                    location.reload();
                } else {
                    alert('Erreur: ' + data.error);
                }
            });
        });

        document.getElementById('formAjoutTemplate').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'ajouter_template');
            
            fetch('action_gestion_suivi.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Template ajouté avec succès');
                    location.reload();
                } else {
                    alert('Erreur: ' + data.error);
                }
            });
        });
    </script>
</body>
</html>
