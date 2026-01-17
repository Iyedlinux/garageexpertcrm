<?php
session_start();
require_once 'db.php';

// Vérifier la session
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau Template - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- TinyMCE CDN -->
    <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #0F172A;
            color: #E2E8F0;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* HEADER */
        .header {
            background: #1E293B;
            border: 1px solid #334155;
            padding: 25px 30px;
            border-radius: 16px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 800;
            color: #F1F5F9;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        /* BUTTONS */
        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back {
            background: #334155;
            color: #F1F5F9;
            border: 1px solid #475569;
        }

        .btn-back:hover {
            background: #475569;
            transform: translateY(-2px);
        }

        .btn-save {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        }

        /* FORM CONTAINER */
        .form-container {
            background: #1E293B;
            border: 1px solid #334155;
            border-radius: 16px;
            padding: 35px;
        }

        .form-section {
            margin-bottom: 35px;
        }

        .form-section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #F1F5F9;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #334155;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* FORM GROUPS */
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #94A3B8;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group label .required {
            color: #EF4444;
            margin-left: 3px;
        }

        .form-group input[type="text"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 10px;
            color: #F1F5F9;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input[type="text"]:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-help {
            font-size: 12px;
            color: #64748B;
            margin-top: 6px;
        }

        /* TOGGLE SWITCH */
        .toggle-group {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 10px;
        }

        .toggle-switch {
            position: relative;
            width: 60px;
            height: 30px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #334155;
            transition: .4s;
            border-radius: 30px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: #10B981;
        }

        input:checked + .toggle-slider:before {
            transform: translateX(30px);
        }

        .toggle-label {
            font-weight: 600;
            color: #F1F5F9;
        }

        #statusLabel {
            font-weight: 700;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
        }

        /* VARIABLES PANEL */
        .variables-panel {
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .variables-panel h4 {
            color: #3B82F6;
            margin-bottom: 15px;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .variable-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: #1E293B;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid #334155;
            transition: all 0.2s;
        }

        .variable-item:hover {
            border-color: #3B82F6;
            transform: translateX(5px);
        }

        .variable-desc {
            color: #94A3B8;
            font-size: 13px;
        }

        .variable-code {
            font-family: 'Courier New', monospace;
            background: #334155;
            color: #3B82F6;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .variable-code:hover {
            background: #3B82F6;
            color: white;
        }

        /* INFO BOX */
        .info-box {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .info-box h3 {
            color: #3B82F6;
            font-size: 15px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box p {
            color: #94A3B8;
            font-size: 13px;
            line-height: 1.6;
        }

        /* MESSAGES */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .message.show {
            display: flex;
        }

        .message-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10B981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .message-error {
            background: rgba(239, 68, 68, 0.1);
            color: #EF4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .loading-spinner {
            border: 4px solid #334155;
            border-top: 4px solid #3B82F6;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>
                <span>➕</span>
                Nouveau Template Email
            </h1>
            <div class="header-actions">
                <a href="templates_emails.php" class="btn btn-back">
                    ← Annuler
                </a>
                <button type="button" onclick="saveNewTemplate()" class="btn btn-save">
                    💾 Créer le Template
                </button>
            </div>
        </div>

        <!-- MESSAGES -->
        <div id="successMessage" class="message message-success">
            ✓ Template créé avec succès !
        </div>

        <div id="errorMessage" class="message message-error">
            ✗ Erreur lors de la création
        </div>

        <div id="loading" class="loading">
            <div class="loading-spinner"></div>
            <p>Création en cours...</p>
        </div>

        <!-- INFO BOX -->
        <div class="info-box">
            <h3>💡 Conseils pour créer un bon template</h3>
            <p>
                • Choisissez un <strong>code unique</strong> (lettres minuscules, chiffres et _ seulement)<br>
                • Utilisez des <strong>variables</strong> pour personnaliser les emails ({{nom}}, {{email}}, etc.)<br>
                • Testez toujours votre template avec l'aperçu avant de l'utiliser<br>
                • Activez le template seulement quand il est prêt à être utilisé
            </p>
        </div>

        <!-- FORM -->
        <form id="newTemplateForm">
            <div class="form-container">
                <!-- SECTION 1: INFORMATIONS GÉNÉRALES -->
                <div class="form-section">
                    <h3 class="section-title">📋 Informations Générales</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="code">
                                Code du template <span class="required">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="code" 
                                name="code" 
                                placeholder="ex: confirmation_paiement"
                                pattern="[a-z0-9_]+"
                                required
                            >
                            <div class="form-help">Lettres minuscules, chiffres et underscore uniquement</div>
                        </div>

                        <div class="form-group">
                            <label for="nom">
                                Nom du template <span class="required">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="nom" 
                                name="nom" 
                                placeholder="ex: Confirmation de paiement"
                                required
                            >
                            <div class="form-help">Nom descriptif pour identifier le template</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="categorie">
                            Catégorie <span class="required">*</span>
                        </label>
                        <select id="categorie" name="categorie" required>
                            <option value="">-- Sélectionner une catégorie --</option>
                            <option value="vente">💼 Vente & Soumissions</option>
                            <option value="chantier">🏗️ Chantier & Construction</option>
                            <option value="notification">🔔 Notifications Internes</option>
                            <option value="autre">📧 Autres</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="description">
                            Description (optionnel)
                        </label>
                        <textarea 
                            id="description" 
                            name="description" 
                            placeholder="Quand et comment ce template est-il utilisé ?"
                        ></textarea>
                        <div class="form-help">Aide les autres utilisateurs à comprendre l'usage du template</div>
                    </div>

                    <div class="form-group">
                        <div class="toggle-group">
                            <span class="toggle-label">Statut du template</span>
                            <label class="toggle-switch">
                                <input type="checkbox" name="actif" id="actif" checked>
                                <span class="toggle-slider"></span>
                            </label>
                            <span id="statusLabel" style="background: rgba(16, 185, 129, 0.2); color: #10B981;">
                                ● Actif
                            </span>
                        </div>
                        <div class="form-help">Un template inactif ne sera pas utilisé dans les automatisations</div>
                    </div>
                </div>

                <!-- SECTION 2: CONTENU EMAIL -->
                <div class="form-section">
                    <h3 class="section-title">📧 Contenu de l'Email</h3>
                    
                    <div class="form-group">
                        <label for="sujet">
                            Sujet de l'email <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="sujet" 
                            name="sujet" 
                            placeholder="ex: Votre projet de garage - Mise à jour"
                            required
                        >
                        <div class="form-help">Vous pouvez utiliser des variables comme {{nom}} dans le sujet</div>
                    </div>

                    <!-- VARIABLES PANEL -->
                    <div class="variables-panel">
                        <h4>🔖 Variables disponibles (cliquez pour insérer)</h4>
                        <div class="variable-item">
                            <span class="variable-desc">Nom du client</span>
                            <span class="variable-code" onclick="insertVariable('{{nom}}')">{{nom}}</span>
                        </div>
                        <div class="variable-item">
                            <span class="variable-desc">Email du client</span>
                            <span class="variable-code" onclick="insertVariable('{{email}}')">{{email}}</span>
                        </div>
                        <div class="variable-item">
                            <span class="variable-desc">Téléphone du client</span>
                            <span class="variable-code" onclick="insertVariable('{{telephone}}')">{{telephone}}</span>
                        </div>
                        <div class="variable-item">
                            <span class="variable-desc">Lien vers document</span>
                            <span class="variable-code" onclick="insertVariable('{{link}}')">{{link}}</span>
                        </div>
                        <div class="variable-item">
                            <span class="variable-desc">Date</span>
                            <span class="variable-code" onclick="insertVariable('{{date}}')">{{date}}</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="corps">
                            Corps de l'email <span class="required">*</span>
                        </label>
                        <textarea id="corps" name="corps" style="height: 500px;">
<p>Bonjour {{nom}},</p>

<p>Contenu de votre email ici...</p>

<p>N'hésitez pas à nous contacter si vous avez des questions.</p>
                        </textarea>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Initialiser TinyMCE
        tinymce.init({
            selector: '#corps',
            height: 600,
            menubar: true,
            language: 'fr_FR',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount', 'emoticons'
            ],
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | ' +
                     'forecolor backcolor | alignleft aligncenter alignright alignjustify | ' +
                     'bullist numlist outdent indent | removeformat | table | ' +
                     'link image media | emoticons charmap | code fullscreen preview | help',
            content_style: `
                body { 
                    font-family: Arial, sans-serif; 
                    font-size: 14px;
                    line-height: 1.6;
                    color: #333;
                    max-width: 600px;
                    margin: 0 auto;
                    padding: 20px;
                }
            `,
            branding: false
        });

        // Toggle actif/inactif
        document.getElementById('actif').addEventListener('change', function() {
            const label = document.getElementById('statusLabel');
            if (this.checked) {
                label.innerHTML = '● Actif';
                label.style.background = 'rgba(16, 185, 129, 0.2)';
                label.style.color = '#10B981';
            } else {
                label.innerHTML = '○ Inactif';
                label.style.background = 'rgba(239, 68, 68, 0.2)';
                label.style.color = '#EF4444';
            }
        });

        // Insérer une variable
        function insertVariable(variable) {
            tinymce.activeEditor.insertContent(variable);
            tinymce.activeEditor.focus();
        }

        // Sauvegarder le nouveau template
        async function saveNewTemplate() {
            const loading = document.getElementById('loading');
            const successMsg = document.getElementById('successMessage');
            const errorMsg = document.getElementById('errorMessage');

            // Masquer les messages
            successMsg.classList.remove('show');
            errorMsg.classList.remove('show');
            loading.style.display = 'block';

            // Validation basique
            const code = document.getElementById('code').value.trim();
            const nom = document.getElementById('nom').value.trim();
            const sujet = document.getElementById('sujet').value.trim();
            const categorie = document.getElementById('categorie').value;

            if (!code || !nom || !sujet || !categorie) {
                loading.style.display = 'none';
                errorMsg.textContent = '✗ Veuillez remplir tous les champs obligatoires';
                errorMsg.classList.add('show');
                return;
            }

            // Valider le code (seulement minuscules, chiffres et underscore)
            if (!/^[a-z0-9_]+$/.test(code)) {
                loading.style.display = 'none';
                errorMsg.textContent = '✗ Le code doit contenir uniquement des lettres minuscules, chiffres et underscores';
                errorMsg.classList.add('show');
                return;
            }

            // Récupérer le contenu de TinyMCE
            const corps = tinymce.activeEditor.getContent();

            if (!corps || corps.trim() === '') {
                loading.style.display = 'none';
                errorMsg.textContent = '✗ Le corps de l\'email ne peut pas être vide';
                errorMsg.classList.add('show');
                return;
            }

            const formData = new FormData();
            formData.append('code', code);
            formData.append('nom', nom);
            formData.append('categorie', categorie);
            formData.append('sujet', sujet);
            formData.append('corps', corps);
            formData.append('description', document.getElementById('description').value);
            formData.append('actif', document.getElementById('actif').checked ? '1' : '0');

            try {
                const response = await fetch('action_nouveau_template.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                loading.style.display = 'none';

                if (result.success) {
                    successMsg.textContent = '✓ Template créé avec succès !';
                    successMsg.classList.add('show');
                    
                    // Rediriger après 2 secondes
                    setTimeout(() => {
                        window.location.href = 'templates_emails.php';
                    }, 2000);
                } else {
                    errorMsg.textContent = '✗ ' + (result.message || 'Erreur lors de la création');
                    errorMsg.classList.add('show');
                }
            } catch (error) {
                loading.style.display = 'none';
                errorMsg.textContent = '✗ Erreur de connexion au serveur';
                errorMsg.classList.add('show');
            }
        }

        // Raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // Ctrl+S ou Cmd+S pour sauvegarder
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveNewTemplate();
            }
        });

        // Validation du code en temps réel
        document.getElementById('code').addEventListener('input', function(e) {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '');
        });
    </script>
</body>
</html>
