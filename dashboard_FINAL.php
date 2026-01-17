<?php
session_start();
require 'db.php'; 

if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// --- DONNÉES ---
try {
    $all_soumissions = $pdo->query("SELECT * FROM soumissions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $all_chantiers = $pdo->query("SELECT c.*, s.email, s.telephone FROM chantiers c LEFT JOIN soumissions s ON c.soumission_id = s.id ORDER BY c.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Stats existantes
    $stats_rdv = $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'À faire'")->fetchColumn();
    $stats_rdv_aujourdhui = $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE DATE(date_rencontre) = CURDATE() AND statut = 'À faire'")->fetchColumn();
    $stats_paiements_attente = $pdo->query("SELECT COUNT(*) FROM paiements WHERE statut_paiement != 'Payé'")->fetchColumn();
    $stats_truss_a_faire = $pdo->query("SELECT COUNT(*) FROM soumissions_truss WHERE statut = 'À faire'")->fetchColumn();
    
    // Stats Fournisseurs
    $stats_fournisseurs_total = $pdo->query("SELECT COUNT(*) FROM fournisseurs WHERE actif = 1")->fetchColumn();
    $stats_fournisseurs_inactifs = $pdo->query("SELECT COUNT(*) FROM fournisseurs WHERE actif = 0")->fetchColumn();
    
    // Stats Usine Murs
    $stats_murs_total = $pdo->query("SELECT COUNT(*) FROM usine_murs")->fetchColumn();
    $stats_murs_en_cours = $pdo->query("SELECT COUNT(*) FROM usine_murs WHERE status LIKE '%cours%' OR status LIKE '%cour%'")->fetchColumn();
    $stats_murs_hold = $pdo->query("SELECT COUNT(*) FROM usine_murs WHERE hold = 1")->fetchColumn();
    
    // Stats Usine Truss
    $stats_truss_total = $pdo->query("SELECT COUNT(*) FROM usine_truss")->fetchColumn();
    $stats_truss_en_cours = $pdo->query("SELECT COUNT(*) FROM usine_truss WHERE status LIKE '%cours%' OR status LIKE '%cour%'")->fetchColumn();
    $stats_truss_hold = $pdo->query("SELECT COUNT(*) FROM usine_truss WHERE hold = 1")->fetchColumn();
    
    // ⭐ STATS INVENTAIRE (NOUVEAU!)
    $stats_inventaire = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'Stock bas' THEN 1 ELSE 0 END) as stock_bas,
            SUM(CASE WHEN statut = 'Rupture' THEN 1 ELSE 0 END) as rupture
        FROM inventaire
    ")->fetch(PDO::FETCH_ASSOC);
    
    $stats_inventaire_alertes = $pdo->query("SELECT COUNT(*) FROM inventaire_alertes WHERE lue = 0")->fetchColumn();
    
} catch (Exception $e) { 
    die("Erreur: " . $e->getMessage()); 
}

// Stats rapides
$count_nouveau = count(array_filter($all_soumissions, fn($i) => $i['statut_admin'] == 'Nouveau'));
$count_contrat = count($all_chantiers);
$count_en_cours = count(array_filter($all_chantiers, fn($i) => $i['statut_global'] == 'En cours'));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garage Expert | Dashboard</title>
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

        /* --- SIDEBAR --- */
        .sidebar { width: 280px; background-color: var(--dark); color: var(--white); display: flex; flex-direction: column; transition: 0.3s; flex-shrink: 0; }
        .brand { padding: 25px; font-size: 20px; font-weight: 700; border-bottom: 1px solid #374151; display: flex; align-items: center; gap: 10px; color: var(--primary); }
        .brand span { color: white; }
        
        .nav-links { padding: 20px 10px; flex: 1; overflow-y: auto; }
        .nav-section-title { color: #9CA3AF; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; padding: 10px 15px; margin-top: 15px; }
        .nav-section-title:first-child { margin-top: 0; }
        
        .nav-btn, .nav-link {
            display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 15px;
            color: #D1D5DB; text-decoration: none; border-radius: 8px; margin-bottom: 5px;
            transition: 0.2s; border: none; background: none; font-size: 15px; cursor: pointer; text-align: left;
        }
        .nav-btn:hover, .nav-btn.active, .nav-link:hover { background-color: #374151; color: var(--white); }
        .nav-btn i, .nav-link i { width: 20px; text-align: center; }
        .nav-btn.active i { color: var(--primary); }
        
        .badge-count { margin-left: auto; background: var(--primary); padding: 2px 8px; border-radius: 10px; font-size: 11px; }
        .badge-count.warning { background: var(--warning); }
        .badge-count.success { background: var(--success); }

        .user-profile { padding: 20px; border-top: 1px solid #374151; display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .user-info div { font-size: 14px; font-weight: 600; }
        .user-info small { font-size: 12px; color: #9CA3AF; }
        .logout { color: #EF4444; text-decoration: none; font-size: 12px; margin-left: auto; }

        /* --- MAIN CONTENT --- */
        .main { flex: 1; overflow-y: auto; padding: 30px; display: flex; flex-direction: column; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h2 { font-size: 28px; font-weight: 700; }
        
        /* CARDS STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; transition: 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .stat-info h3 { font-size: 28px; font-weight: 700; color: var(--dark); }
        .stat-info p { font-size: 13px; color: var(--text-light); margin-top: 2px; }
        .stat-info .sub-stat { font-size: 12px; color: var(--text-light); margin-top: 5px; }

        /* SECTION TITLES */
        .section-title { font-size: 20px; font-weight: 700; color: var(--dark); margin: 40px 0 20px 0; padding-bottom: 10px; border-bottom: 2px solid var(--primary); }
        
        /* QUICK LINKS */
        .quick-links { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .quick-link { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-decoration: none; color: var(--text); transition: 0.3s; display: flex; align-items: center; gap: 15px; }
        .quick-link:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.15); }
        .quick-link-icon { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .quick-link-info h4 { font-size: 16px; font-weight: 600; color: var(--dark); margin-bottom: 4px; }
        .quick-link-info p { font-size: 13px; color: var(--text-light); }

        .btn-primary { background: var(--primary); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 4px 8px rgba(211, 47, 47, 0.3); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-helmet-safety"></i>
            <span>Garage Expert</span>
        </div>
        
        <nav class="nav-links">
            <!-- SOUMISSIONS -->
            <div class="nav-section-title">Soumissions</div>
            
            <button class="nav-btn active" onclick="showTab('nouveau', this)">
                <i class="fa-solid fa-inbox"></i> À Traiter
                <?php if ($count_nouveau > 0): ?>
                <span class="badge-count"><?= $count_nouveau ?></span>
                <?php endif; ?>
            </button>
            <button class="nav-btn" onclick="showTab('envoye', this)">
                <i class="fa-solid fa-paper-plane"></i> Envoyés
            </button>
            <button class="nav-btn" onclick="showTab('suivi', this)">
                <i class="fa-solid fa-phone"></i> Suivi
            </button>
            <button class="nav-btn" onclick="showTab('contrat', this)">
                <i class="fa-solid fa-file-signature"></i> Contrats
            </button>
            
            <!-- CHANTIERS -->
            <div class="nav-section-title">Chantiers</div>
            
            <button class="nav-btn" onclick="showTab('chantiers', this)">
                <i class="fa-solid fa-trowel-bricks"></i> Gestion Chantiers
            </button>
            
            <a href="rendez_vous_admin.php" class="nav-link">
                <i class="fa-solid fa-calendar-check"></i> Rendez-vous
                <?php if ($stats_rdv_aujourdhui > 0): ?>
                <span class="badge-count"><?= $stats_rdv_aujourdhui ?></span>
                <?php endif; ?>
            </a>
            
            <a href="paiements_admin.php" class="nav-link">
                <i class="fa-solid fa-dollar-sign"></i> Paiements
                <?php if ($stats_paiements_attente > 0): ?>
                <span class="badge-count warning"><?= $stats_paiements_attente ?></span>
                <?php endif; ?>
            </a>
            
            <a href="soumissions_truss_admin.php" class="nav-link">
                <i class="fa-solid fa-house-chimney"></i> Soumissions Truss
                <?php if ($stats_truss_a_faire > 0): ?>
                <span class="badge-count warning"><?= $stats_truss_a_faire ?></span>
                <?php endif; ?>
            </a>
            
            <!-- PRODUCTION -->
            <div class="nav-section-title">Production</div>
            
            <a href="usine_murs.php" class="nav-link">
                <i class="fa-solid fa-industry"></i> Usine Murs
                <?php if ($stats_murs_hold > 0): ?>
                <span class="badge-count warning"><?= $stats_murs_hold ?></span>
                <?php endif; ?>
            </a>
            
            <a href="usine_truss.php" class="nav-link">
                <i class="fa-solid fa-warehouse"></i> Usine Truss
                <?php if ($stats_truss_hold > 0): ?>
                <span class="badge-count warning"><?= $stats_truss_hold ?></span>
                <?php endif; ?>
            </a>
            
            <!-- ⭐ INVENTAIRE (NOUVEAU!) -->
            <div class="nav-section-title">Inventaire</div>
            
            <a href="inventaire.php" class="nav-link">
                <i class="fa-solid fa-boxes-stacked"></i> Gestion Inventaire
                <?php if ($stats_inventaire_alertes > 0): ?>
                <span class="badge-count warning"><?= $stats_inventaire_alertes ?></span>
                <?php endif; ?>
            </a>
            
            <!-- PARTENAIRES -->
            <div class="nav-section-title">Partenaires</div>
            
            <a href="fournisseurs.php" class="nav-link">
                <i class="fa-solid fa-truck"></i> Fournisseurs
                <?php if ($stats_fournisseurs_inactifs > 0): ?>
                <span class="badge-count warning"><?= $stats_fournisseurs_inactifs ?></span>
                <?php endif; ?>
            </a>
            
            <!-- CONFIGURATION -->
            <div class="nav-section-title">Configuration</div>
            
            <a href="automatisations.php" class="nav-link">
                <i class="fa-solid fa-bolt"></i> Automatisations
            </a>
            
            <a href="config_smtp.php" class="nav-link">
                <i class="fa-solid fa-envelope-circle-check"></i> Config SMTP
            </a>
        </nav>

        <div class="user-profile">
            <div class="avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
            <div class="user-info">
                <div><?= $_SESSION['user_name'] ?></div>
                <small>Administrateur</small>
            </div>
            <a href="logout.php" class="logout"><i class="fa-solid fa-power-off"></i></a>
        </div>
    </aside>

    <main class="main">
        
        <div class="header">
            <h2 id="page-title">Tableau de Bord</h2>
            <a href="soumission.php" target="_blank" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Nouvelle Soumission
            </a>
        </div>

        <!-- STATS GLOBALES -->
        <div class="stats-grid">
            <div class="stat-card" onclick="showTab('nouveau', document.querySelector('.nav-btn'))">
                <div class="stat-icon" style="background:#DBEAFE; color:#1E40AF;"><i class="fa-solid fa-clipboard-list"></i></div>
                <div class="stat-info">
                    <h3><?= count($all_soumissions) ?></h3>
                    <p>Total Demandes</p>
                </div>
            </div>
            <div class="stat-card" onclick="showTab('chantiers', document.querySelectorAll('.nav-btn')[4])">
                <div class="stat-icon" style="background:#D1FAE5; color:#065F46;"><i class="fa-solid fa-handshake"></i></div>
                <div class="stat-info">
                    <h3><?= $count_contrat ?></h3>
                    <p>Contrats Gagnés</p>
                </div>
            </div>
            <div class="stat-card" onclick="showTab('chantiers', document.querySelectorAll('.nav-btn')[4])">
                <div class="stat-icon" style="background:#EDE9FE; color:#5B21B6;"><i class="fa-solid fa-person-digging"></i></div>
                <div class="stat-info">
                    <h3><?= $count_en_cours ?></h3>
                    <p>Chantiers Actifs</p>
                </div>
            </div>
            <div class="stat-card" onclick="location.href='rendez_vous_admin.php'">
                <div class="stat-icon" style="background:#FEF3C7; color:#92400E;"><i class="fa-solid fa-calendar-check"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_rdv ?></h3>
                    <p>Rendez-vous</p>
                    <?php if ($stats_rdv_aujourdhui > 0): ?>
                    <div class="sub-stat"><?= $stats_rdv_aujourdhui ?> aujourd'hui</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="stat-card" onclick="location.href='paiements_admin.php'">
                <div class="stat-icon" style="background:#FEE2E2; color:#991B1B;"><i class="fa-solid fa-dollar-sign"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_paiements_attente ?></h3>
                    <p>Paiements Attente</p>
                </div>
            </div>
        </div>

        <!-- SECTION PRODUCTION -->
        <h3 class="section-title"><i class="fas fa-industry"></i> Production</h3>
        <div class="stats-grid">
            <div class="stat-card" onclick="location.href='usine_murs.php'">
                <div class="stat-icon" style="background:#E0F2FE; color:#0369A1;"><i class="fa-solid fa-industry"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_murs_total ?></h3>
                    <p>Usine Murs</p>
                    <div class="sub-stat"><?= $stats_murs_en_cours ?> en cours<?= $stats_murs_hold > 0 ? " • " . $stats_murs_hold . " en hold" : "" ?></div>
                </div>
            </div>
            <div class="stat-card" onclick="location.href='usine_truss.php'">
                <div class="stat-icon" style="background:#FEF9C3; color:#CA8A04;"><i class="fa-solid fa-warehouse"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_truss_total ?></h3>
                    <p>Usine Truss</p>
                    <div class="sub-stat"><?= $stats_truss_en_cours ?> en cours<?= $stats_truss_hold > 0 ? " • " . $stats_truss_hold . " en hold" : "" ?></div>
                </div>
            </div>
            <div class="stat-card" onclick="location.href='fournisseurs.php'">
                <div class="stat-icon" style="background:#DCFCE7; color:#16A34A;"><i class="fa-solid fa-truck"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_fournisseurs_total ?></h3>
                    <p>Fournisseurs Actifs</p>
                    <?php if ($stats_fournisseurs_inactifs > 0): ?>
                    <div class="sub-stat"><?= $stats_fournisseurs_inactifs ?> inactifs</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ⭐ SECTION INVENTAIRE (NOUVELLE!) -->
        <h3 class="section-title"><i class="fas fa-boxes-stacked"></i> Inventaire</h3>
        <div class="stats-grid">
            <div class="stat-card" onclick="location.href='inventaire.php'">
                <div class="stat-icon" style="background:#F3E8FF; color:#7C3AED;"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_inventaire['total'] ?></h3>
                    <p>Total Articles</p>
                    <?php if ($stats_inventaire['stock_bas'] > 0 || $stats_inventaire['rupture'] > 0): ?>
                    <div class="sub-stat" style="color:#F59E0B">
                        <?= $stats_inventaire['stock_bas'] ?> stock bas • <?= $stats_inventaire['rupture'] ?> rupture
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($stats_inventaire_alertes > 0): ?>
            <div class="stat-card" onclick="location.href='inventaire.php'">
                <div class="stat-icon" style="background:#FEF3C7; color:#D97706;"><i class="fa-solid fa-bell"></i></div>
                <div class="stat-info">
                    <h3><?= $stats_inventaire_alertes ?></h3>
                    <p>Alertes Inventaire</p>
                    <div class="sub-stat">Nécessite attention</div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- ACCÈS RAPIDES -->
        <h3 class="section-title"><i class="fas fa-bolt"></i> Accès Rapides</h3>
        <div class="quick-links">
            <a href="inventaire.php" class="quick-link">
                <div class="quick-link-icon" style="background:#F3E8FF; color:#7C3AED;">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <div class="quick-link-info">
                    <h4>Gestion Inventaire</h4>
                    <p>Gérez votre stock de matériaux</p>
                </div>
            </a>
            
            <a href="fournisseurs.php" class="quick-link">
                <div class="quick-link-icon" style="background:#DCFCE7; color:#16A34A;">
                    <i class="fa-solid fa-truck"></i>
                </div>
                <div class="quick-link-info">
                    <h4>Gérer les Fournisseurs</h4>
                    <p>Ajoutez ou modifiez vos fournisseurs</p>
                </div>
            </a>
            
            <a href="usine_murs.php" class="quick-link">
                <div class="quick-link-icon" style="background:#E0F2FE; color:#0369A1;">
                    <i class="fa-solid fa-industry"></i>
                </div>
                <div class="quick-link-info">
                    <h4>Production Murs</h4>
                    <p>Suivez la production des murs</p>
                </div>
            </a>
            
            <a href="usine_truss.php" class="quick-link">
                <div class="quick-link-icon" style="background:#FEF9C3; color:#CA8A04;">
                    <i class="fa-solid fa-warehouse"></i>
                </div>
                <div class="quick-link-info">
                    <h4>Production Truss</h4>
                    <p>Suivez la production des fermes</p>
                </div>
            </a>
            
            <a href="rendez_vous_admin.php" class="quick-link">
                <div class="quick-link-icon" style="background:#FEF3C7; color:#92400E;">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div class="quick-link-info">
                    <h4>Rendez-vous</h4>
                    <p>Consultez vos rendez-vous</p>
                </div>
            </a>
            
            <a href="paiements_admin.php" class="quick-link">
                <div class="quick-link-icon" style="background:#FEE2E2; color:#991B1B;">
                    <i class="fa-solid fa-dollar-sign"></i>
                </div>
                <div class="quick-link-info">
                    <h4>Paiements</h4>
                    <p>Gérez les paiements clients</p>
                </div>
            </a>
        </div>

    </main>

    <script>
        function showTab(tabName, element) {
            document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
            if(element) element.classList.add('active');
            
            const titles = {
                'nouveau': 'Soumissions - À Traiter',
                'envoye': 'Soumissions - Envoyées',
                'suivi': 'Soumissions - En Suivi',
                'contrat': 'Contrats',
                'chantiers': 'Gestion des Chantiers'
            };
            document.getElementById('page-title').textContent = titles[tabName] || 'Tableau de Bord';
        }
    </script>
</body>
</html>
