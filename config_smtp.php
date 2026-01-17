<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// Récupérer la config SMTP actuelle
try {
    $config = $pdo->query("SELECT * FROM config_smtp ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$config) {
        // Créer une config par défaut
        $pdo->exec("INSERT INTO config_smtp (smtp_host, smtp_port, smtp_username, smtp_password, smtp_from_email, smtp_from_name) VALUES ('smtp.gmail.com', 587, '', '', 'noreply@garages.expert', 'Garage Expert')");
        $config = $pdo->query("SELECT * FROM config_smtp ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    die("Erreur: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration SMTP | Garage Expert</title>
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
        
        .card { background: var(--white); border-radius: 12px; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); max-width: 800px; }
        
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px; }
        .form-input, .form-select { width: 100%; padding: 12px 15px; border: 1px solid #D1D5DB; border-radius: 8px; font-size: 14px; outline: none; transition: 0.2s; background: white; }
        .form-input:focus, .form-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(211, 47, 47, 0.1); }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        .btn { padding: 12px 24px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 4px 8px rgba(211, 47, 47, 0.3); }
        .btn-secondary { background: #6B7280; color: white; }
        .btn-secondary:hover { background: #4B5563; }
        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #059669; }

        .alert { padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #D1FAE5; color: #065F46; border-left: 4px solid var(--success); }
        .alert-error { background: #FEE2E2; color: #991B1B; border-left: 4px solid #DC2626; }
        .alert-info { background: #DBEAFE; color: #1E40AF; border-left: 4px solid var(--info); }
        
        .info-box { background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 8px; padding: 15px; margin-bottom: 20px; }
        .info-box h4 { font-size: 14px; font-weight: 600; color: #0369A1; margin-bottom: 8px; }
        .info-box p { font-size: 13px; color: #075985; line-height: 1.6; }
        .info-box code { background: #E0F2FE; padding: 2px 6px; border-radius: 4px; font-size: 12px; }

        .status-badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .status-active { background: #D1FAE5; color: #065F46; }
        .status-inactive { background: #FEE2E2; color: #991B1B; }

        #testResult { margin-top: 15px; display: none; }
        
        .btn-group { display: flex; gap: 10px; margin-top: 30px; }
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
            <a href="automatisations.php" class="nav-btn">
                <i class="fa-solid fa-robot"></i> Automatisations
            </a>
            <button onclick="location.href='config_smtp.php'" class="nav-btn active">
                <i class="fa-solid fa-envelope"></i> Config SMTP
            </button>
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
            <div>
                <h2><i class="fa-solid fa-envelope"></i> Configuration SMTP</h2>
                <p style="color: var(--text-light); margin-top: 5px;">Configurez votre serveur d'envoi d'emails</p>
            </div>
            <div>
                <span class="status-badge <?= $config['is_active'] ? 'status-active' : 'status-inactive' ?>">
                    <i class="fa-solid fa-circle" style="font-size: 8px;"></i>
                    <?= $config['is_active'] ? 'Actif' : 'Inactif' ?>
                </span>
            </div>
        </div>

        <div class="card">
            <div class="info-box">
                <h4><i class="fa-solid fa-info-circle"></i> Configuration Gmail</h4>
                <p>
                    Pour utiliser Gmail, vous devez créer un <strong>mot de passe d'application</strong> :
                    <br>1. Allez dans votre compte Google → Sécurité → Validation en deux étapes
                    <br>2. Activez la validation en deux étapes si ce n'est pas déjà fait
                    <br>3. Recherchez "Mots de passe des applications" et créez-en un nouveau
                    <br>4. Utilisez ce mot de passe (16 caractères) dans le champ ci-dessous
                    <br><code>Serveur: smtp.gmail.com | Port: 587 | Chiffrement: TLS</code>
                </p>
            </div>

            <?php if ($config['last_test_status']): ?>
                <div class="alert <?= $config['last_test_status'] == 'success' ? 'alert-success' : 'alert-error' ?>">
                    <i class="fa-solid fa-<?= $config['last_test_status'] == 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    <div>
                        <strong>Dernier test : <?= date('d/m/Y H:i', strtotime($config['last_test_date'])) ?></strong>
                        <br><?= $config['last_test_status'] == 'success' ? 'Connexion réussie' : 'Échec de connexion' ?>
                    </div>
                </div>
            <?php endif; ?>

            <form id="formSMTP" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-server"></i> Serveur SMTP *
                        </label>
                        <input type="text" name="smtp_host" class="form-input" value="<?= htmlspecialchars($config['smtp_host']) ?>" required placeholder="smtp.gmail.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-plug"></i> Port *
                        </label>
                        <input type="number" name="smtp_port" class="form-input" value="<?= $config['smtp_port'] ?>" required placeholder="587">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-user"></i> Nom d'utilisateur / Email *
                    </label>
                    <input type="text" name="smtp_username" class="form-input" value="<?= htmlspecialchars($config['smtp_username']) ?>" required placeholder="votre-email@gmail.com">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-lock"></i> Mot de passe / Mot de passe d'application *
                    </label>
                    <input type="password" name="smtp_password" class="form-input" value="<?= htmlspecialchars($config['smtp_password']) ?>" required placeholder="****************">
                    <small style="color: var(--text-light); margin-top: 5px; display: block;">
                        Pour Gmail, utilisez un mot de passe d'application (16 caractères)
                    </small>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-envelope"></i> Email expéditeur *
                        </label>
                        <input type="email" name="smtp_from_email" class="form-input" value="<?= htmlspecialchars($config['smtp_from_email']) ?>" required placeholder="noreply@garages.expert">
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fa-solid fa-signature"></i> Nom expéditeur *
                        </label>
                        <input type="text" name="smtp_from_name" class="form-input" value="<?= htmlspecialchars($config['smtp_from_name']) ?>" required placeholder="Garage Expert">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-shield-halved"></i> Chiffrement *
                    </label>
                    <select name="smtp_encryption" class="form-select" required>
                        <option value="tls" <?= $config['smtp_encryption'] == 'tls' ? 'selected' : '' ?>>TLS (Recommandé)</option>
                        <option value="ssl" <?= $config['smtp_encryption'] == 'ssl' ? 'selected' : '' ?>>SSL</option>
                        <option value="none" <?= $config['smtp_encryption'] == 'none' ? 'selected' : '' ?>>Aucun</option>
                    </select>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" name="is_active" value="1" <?= $config['is_active'] ? 'checked' : '' ?>>
                        <span class="form-label" style="margin: 0;">
                            <i class="fa-solid fa-toggle-on"></i> Activer cette configuration
                        </span>
                    </label>
                </div>

                <div id="testResult"></div>

                <div class="btn-group">
                    <button type="button" onclick="testSMTP()" class="btn btn-secondary">
                        <i class="fa-solid fa-flask"></i> Tester la Connexion
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-save"></i> Enregistrer la Configuration
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        // Soumettre le formulaire
        document.getElementById('formSMTP').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'save');
            
            fetch('action_smtp.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('✓ Configuration enregistrée avec succès !');
                    location.reload();
                } else {
                    alert('✗ Erreur : ' + data.message);
                }
            })
            .catch(err => {
                alert('✗ Erreur de connexion : ' + err.message);
            });
        });

        // Tester la connexion SMTP
        function testSMTP() {
            const resultDiv = document.getElementById('testResult');
            resultDiv.style.display = 'block';
            resultDiv.className = 'alert alert-info';
            resultDiv.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Test de connexion en cours...';
            
            const formData = new FormData(document.getElementById('formSMTP'));
            formData.append('action', 'test');
            
            fetch('action_smtp.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    resultDiv.className = 'alert alert-success';
                    resultDiv.innerHTML = `
                        <i class="fa-solid fa-check-circle"></i>
                        <div>
                            <strong>✓ Test réussi !</strong>
                            <br>Email de test envoyé avec succès. Vérifiez votre boîte de réception.
                            ${data.details ? '<br><small>' + data.details + '</small>' : ''}
                        </div>
                    `;
                } else {
                    resultDiv.className = 'alert alert-error';
                    resultDiv.innerHTML = `
                        <i class="fa-solid fa-exclamation-circle"></i>
                        <div>
                            <strong>✗ Test échoué</strong>
                            <br>${data.message || 'Impossible de se connecter au serveur SMTP'}
                            ${data.details ? '<br><small style="font-family: monospace;">' + data.details + '</small>' : ''}
                        </div>
                    `;
                }
            })
            .catch(err => {
                resultDiv.className = 'alert alert-error';
                resultDiv.innerHTML = `
                    <i class="fa-solid fa-exclamation-circle"></i>
                    <div>
                        <strong>✗ Erreur</strong>
                        <br>${err.message}
                    </div>
                `;
            });
        }
    </script>

</body>
</html>
