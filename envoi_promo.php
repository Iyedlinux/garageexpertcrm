<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// Récupérer le template si spécifié
$selected_template = null;
if (isset($_GET['template_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM email_templates_promo WHERE id = ? AND actif = 1");
    $stmt->execute([$_GET['template_id']]);
    $selected_template = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer tous les templates actifs
$templates = $pdo->query("SELECT * FROM email_templates_promo WHERE actif = 1 ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques de clients
try {
    $stats = [
        'total_clients' => $pdo->query("SELECT COUNT(DISTINCT email) FROM soumissions")->fetchColumn(),
        'nouveaux' => $pdo->query("SELECT COUNT(*) FROM soumissions WHERE statut_admin = 'Nouveau'")->fetchColumn(),
        'envoyes' => $pdo->query("SELECT COUNT(*) FROM soumissions WHERE statut_admin LIKE '%Envoyé%'")->fetchColumn(),
        'contrats' => $pdo->query("SELECT COUNT(*) FROM soumissions WHERE statut_admin = 'Contrat'")->fetchColumn(),
    ];
    
    // Statistiques par source
    $sources = $pdo->query("
        SELECT source_connaissance, COUNT(*) as count 
        FROM soumissions 
        WHERE source_connaissance IS NOT NULL 
        GROUP BY source_connaissance
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques par statut
    $statuts = $pdo->query("
        SELECT statut_admin, COUNT(*) as count 
        FROM soumissions 
        GROUP BY statut_admin
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $stats = ['total_clients' => 0, 'nouveaux' => 0, 'envoyes' => 0, 'contrats' => 0];
    $sources = [];
    $statuts = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Envoi Email Promotionnel | Garage Expert</title>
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
        
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
        }
        
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #E5E7EB;
            color: var(--primary);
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
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #E5E7EB;
            border-radius: 8px;
            font-size: 15px;
            transition: 0.3s;
        }
        
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .filter-section {
            background: #F9FAFB;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .filter-section h3 {
            margin: 0 0 15px 0;
            font-size: 16px;
            color: #374151;
        }
        
        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: white;
            border-radius: 6px;
            transition: 0.2s;
        }
        
        .checkbox-item:hover {
            background: #F3F4F6;
        }
        
        .checkbox-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .checkbox-item label {
            margin: 0;
            cursor: pointer;
            flex: 1;
            font-weight: 400;
        }
        
        .count-badge {
            background: var(--primary);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .stats-sidebar {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .stat-item {
            padding: 15px;
            background: #F9FAFB;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .stat-item .label {
            font-size: 13px;
            color: #6B7280;
            margin-bottom: 5px;
        }
        
        .stat-item .value {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .preview-box {
            background: #F9FAFB;
            border: 2px dashed #D1D5DB;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .preview-box h4 {
            margin: 0 0 15px 0;
            color: #374151;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
            width: 100%;
            justify-content: center;
            margin-top: 20px;
        }
        
        .btn-primary:hover { 
            background: var(--primary-dark); 
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(211, 47, 47, 0.3);
        }
        
        .btn-primary:disabled {
            background: #9CA3AF;
            cursor: not-allowed;
            transform: none;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-info {
            background: #DBEAFE;
            color: #1E40AF;
            border-left: 4px solid #3B82F6;
        }
        
        .alert-warning {
            background: #FEF3C7;
            color: #92400E;
            border-left: 4px solid #F59E0B;
        }
        
        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border-left: 4px solid #10B981;
        }
        
        .recipient-list {
            background: white;
            border: 1px solid #E5E7EB;
            border-radius: 6px;
            padding: 15px;
            max-height: 200px;
            overflow-y: auto;
            font-size: 14px;
            line-height: 1.8;
        }
        
        .select-all-btn {
            background: var(--info);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin-bottom: 10px;
            transition: 0.3s;
        }
        
        .select-all-btn:hover {
            background: #2563eb;
        }
        
        /* Loading spinner */
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .progress-bar {
            background: #E5E7EB;
            border-radius: 8px;
            height: 30px;
            overflow: hidden;
            margin-top: 15px;
            display: none;
        }
        
        .progress-fill {
            background: linear-gradient(90deg, var(--primary), var(--success));
            height: 100%;
            width: 0%;
            transition: width 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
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
                <i class="fas fa-paper-plane"></i>
                Envoi d'Email Promotionnel
            </h1>
            <p style="margin: 10px 0 0 0; color: #666;">Sélectionnez votre template et les destinataires</p>
        </div>
        
        <div class="main-grid">
            <div>
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-envelope"></i> Sélection du Template
                    </div>
                    
                    <div class="form-group">
                        <label>Template à envoyer *</label>
                        <select id="template_id" required onchange="loadTemplatePreview()">
                            <option value="">-- Sélectionnez un template --</option>
                            <?php foreach ($templates as $tpl): ?>
                                <option value="<?= $tpl['id'] ?>" 
                                        <?= $selected_template && $selected_template['id'] == $tpl['id'] ? 'selected' : '' ?>
                                        data-sujet="<?= htmlspecialchars($tpl['sujet']) ?>"
                                        data-corps="<?= htmlspecialchars($tpl['corps']) ?>">
                                    <?= htmlspecialchars($tpl['nom']) ?> (<?= ucfirst($tpl['categorie']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="preview-box" id="templatePreview">
                        <h4><i class="fas fa-eye"></i> Aperçu du template</h4>
                        <p style="color: #6B7280;">Sélectionnez un template pour voir l'aperçu</p>
                    </div>
                </div>
                
                <div class="form-section" style="margin-top: 30px;">
                    <div class="section-title">
                        <i class="fas fa-filter"></i> Filtres de Destinataires
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Sélectionnez les catégories de clients qui recevront cet email
                    </div>
                    
                    <!-- Filtre par Statut -->
                    <div class="filter-section">
                        <h3><i class="fas fa-tag"></i> Filtrer par Statut</h3>
                        <button class="select-all-btn" onclick="toggleAll('statut')">
                            <i class="fas fa-check-double"></i> Tout sélectionner
                        </button>
                        <div class="checkbox-group" id="statut-filters">
                            <?php foreach ($statuts as $statut): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" 
                                           id="statut_<?= md5($statut['statut_admin']) ?>" 
                                           name="statut[]" 
                                           value="<?= htmlspecialchars($statut['statut_admin']) ?>"
                                           onchange="updateRecipientCount()">
                                    <label for="statut_<?= md5($statut['statut_admin']) ?>">
                                        <?= htmlspecialchars($statut['statut_admin']) ?>
                                    </label>
                                    <span class="count-badge"><?= $statut['count'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Filtre par Source -->
                    <div class="filter-section">
                        <h3><i class="fas fa-bullhorn"></i> Filtrer par Source de Connaissance</h3>
                        <button class="select-all-btn" onclick="toggleAll('source')">
                            <i class="fas fa-check-double"></i> Tout sélectionner
                        </button>
                        <div class="checkbox-group" id="source-filters">
                            <?php foreach ($sources as $source): ?>
                                <?php if ($source['source_connaissance']): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" 
                                           id="source_<?= md5($source['source_connaissance']) ?>" 
                                           name="source[]" 
                                           value="<?= htmlspecialchars($source['source_connaissance']) ?>"
                                           onchange="updateRecipientCount()">
                                    <label for="source_<?= md5($source['source_connaissance']) ?>">
                                        <?= htmlspecialchars($source['source_connaissance']) ?>
                                    </label>
                                    <span class="count-badge"><?= $source['count'] ?></span>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Filtre par Date -->
                    <div class="filter-section">
                        <h3><i class="fas fa-calendar"></i> Filtrer par Date de Soumission</h3>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label>Du</label>
                                <input type="date" id="date_debut" onchange="updateRecipientCount()">
                            </div>
                            <div class="form-group">
                                <label>Au</label>
                                <input type="date" id="date_fin" onchange="updateRecipientCount()">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Option Emails uniques -->
                    <div class="filter-section">
                        <div class="checkbox-item">
                            <input type="checkbox" id="unique_emails" checked onchange="updateRecipientCount()">
                            <label for="unique_emails">
                                Envoyer seulement un email par adresse (éviter les doublons)
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar Stats -->
            <div class="stats-sidebar">
                <div class="section-title" style="margin-bottom: 20px;">
                    <i class="fas fa-users"></i> Destinataires
                </div>
                
                <div class="stat-item">
                    <div class="label">Clients correspondants</div>
                    <div class="value" id="recipient-count">0</div>
                </div>
                
                <div class="alert alert-warning" id="no-recipients-warning" style="display: none;">
                    <i class="fas fa-exclamation-triangle"></i>
                    Aucun destinataire sélectionné
                </div>
                
                <div id="recipient-preview" style="margin-top: 20px; display: none;">
                    <h4 style="margin-bottom: 10px; color: #374151;">
                        <i class="fas fa-list"></i> Aperçu des destinataires
                    </h4>
                    <div class="recipient-list" id="recipient-list"></div>
                </div>
                
                <button class="btn-primary" id="sendBtn" onclick="sendEmails()" disabled>
                    <i class="fas fa-paper-plane"></i>
                    Envoyer les Emails
                </button>
                
                <div class="progress-bar" id="progressBar">
                    <div class="progress-fill" id="progressFill">0%</div>
                </div>
                
                <div id="result-message" style="margin-top: 20px;"></div>
            </div>
        </div>
    </div>
    
    <script>
        let allClients = [];
        
        // Charger l'aperçu du template
        function loadTemplatePreview() {
            const select = document.getElementById('template_id');
            const option = select.options[select.selectedIndex];
            const preview = document.getElementById('templatePreview');
            
            if (option.value) {
                const sujet = option.dataset.sujet;
                const corps = option.dataset.corps;
                
                preview.innerHTML = `
                    <h4><i class="fas fa-eye"></i> Aperçu du template</h4>
                    <div style="background: white; padding: 15px; border-radius: 6px; margin-top: 10px;">
                        <div style="font-weight: 600; margin-bottom: 10px; color: #374151;">
                            <i class="fas fa-envelope"></i> Sujet: ${sujet}
                        </div>
                        <div style="border-top: 1px solid #E5E7EB; padding-top: 10px; max-height: 300px; overflow-y: auto;">
                            ${corps}
                        </div>
                    </div>
                `;
            } else {
                preview.innerHTML = `
                    <h4><i class="fas fa-eye"></i> Aperçu du template</h4>
                    <p style="color: #6B7280;">Sélectionnez un template pour voir l'aperçu</p>
                `;
            }
        }
        
        // Tout sélectionner/déselectionner
        function toggleAll(type) {
            const checkboxes = document.querySelectorAll(`#${type}-filters input[type="checkbox"]`);
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            checkboxes.forEach(cb => cb.checked = !allChecked);
            updateRecipientCount();
        }
        
        // Mettre à jour le nombre de destinataires
        function updateRecipientCount() {
            const formData = new FormData();
            formData.append('action', 'count');
            
            // Statuts
            document.querySelectorAll('input[name="statut[]"]:checked').forEach(cb => {
                formData.append('statuts[]', cb.value);
            });
            
            // Sources
            document.querySelectorAll('input[name="source[]"]:checked').forEach(cb => {
                formData.append('sources[]', cb.value);
            });
            
            // Dates
            const dateDebut = document.getElementById('date_debut').value;
            const dateFin = document.getElementById('date_fin').value;
            if (dateDebut) formData.append('date_debut', dateDebut);
            if (dateFin) formData.append('date_fin', dateFin);
            
            // Emails uniques
            formData.append('unique_emails', document.getElementById('unique_emails').checked ? '1' : '0');
            
            fetch('action_envoi_promo.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const count = data.count || 0;
                document.getElementById('recipient-count').textContent = count;
                
                const sendBtn = document.getElementById('sendBtn');
                const warning = document.getElementById('no-recipients-warning');
                const preview = document.getElementById('recipient-preview');
                const recipientList = document.getElementById('recipient-list');
                
                if (count > 0) {
                    sendBtn.disabled = false;
                    warning.style.display = 'none';
                    preview.style.display = 'block';
                    
                    // Afficher les premiers emails
                    if (data.emails) {
                        const emails = data.emails.slice(0, 10);
                        recipientList.innerHTML = emails.map(e => 
                            `<div><i class="fas fa-envelope"></i> ${e.nom} (${e.email})</div>`
                        ).join('');
                        
                        if (data.emails.length > 10) {
                            recipientList.innerHTML += `<div style="margin-top: 10px; color: #6B7280; font-style: italic;">
                                ... et ${data.emails.length - 10} autres destinataires
                            </div>`;
                        }
                    }
                } else {
                    sendBtn.disabled = true;
                    warning.style.display = 'flex';
                    preview.style.display = 'none';
                }
                
                allClients = data.emails || [];
            })
            .catch(error => {
                console.error('Erreur:', error);
            });
        }
        
        // Envoyer les emails
        function sendEmails() {
            const templateId = document.getElementById('template_id').value;
            
            if (!templateId) {
                alert('Veuillez sélectionner un template');
                return;
            }
            
            if (allClients.length === 0) {
                alert('Aucun destinataire sélectionné');
                return;
            }
            
            if (!confirm(`Êtes-vous sûr de vouloir envoyer cet email à ${allClients.length} destinataire(s) ?`)) {
                return;
            }
            
            const sendBtn = document.getElementById('sendBtn');
            const progressBar = document.getElementById('progressBar');
            const progressFill = document.getElementById('progressFill');
            const resultMessage = document.getElementById('result-message');
            
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
            progressBar.style.display = 'block';
            resultMessage.innerHTML = '';
            
            let sent = 0;
            let errors = 0;
            
            // Fonction récursive pour envoyer les emails un par un
            function sendNext(index) {
                if (index >= allClients.length) {
                    // Terminé
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="fas fa-check"></i> Envoi terminé';
                    
                    resultMessage.innerHTML = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong>Envoi terminé !</strong><br>
                                ${sent} email(s) envoyé(s) avec succès<br>
                                ${errors} erreur(s)
                            </div>
                        </div>
                    `;
                    
                    setTimeout(() => {
                        sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Envoyer les Emails';
                    }, 3000);
                    
                    return;
                }
                
                const client = allClients[index];
                const formData = new FormData();
                formData.append('action', 'send');
                formData.append('template_id', templateId);
                formData.append('email', client.email);
                formData.append('nom', client.nom || '');
                formData.append('telephone', client.telephone || '');
                
                fetch('action_envoi_promo.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        sent++;
                    } else {
                        errors++;
                    }
                    
                    const progress = Math.round(((index + 1) / allClients.length) * 100);
                    progressFill.style.width = progress + '%';
                    progressFill.textContent = progress + '%';
                    
                    // Continuer avec le suivant
                    sendNext(index + 1);
                })
                .catch(error => {
                    errors++;
                    console.error('Erreur:', error);
                    sendNext(index + 1);
                });
            }
            
            // Commencer l'envoi
            sendNext(0);
        }
        
        // Charger l'aperçu au chargement si un template est sélectionné
        document.addEventListener('DOMContentLoaded', function() {
            loadTemplatePreview();
            updateRecipientCount();
        });
    </script>
</body>
</html>
