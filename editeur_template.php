<?php
session_start();
require_once 'db.php';
require_once 'email_variables_config.php';

// Vérifier la session
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit;
}

// Récupérer l'ID du template
$template_id = $_GET['id'] ?? null;
if (!$template_id) {
    header("Location: templates_emails.php");
    exit;
}

// Récupérer le template
$stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
$stmt->execute([$template_id]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$template) {
    header("Location: templates_emails.php");
    exit;
}

// Récupérer les variables pour cette catégorie
$variables = getVariablesForCategorie($template['categorie']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditeur: <?= htmlspecialchars($template['nom']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- 🔧 TinyMCE au lieu de Quill.js -->
    <script src="https://cdn.tiny.cloud/1/m3qnx44ees25dig4iw8qebr3bwvwu1rhzy9ujczfhc0il1v0/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #F8FAFC;
            color: #1E293B;
            min-height: 100vh;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 40px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #E2E8F0;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #0F172A;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(16, 185, 129, 0.4);
        }

        .btn-secondary {
            background: #E2E8F0;
            color: #1E293B;
            border: 1px solid #CBD5E1;
        }

        .btn-secondary:hover {
            background: #CBD5E1;
        }

        .editor-layout {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
        }

        .editor-main {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .editor-sidebar {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 25px;
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            position: sticky;
            top: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: #0F172A;
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            color: #1E293B;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3B82F6;
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .help-text {
            display: block;
            font-size: 12px;
            color: #64748B;
            margin-top: 5px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }

        .alert-info {
            background: rgba(59, 130, 246, 0.1);
            border-color: #3B82F6;
            color: #1E40AF;
        }

        .variables-section {
            margin-top: 30px;
        }

        .variables-section h3 {
            font-size: 16px;
            font-weight: 700;
            color: #0F172A;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-variables {
            margin-bottom: 15px;
        }

        .search-variables input {
            width: 100%;
            padding: 10px 15px;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            font-size: 13px;
        }

        .variable-item {
            background: #F8FAFC;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid #E2E8F0;
        }

        .variable-item:hover {
            background: #EFF6FF;
            border-color: #3B82F6;
            transform: translateX(5px);
        }

        .variable-code {
            font-family: 'Courier New', monospace;
            color: #3B82F6;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 4px;
        }

        .variable-desc {
            font-size: 12px;
            color: #64748B;
        }

        .copy-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #10B981;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
            display: none;
            align-items: center;
            gap: 10px;
            z-index: 10000;
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .examples-section {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }

        .examples-section h4 {
            color: #92400E;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .example-item {
            margin-bottom: 12px;
            font-size: 13px;
            color: #78350F;
        }

        .example-item strong {
            color: #92400E;
        }

        .example-item code {
            background: #FFFFFF;
            padding: 3px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #B45309;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>📝 Éditeur de Template</h1>
            <div class="header-actions">
                <a href="templates_emails.php" class="btn btn-secondary">
                    ← Retour
                </a>
                <button type="button" onclick="saveTemplate()" class="btn btn-primary">
                    💾 Sauvegarder
                </button>
            </div>
        </div>

        <!-- ALERT INFO -->
        <div class="alert alert-info">
            <strong>💡 Conseil :</strong> Utilisez les variables de la sidebar pour personnaliser vos emails. Cliquez sur une variable pour la copier, puis collez-la avec Ctrl+V dans l'éditeur.
        </div>

        <!-- LAYOUT -->
        <div class="editor-layout">
            <!-- MAIN EDITOR -->
            <div class="editor-main">
                <form id="templateForm">
                    <input type="hidden" name="id" value="<?= $template['id'] ?>">

                    <div class="form-group">
                        <label>
                            Nom du template
                        </label>
                        <input 
                            type="text" 
                            name="nom" 
                            value="<?= htmlspecialchars($template['nom']) ?>" 
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>
                            Sujet de l'email
                            <span class="help-text">Vous pouvez utiliser des variables ici aussi! Ex: Soumission #{{numero_soumission}} pour {{nom}}</span>
                        </label>
                        <input 
                            type="text" 
                            name="sujet" 
                            value="<?= htmlspecialchars($template['sujet']) ?>" 
                            placeholder="Ex: Confirmation - {{nom}}"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>
                            Corps de l'email
                        </label>
                        <!-- 🔧 TinyMCE Editor -->
                        <textarea id="tinymce-editor" name="corps"><?= htmlspecialchars($template['corps']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            Description (optionnelle)
                            <span class="help-text">Note interne pour expliquer l'utilisation de ce template</span>
                        </label>
                        <textarea name="description" rows="3"><?= htmlspecialchars($template['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="actif" value="1" <?= $template['actif'] ? 'checked' : '' ?>>
                            Template actif
                        </label>
                    </div>
                </form>

                <!-- EXEMPLES -->
                <div class="examples-section">
                    <h4>💡 Exemples d'utilisation des variables</h4>
                    
                    <div class="example-item">
                        <strong>Dans le sujet:</strong>
                        <code>Soumission #{{numero_soumission}} - {{nom}}</code>
                    </div>

                    <div class="example-item">
                        <strong>Résultat du sujet:</strong>
                        <code>Soumission #SOUM-2025-001 - Jean Tremblay</code>
                    </div>

                    <div class="example-item">
                        <strong>Dans le corps:</strong>
                        <code>&lt;p&gt;Bonjour {{nom}},&lt;/p&gt;<br>&lt;p&gt;Votre soumission #{{numero_soumission}} d'un montant de {{montant_total}} est prête.&lt;/p&gt;</code>
                    </div>

                    <div class="example-item">
                        <strong>Résultat du corps:</strong>
                        <code>&lt;p&gt;Bonjour Jean Tremblay,&lt;/p&gt;<br>&lt;p&gt;Votre soumission #SOUM-2025-001 d'un montant de 45,000 $ est prête.&lt;/p&gt;</code>
                    </div>
                </div>
            </div>

            <!-- SIDEBAR VARIABLES -->
            <div class="editor-sidebar">
                <div class="search-variables">
                    <input type="text" id="searchVariables" placeholder="🔍 Rechercher une variable...">
                </div>

                <?= renderVariablesHTML($template['categorie']) ?>
            </div>
        </div>
    </div>

    <!-- NOTIFICATION -->
    <div id="copyNotification" class="copy-notification">
        <span>✅</span>
        <span id="notificationText">Variable copiée!</span>
    </div>

    <script>
        // ======================================
        // INITIALISATION TINYMCE
        // ======================================
        
        tinymce.init({
            selector: '#tinymce-editor',
            height: 500,
            menubar: false,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic forecolor backcolor | alignleft aligncenter ' +
                'alignright alignjustify | bullist numlist outdent indent | ' +
                'removeformat | table | link | code | help',
            content_style: 'body { font-family:Inter,Arial,sans-serif; font-size:14px }',
            
            // 🔧 IMPORTANT: Ne pas encoder les accolades
            entity_encoding: 'raw',
            
            // 🔧 Permettre tous les éléments HTML
            valid_elements: '*[*]',
            extended_valid_elements: '*[*]',
            
            // 🔧 Ne pas convertir les URLs
            convert_urls: false,
            
            // 🔧 Préserver les balises vides
            remove_trailing_brs: false,
            
            // 🔧 CRITIQUE: Ne pas toucher aux accolades
            protect: [
                /\{\{[\s\S]*?\}\}/g  // Protège {{variable}}
            ],
            
            setup: function(editor) {
                editor.on('init', function() {
                    console.log('TinyMCE initialisé et prêt!');
                });
            }
        });

        // ======================================
        // GESTION DES VARIABLES
        // ======================================
        
        // Attacher les événements de clic aux variables
        document.addEventListener('DOMContentLoaded', function() {
            attachVariableClickEvents();
        });
        
        function attachVariableClickEvents() {
            const variableItems = document.querySelectorAll('.variable-item');
            
            variableItems.forEach(item => {
                item.addEventListener('click', function() {
                    const variableCode = this.querySelector('.variable-code');
                    if (variableCode) {
                        const fullText = variableCode.textContent.trim();
                        const match = fullText.match(/\{\{(.+?)\}\}/);
                        if (match && match[1]) {
                            const varName = match[1].trim();
                            copyVariableToClipboard(varName);
                        }
                    }
                });
            });
        }
        
        // Copier une variable dans le presse-papiers
        function copyVariableToClipboard(varName) {
            const varText = '{{' + varName + '}}';
            
            navigator.clipboard.writeText(varText).then(function() {
                showNotification('✅ ' + varText + ' copié! Collez avec Ctrl+V');
                console.log('Variable copiée:', varText);
            }).catch(function(err) {
                console.error('Erreur clipboard:', err);
                copyToClipboardFallback(varText);
            });
        }

        // Méthode de fallback
        function copyToClipboardFallback(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            document.body.appendChild(textArea);
            textArea.select();
            
            try {
                document.execCommand('copy');
                showNotification('✅ ' + text + ' copié! Collez avec Ctrl+V');
            } catch (err) {
                showNotification('❌ Erreur de copie');
            }
            
            document.body.removeChild(textArea);
        }

        // Afficher notification
        function showNotification(message) {
            const notification = document.getElementById('copyNotification');
            const notificationText = document.getElementById('notificationText');
            notificationText.textContent = message;
            notification.style.display = 'flex';
            
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }

        // Recherche de variables
        document.getElementById('searchVariables').addEventListener('input', function(e) {
            const search = e.target.value.toLowerCase();
            const variables = document.querySelectorAll('.variable-item');
            
            variables.forEach(variable => {
                const code = variable.querySelector('.variable-code')?.textContent.toLowerCase() || '';
                const desc = variable.querySelector('.variable-desc')?.textContent.toLowerCase() || '';
                
                if (code.includes(search) || desc.includes(search)) {
                    variable.style.display = 'block';
                } else {
                    variable.style.display = 'none';
                }
            });
        });

        // ======================================
        // SAUVEGARDE DU TEMPLATE
        // ======================================
        
        function saveTemplate() {
            // Récupérer le contenu de TinyMCE
            const htmlContent = tinymce.get('tinymce-editor').getContent();
            
            console.log('=== SAUVEGARDE ===');
            console.log('Contenu HTML:', htmlContent);
            
            // Vérifier les variables
            const variablesFound = htmlContent.match(/\{\{[^}]+\}\}/g);
            console.log('Variables trouvées:', variablesFound);
            
            const form = document.getElementById('templateForm');
            const formData = new FormData(form);
            formData.append('action', 'update');
            formData.set('corps', htmlContent); // Remplacer par le contenu de TinyMCE
            
            console.log('Corps envoyé:', formData.get('corps'));
            
            // Afficher loader
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span>⏳</span> Sauvegarde...';
            btn.disabled = true;
            
            fetch('action_template.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                if (data.success) {
                    showNotification('✅ ' + data.message);
                    console.log('Sauvegarde réussie!');
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    alert('❌ ' + data.message);
                    console.error('Erreur:', data);
                }
            })
            .catch(error => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                console.error('Erreur:', error);
                alert('❌ Erreur lors de la sauvegarde');
            });
        }

        // Raccourci Ctrl+S
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveTemplate();
            }
        });
    </script>
</body>
</html>