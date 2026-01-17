<?php
session_start();
require 'db.php'; 

if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

// --- DONNÉES ---
try {
    $all_soumissions = $pdo->query("SELECT * FROM soumissions ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer TOUTES les données (chantiers + soumissions complètes pour pré-remplissage)
    $all_chantiers = $pdo->query("
        SELECT 
            c.*,
            s.nom_complet as soum_nom,
            s.email as soum_email,
            s.telephone as soum_telephone,
            s.adresse_projet as soum_adresse,
            s.type_batiment as soum_type,
            s.modele as soum_modele,
            s.dimensions as soum_dimensions
        FROM chantiers c 
        LEFT JOIN soumissions s ON c.soumission_id = s.id 
        ORDER BY c.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Grouper les chantiers par statut_suivi pour affichage par sections
    $chantiers_par_statut = [];
    foreach($all_chantiers as $ch) {
        $statut = $ch['statut_suivi'] ?? 'Dépôt non reçu';
        if(!isset($chantiers_par_statut[$statut])) {
            $chantiers_par_statut[$statut] = [];
        }
        $chantiers_par_statut[$statut][] = $ch;
    }
    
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
    
    // Stats Inventaire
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
$count_en_cours = count(array_filter($all_chantiers, fn($i) => ($i['statut_global'] ?? '') == 'En cours'));

function filterByStatus($data, $status_array) {
    return array_filter($data, fn($item) => in_array($item['statut_admin'], $status_array));
}

// RENDER TABLEAU SOUMISSIONS AVEC TOUTES LES INFOS + COLONNE SUIVI
function renderTable($data) {
    global $pdo;
    
    if(empty($data)) { 
        echo "<div style='padding:40px; text-align:center; color:#9CA3AF;'>Aucune donnée.</div>"; 
        return; 
    }
    
    echo "<div class='table-container'><table><thead><tr>
        <th>ID</th>
        <th>Client</th>
        <th>Projet</th>
        <th>Statut</th>
        <th>Suivi</th>
        <th>Actions</th>
    </tr></thead><tbody>";
    
    foreach($data as $r) {
        $badge = 'b-blue';
        if(strpos($r['statut_admin'], 'Envoyé')!==false) $badge = 'b-green';
        if(strpos($r['statut_admin'], 'Rappel')!==false) $badge = 'b-orange';
        if($r['statut_admin'] == 'Contrat') $badge = 'b-purple';
        
        $row_json = htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8');
        
        echo "<tr>
            <td>#{$r['id']}</td>
            <td><div class='client-cell'><span class='client-name'>{$r['nom_complet']}</span><span class='client-email'>{$r['email']}</span></div></td>
            <td>{$r['modele']} <br><small style='color:#9CA3AF'>{$r['adresse_projet']}</small></td>
            <td><span class='badge $badge'>{$r['statut_admin']}</span></td>
            <td class='suivi-cell'>
                <select class='status-select' onchange='changerStatutSuivi({$r['id']}, this.value)'>
                    <option value=''>Sélectionner...</option>";
        
        // Récupérer les statuts disponibles
        $stmt_statuts = $pdo->query("SELECT nom_statut, couleur FROM statuts_suivi WHERE actif = 1 ORDER BY ordre");
        while ($statut = $stmt_statuts->fetch(PDO::FETCH_ASSOC)) {
            $selected = (isset($r['statut_suivi']) && $r['statut_suivi'] == $statut['nom_statut']) ? 'selected' : '';
            echo '<option value="' . htmlspecialchars($statut['nom_statut']) . '" ' . $selected . '>';
            echo htmlspecialchars($statut['nom_statut']);
            echo '</option>';
        }
        
        echo "</select>
                <div style='display: flex; gap: 5px; margin-top: 8px;'>
                    <button class='btn-rappel' onclick='envoyerRappel({$r['id']}); event.stopPropagation();'>
                        <i class='fas fa-bell'></i> Rappel
                    </button>
                    <button class='btn-rappel' style='background: #6B7280;' 
                            onclick='afficherHistoriqueSuivi({$r['id']}); event.stopPropagation();' 
                            title='Voir l\'historique'>
                        <i class='fas fa-history'></i>
                    </button>
                </div>
            </td>
            <td>
                <button onclick='openView($row_json)' class='action-btn btn-view'><i class='fa-solid fa-eye'></i></button>
                <button onclick='openAdmin($row_json)' class='action-btn btn-edit'><i class='fa-solid fa-pen'></i></button>
            </td>
        </tr>";
    }
    echo "</tbody></table></div>";
}

// RENDER SECTION CHANTIERS PAR STATUT
function renderChantierSection($titre, $data, $couleur = '#D32F2F') {
    $count = count($data);
    if($count == 0) return;
    
    echo "<div class='chantier-section'>
        <div class='section-header-chantier' style='border-left-color: $couleur;'>
            <span class='section-titre'>$titre</span>
            <span class='section-count'>$count " . ($count > 1 ? 'éléments' : 'élément') . "</span>
        </div>
        <div class='table-container'><table><thead><tr>
            <th>Projet</th><th>Client</th><th>Responsable</th><th>Dalle</th><th>Plans</th><th>Actions</th>
        </tr></thead><tbody>";
    
    foreach($data as $r) {
        $row_json = htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8');
        $nom_affiche = $r['nom_client'] ?: ($r['soum_nom'] ?: 'N/A');
        $chef_affiche = $r['chef_equipe'] ?: '<span style="color:#ccc">Non assigné</span>';
        
        echo "<tr>
            <td><div class='client-cell'><span class='client-name'>{$r['nom_projet']}</span><small>Contrat: {$r['num_contrat']}</small></div></td>
            <td>$nom_affiche</td>
            <td>$chef_affiche</td>
            <td><span class='badge b-orange'>{$r['statut_dalle']}</span></td>
            <td><span class='badge b-blue'>{$r['statut_plan']}</span></td>
            <td>
                <button onclick='openChantier($row_json)' class='action-btn btn-edit' style='background:var(--primary); color:white;'><i class='fa-solid fa-pen-to-square'></i></button>
            </td>
        </tr>";
    }
    echo "</tbody></table></div></div>";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garage Expert | Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
    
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

        .user-profile { padding: 20px; border-top: 1px solid #374151; display: flex; align-items: center; gap: 10px; }
        .avatar { width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .user-info div { font-size: 14px; font-weight: 600; }
        .user-info small { font-size: 12px; color: #9CA3AF; }
        .logout { color: #EF4444; text-decoration: none; font-size: 12px; margin-left: auto; }

        /* MAIN CONTENT */
        .main { flex: 1; overflow-y: auto; padding: 30px; display: flex; flex-direction: column; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h2 { font-size: 28px; font-weight: 700; }
        
        .content-section { display: none; animation: fadeIn 0.4s; }
        .content-section.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* STATS CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; transition: 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .stat-info h3 { font-size: 28px; font-weight: 700; color: var(--dark); }
        .stat-info p { font-size: 13px; color: var(--text-light); margin-top: 2px; }
        .stat-info .sub-stat { font-size: 12px; color: var(--text-light); margin-top: 5px; }

        /* SECTION TITLES */
        .section-title { font-size: 20px; font-weight: 700; color: var(--dark); margin: 40px 0 20px 0; padding-bottom: 10px; border-bottom: 2px solid var(--primary); }

        /* SECTIONS CHANTIERS */
        .chantier-section { margin-bottom: 30px; }
        .section-header-chantier { 
            background: white; padding: 15px 20px; border-radius: 8px 8px 0 0; 
            display: flex; justify-content: space-between; align-items: center;
            border-left: 4px solid var(--primary); font-weight: 600; color: var(--dark);
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .section-titre { font-size: 16px; }
        .section-count { font-size: 14px; color: var(--text-light); font-weight: 400; }

        .table-container { background: var(--white); border-radius: 0 0 12px 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #F9FAFB; border-bottom: 1px solid #E5E7EB; }
        th { text-align: left; padding: 15px 20px; font-size: 12px; font-weight: 600; color: var(--text-light); text-transform: uppercase; letter-spacing: 0.05em; }
        td { padding: 15px 20px; border-bottom: 1px solid #E5E7EB; font-size: 14px; color: var(--text); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background-color: #F9FAFB; }

        /* ALERTS */
        .alert { position: relative; padding: 15px 50px 15px 20px; margin-bottom: 20px; border-radius: 8px; display: flex; align-items: center; gap: 12px; animation: slideDown 0.4s ease; }
        .alert i { font-size: 20px; }
        .alert span { flex: 1; font-size: 14px; font-weight: 500; }
        .alert-close { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; font-size: 24px; cursor: pointer; opacity: 0.6; transition: 0.2s; }
        .alert-close:hover { opacity: 1; }
        .alert-success { background: #D1FAE5; color: #065F46; border-left: 4px solid #10B981; }
        .alert-success i { color: #10B981; }
        .alert-error { background: #FEE2E2; color: #991B1B; border-left: 4px solid #EF4444; }
        .alert-error i { color: #EF4444; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }

        .client-cell { display: flex; flex-direction: column; }
        .client-name { font-weight: 600; color: var(--dark); }
        .client-email { font-size: 12px; color: var(--text-light); }

        .badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .b-blue { background: #DBEAFE; color: #1E40AF; }
        .b-green { background: #D1FAE5; color: #065F46; }
        .b-orange { background: #FEF3C7; color: #92400E; }
        .b-red { background: #FEE2E2; color: #991B1B; }
        .b-purple { background: #EDE9FE; color: #5B21B6; }

        .action-btn { width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; margin-right: 5px; }
        .btn-view { background: #EFF6FF; color: var(--info); }
        .btn-view:hover { background: var(--info); color: white; }
        .btn-edit { background: #F3F4F6; color: var(--text); }
        .btn-edit:hover { background: var(--dark); color: white; }
        
        .btn-primary { background: var(--primary); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 4px 8px rgba(211, 47, 47, 0.3); }

        /* Styles pour la colonne Suivi */
        .status-select {
            padding: 8px 12px;
            border: 2px solid #E5E7EB;
            border-radius: 6px;
            background: white;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            min-width: 180px;
        }

        .status-select:hover {
            border-color: var(--primary);
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.1);
        }

        .status-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(211, 47, 47, 0.1);
        }

        .btn-rappel {
            margin-top: 8px;
            padding: 6px 12px;
            background: #F59E0B;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-rappel:hover {
            background: #D97706;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(217, 119, 6, 0.3);
        }

        .btn-rappel i {
            font-size: 11px;
        }

        .suivi-cell {
            min-width: 200px;
        }
        
        /* MODAL */
        .modal { display: none; position: fixed; z-index: 50; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); backdrop-filter: blur(4px); justify-content: center; align-items: center; padding: 20px; }
        .modal.open { display: flex; }
        .modal-card { background: white; border-radius: 16px; width: 100%; max-width: 1400px; max-height: 90vh; overflow-y: auto; padding: 30px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative; }
        .modal-close { position: absolute; top: 20px; right: 20px; font-size: 24px; cursor: pointer; color: var(--text-light); transition: 0.2s; }
        .modal-close:hover { color: var(--primary); }
        
        /* FORMS */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 5px; }
        .form-input, .form-select, textarea { width: 100%; padding: 10px; border: 1px solid #D1D5DB; border-radius: 6px; font-size: 14px; outline: none; transition: 0.2s; }
        .form-input:focus, .form-select:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(211, 47, 47, 0.1); }
        
        .section-header { margin: 20px 0 15px 0; padding: 10px 15px; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: white; font-weight: 700; text-transform: uppercase; font-size: 13px; letter-spacing: 1px; border-radius: 8px; }
        
        .alert-box { background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-box strong { color: #92400E; }

        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .info-item { background: #F9FAFB; padding: 12px; border-radius: 6px; }
        .info-label { font-size: 11px; color: var(--text-light); text-transform: uppercase; font-weight: 600; margin-bottom: 4px; }
        .info-value { font-size: 14px; color: var(--dark); font-weight: 500; }
        
        /* Styles Quill Promo */
        .promo-section { background: #FEF3CD; padding: 15px; border-radius: 8px; margin: 15px 0; border: 2px dashed #F59E0B; }
        .promo-section h4 { color: #92400E; margin-bottom: 8px; font-size: 14px; }
        .checkbox-promo { display: flex; align-items: center; gap: 8px; margin: 10px 0; }
        .checkbox-promo input { width: 16px; height: 16px; }
        #quill-editor-admin, #quill-editor-config { height: 120px; background: white; }
        .btn-config-promo { background: #7C3AED; color: white; padding: 6px 12px; border-radius: 4px; border: none; cursor: pointer; font-size: 11px; margin-top: 8px; }
        .btn-config-promo:hover { background: #6D28D9; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-helmet-safety"></i>
            <span>Garage Expert</span>
        </div>
        
        <nav class="nav-links">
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
            
            <div class="nav-section-title">Inventaire</div>
            
            <a href="inventaire.php" class="nav-link">
                <i class="fa-solid fa-boxes-stacked"></i> Gestion Inventaire
                <?php if ($stats_inventaire_alertes > 0): ?>
                <span class="badge-count warning"><?= $stats_inventaire_alertes ?></span>
                <?php endif; ?>
            </a>
            
            <div class="nav-section-title">Partenaires</div>
            
            <a href="fournisseurs.php" class="nav-link">
                <i class="fa-solid fa-truck"></i> Fournisseurs
                <?php if ($stats_fournisseurs_inactifs > 0): ?>
                <span class="badge-count warning"><?= $stats_fournisseurs_inactifs ?></span>
                <?php endif; ?>
            </a>
            
            <div class="nav-section-title">Configuration</div>
            
            <a href="templates_emails.php" class="nav-link">
                <i class="fa-solid fa-envelope-open-text"></i> Templates Emails
            </a>
            
            <a href="automatisations.php" class="nav-link">
                <i class="fa-solid fa-bolt"></i> Automatisations
            </a>
            
            <a href="gestion_statuts_suivi.php" class="nav-link">
                <i class="fa-solid fa-tags"></i> Gestion Statuts Suivi
            </a>
        </nav>

        <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= $_SESSION['success_message'] ?></span>
            <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-xmark"></i>
            <span><?= $_SESSION['error_message'] ?></span>
            <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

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
            <h2 id="page-title">Soumissions - À Traiter</h2>
            <a href="soumission.php" target="_blank" class="btn-primary">
                <i class="fa-solid fa-plus"></i> Nouvelle Soumission
            </a>
        </div>

        <!-- ONGLETS SOUMISSIONS -->
        <div id="nouveau" class="content-section active">
            <?php renderTable(filterByStatus($all_soumissions, ['Nouveau', 'Manque d\'informations'])); ?>
        </div>
        
        <div id="envoye" class="content-section">
            <?php renderTable(filterByStatus($all_soumissions, ['Envoyé', 'Envoyé modification'])); ?>
        </div>
        
        <div id="suivi" class="content-section">
            <?php renderTable(filterByStatus($all_soumissions, ['Rappel', 'Rappel 2', 'Prise de rendez-vous'])); ?>
        </div>
        
        <div id="contrat" class="content-section">
            <?php renderTable(filterByStatus($all_soumissions, ['Contrat'])); ?>
        </div>
        
        <!-- CHANTIERS ORGANISÉS PAR STATUT -->
        <div id="chantiers" class="content-section">
            <?php
            $ordreAffichage = [
                'Dépôt non reçu' => '#EF4444',
                'En cour' => '#10B981',
                'Pas traité' => '#F59E0B',
                'Montassar' => '#9333EA',
                'Cédulé' => '#3B82F6',
                'Confirmé' => '#8B5CF6',
                'Travaux confirmés' => '#EC4899',
                'Chef d\'équipe' => '#6366F1',
                'À terminé et appels de services' => '#F97316',
                'Terminé pas payé' => '#EAB308',
                'Terminé' => '#22C55E'
            ];
            
            foreach($ordreAffichage as $statut => $couleur) {
                if(isset($chantiers_par_statut[$statut])) {
                    renderChantierSection($statut, $chantiers_par_statut[$statut], $couleur);
                }
            }
            
            foreach($chantiers_par_statut as $statut => $data) {
                if(!isset($ordreAffichage[$statut])) {
                    renderChantierSection($statut, $data);
                }
            }
            ?>
        </div>

    </main>

    <!-- MODAL VIEW DETAILS - AFFICHAGE COMPLET -->
    <div id="modalView" class="modal">
        <div class="modal-card">
            <span class="modal-close" onclick="closeModal('modalView')">&times;</span>
            <h3 style="color:var(--primary); margin-bottom:20px;">📋 Détails Complets - Soumission #<span id="v_id"></span></h3>
            
            <div class="section-header">📞 Identification Client</div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Nom Complet</div><div class="info-value" id="v_nom_complet">-</div></div>
                <div class="info-item"><div class="info-label">Téléphone</div><div class="info-value" id="v_telephone">-</div></div>
                <div class="info-item"><div class="info-label">Email</div><div class="info-value" id="v_email">-</div></div>
                <div class="info-item"><div class="info-label">Adresse Projet</div><div class="info-value" id="v_adresse_projet">-</div></div>
                <div class="info-item"><div class="info-label">Source</div><div class="info-value" id="v_source_connaissance">-</div></div>
                <div class="info-item"><div class="info-label">Soumission Existante</div><div class="info-value" id="v_soumission_existante">-</div></div>
            </div>

            <div class="section-header">🏗️ Type de Projet</div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Type Bâtiment</div><div class="info-value" id="v_type_batiment">-</div></div>
                <div class="info-item"><div class="info-label">Installation Par</div><div class="info-value" id="v_installation_par">-</div></div>
                <div class="info-item"><div class="info-label">Modèle</div><div class="info-value" id="v_modele">-</div></div>
                <div class="info-item"><div class="info-label">Dimensions</div><div class="info-value" id="v_dimensions">-</div></div>
                <div class="info-item"><div class="info-label">Hauteur Murs</div><div class="info-value" id="v_hauteur_mur">-</div></div>
                <div class="info-item"><div class="info-label">Pente Toit</div><div class="info-value" id="v_pente_toit">-</div></div>
                <div class="info-item"><div class="info-label">Type Fermes</div><div class="info-value" id="v_type_fermes">-</div></div>
                <div class="info-item"><div class="info-label">Plancher Rangement</div><div class="info-value" id="v_plancher_rangement">-</div></div>
            </div>

            <div class="section-header">🏗️ Dalle de Béton</div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Dalle Béton</div><div class="info-value" id="v_dalle_beton">-</div></div>
                <div class="info-item"><div class="info-label">Isolation Dalle</div><div class="info-value" id="v_isolation_dalle">-</div></div>
            </div>

            <div class="section-header">🌡️ Isolation & Finition</div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Isolation Bâtiment</div><div class="info-value" id="v_isolation_batiment">-</div></div>
                <div class="info-item"><div class="info-label">Finition Intérieure</div><div class="info-value" id="v_finition_interieure">-</div></div>
            </div>

            <div class="section-header">🎨 Extérieur</div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Revêtement Murs</div><div class="info-value" id="v_revetement_mur">-</div></div>
                <div class="info-item"><div class="info-label">Couleur Vinyle</div><div class="info-value" id="v_vinyle_couleur">-</div></div>
                <div class="info-item"><div class="info-label">Revêtement Toit</div><div class="info-value" id="v_revetement_toit">-</div></div>
                <div class="info-item"><div class="info-label">Couleur Bardeaux</div><div class="info-value" id="v_bardeau_couleur">-</div></div>
                <div class="info-item"><div class="info-label">Membrane Toit</div><div class="info-value" id="v_membrane_toit">-</div></div>
                <div class="info-item"><div class="info-label">Ventilateur Maximum</div><div class="info-value" id="v_ventilateur_maximum">-</div></div>
            </div>

            <div class="section-header">🪟 Portes & Fenêtres</div>
            <div class="info-grid">
                <div class="info-item"><div class="info-label">Fenêtres Qté</div><div class="info-value" id="v_fenetres_qte">-</div></div>
                <div class="info-item"><div class="info-label">Type Fenêtres</div><div class="info-value" id="v_fenetres_type">-</div></div>
                <div class="info-item"><div class="info-label">Couleur Fenêtres</div><div class="info-value" id="v_fenetres_couleur">-</div></div>
                <div class="info-item"><div class="info-label">Dimensions Fenêtres</div><div class="info-value" id="v_fenetres_details">-</div></div>
                <div class="info-item"><div class="info-label">Portes Piéton Qté</div><div class="info-value" id="v_portes_pieton_qte">-</div></div>
                <div class="info-item"><div class="info-label">Modèle Porte Piétonne</div><div class="info-value" id="v_portes_pieton_modele">-</div></div>
                <div class="info-item"><div class="info-label">Détails Porte Piétonne</div><div class="info-value" id="v_portes_pieton_type">-</div></div>
                <div class="info-item"><div class="info-label">Fenêtre Porte Garage</div><div class="info-value" id="v_fenetre_porte_garage">-</div></div>
                <div class="info-item"><div class="info-label">Couleur Porte Garage</div><div class="info-value" id="v_portes_garage_couleur">-</div></div>
            </div>

            <div class="section-header">🚪 Portes de Garage</div>
            <div style="background:#F9FAFB; padding:15px; border-radius:8px;">
                <div class="info-label">Détails Complets</div>
                <div id="v_portes_garage_qte_dim" style="margin-top:8px; font-size:14px; color:var(--dark); white-space:pre-wrap;">-</div>
            </div>

            <div class="section-header">💬 Commentaires</div>
            <div style="background:#F9FAFB; padding:15px; border-radius:8px;">
                <div id="v_commentaires" style="font-size:14px; color:var(--dark); white-space:pre-wrap;">-</div>
            </div>

            <div class="section-header">📄 Fichiers Joints</div>
            <div style="background:#F9FAFB; padding:15px; border-radius:8px;">
                <div id="v_fichiers_joints" style="font-size:14px; color:var(--dark);">Aucun fichier joint</div>
            </div>
        </div>
    </div>

    <!-- MODAL ADMIN -->
    <div id="modalAdmin" class="modal">
        <div class="modal-card" style="max-width:550px;">
            <span class="modal-close" onclick="closeModal('modalAdmin')">&times;</span>
            <h3 style="margin-bottom:20px;">Gérer la Soumission</h3>
            
            <form action="action_admin.php" method="POST" enctype="multipart/form-data" id="formAdmin">
                <input type="hidden" name="id_soumission" id="ma_id">
                <input type="hidden" name="email_client" id="ma_email">
                <input type="hidden" name="nom_client" id="ma_nom">
                <input type="hidden" name="texte_promo" id="texte_promo_hidden">

                <div class="form-group">
                    <label class="form-label">Statut (Déclenche Email)</label>
                    <select name="statut_admin" id="ma_statut" class="form-select" onchange="togglePromoSection()">
                        <option value="Nouveau">Nouveau</option>
                        <option value="Envoyé">Envoyé (Joindre PDF)</option>
                        <option value="Rappel">Rappel</option>
                        <option value="Rappel 2">Rappel 2</option>
                        <option value="Contrat">✅ Contrat (Créer Chantier)</option>
                        <option value="Perdu">Perdu</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Joindre PDF Soumission</label>
                    <input type="file" name="fichier_admin" class="form-input" accept=".pdf">
                </div>
                
                <!-- Section Texte Promo - Visible seulement quand Envoyé -->
                <div id="promo-section" class="promo-section" style="display:none;">
                    <h4>📣 Texte Promo (en bas de l'email)</h4>
                    <div class="checkbox-promo">
                        <input type="checkbox" id="inclure_promo" name="inclure_promo" value="1" checked>
                        <label for="inclure_promo">Inclure le texte promo</label>
                    </div>
                    <div id="quill-container">
                        <div id="quill-editor-admin"></div>
                    </div>
                    <button type="button" class="btn-config-promo" onclick="openPromoConfig()">⚙️ Configurer texte par défaut</button>
                </div>

                <button type="submit" class="btn-primary" style="width:100%">Enregistrer</button>
            </form>
        </div>
    </div>
    
    <!-- MODAL CONFIG PROMO -->
    <div id="modalPromoConfig" class="modal">
        <div class="modal-card" style="max-width:550px;">
            <span class="modal-close" onclick="closeModal('modalPromoConfig')">&times;</span>
            <h3 style="margin-bottom:20px; color:#7C3AED;">⚙️ Texte Promo par Défaut</h3>
            <form action="action_admin.php" method="POST" id="formPromoConfig">
                <input type="hidden" name="action" value="save_promo_default">
                <input type="hidden" name="texte_promo_default" id="texte_promo_default_hidden">
                <div id="quill-editor-config"></div>
                <button type="submit" class="btn-primary" style="width:100%; margin-top:15px; background:#7C3AED;">💾 Sauvegarder</button>
            </form>
        </div>
    </div>

    <!-- MODAL CHANTIER -->
    <div id="modalChantier" class="modal">
        <div class="modal-card">
            <span class="modal-close" onclick="closeModal('modalChantier')">&times;</span>
            <h3 style="margin-bottom:20px; color: var(--primary); font-size: 24px;">
                🗝️ Gestion Complète du Chantier
            </h3>
            
            <form action="action_chantier.php" method="POST">
                <input type="hidden" name="chantier_id" id="mc_id">
                
                <div id="alert-bienvenue" style="display:none;" class="alert-box">
                    <strong>⚠️ Courriel de bienvenue non envoyé</strong>
                    <p style="margin-top:5px; font-size:13px;">Cochez la case ci-dessous pour envoyer le courriel de bienvenue au client.</p>
                </div>
                
                <div class="section-header">📋 Informations Client</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Nom du client *</label>
                        <input type="text" name="nom_client" id="mc_nom_client" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Numéro de contrat *</label>
                        <input type="text" name="num_contrat" id="mc_num_contrat" class="form-input" required>
                    </div>
                </div>
                
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email_client" id="mc_email_client" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone *</label>
                        <input type="tel" name="telephone_client" id="mc_telephone_client" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date signature contrat</label>
                        <input type="date" name="date_signature_contrat" id="mc_date_signature_contrat" class="form-input">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Adresse du projet *</label>
                    <input type="text" name="adresse" id="mc_adresse" class="form-input" required>
                </div>
                
                <div class="section-header">👥 Équipe et Suivi</div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">Chef d'équipe</label>
                        <select name="chef_equipe" id="mc_chef" class="form-select">
                            <option value="">Non assigné</option>
                            <option value="Kais Hamdy">Kais Hamdy</option>
                            <option value="Montassar Bedoui">Montassar Bedoui</option>
                            <option value="Erik Gagnon">Erik Gagnon</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Global</label>
                        <select name="statut_global" id="mc_statut" class="form-select">
                            <option value="En cours">En cours</option>
                            <option value="Terminé">Terminé</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Suivi *</label>
                        <select name="statut_suivi" id="mc_statut_suivi" class="form-select" required>
                            <option value="Dépôt non reçu">Dépôt non reçu</option>
                            <option value="Pas traité">Pas traité (Email auto)</option>
                            <option value="Cédulé">Cédulé</option>
                            <option value="Confirmé">Confirmé (Email auto + Notif Mathias)</option>
                            <option value="Date modifié">Date modifié</option>
                            <option value="En cour">En cour</option>
                            <option value="À terminé">À terminé</option>
                            <option value="Terminé pas payé">Terminé pas payé</option>
                            <option value="Terminé">Terminé</option>
                            <option value="Chef d'équipe">Chef d'équipe</option>
                            <option value="Travaux confirmés">Travaux confirmés</option>
                            <option value="2027">2027</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Note Admin</label>
                        <textarea name="note_admin" id="mc_note_admin" class="form-input" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Note pour l'installateur</label>
                        <textarea name="note_pour_installateur" id="mc_note_installateur" class="form-input" rows="2"></textarea>
                    </div>
                </div>
                
                <div class="section-header">🏠 Détails du Projet</div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">Type de projet *</label>
                        <select name="type_projet" id="mc_type_projet" class="form-select" required>
                            <option value="">Sélectionner...</option>
                            <option value="Garage détaché">Garage détaché</option>
                            <option value="Garage attaché">Garage attaché</option>
                            <option value="Carport">Carport</option>
                            <option value="À terminer">À terminer</option>
                            <option value="Appel de service">Appel de service</option>
                            <option value="Dalle de béton">Dalle de béton</option>
                            <option value="Truss">Truss</option>
                            <option value="Charpente">Charpente</option>
                            <option value="Abris d'auto">Abris d'auto</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date début prévue</label>
                        <input type="date" name="periode_debut" id="mc_periode_debut" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date fin prévue</label>
                        <input type="date" name="periode_fin" id="mc_periode_fin" class="form-input">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Durée du projet (jours)</label>
                    <input type="number" name="duree_projet" id="mc_duree_projet" class="form-input">
                </div>
                
                <div class="section-header">🗝️ Dalle de Béton</div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">Dalle par</label>
                        <select name="dalle_type" id="mc_dalle_type" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Giaume">Giaume</option>
                            <option value="Par le client">Par le client</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Dalle</label>
                        <select name="statut_dalle" id="mc_dalle" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Cédulé">Cédulé (Email auto)</option>
                            <option value="Confirmé">Confirmé</option>
                            <option value="En cour">En cour</option>
                            <option value="Terminé">Terminé</option>
                            <option value="Stanby">Stanby</option>
                            <option value="Coulé">Coulé</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date de la dalle</label>
                        <input type="date" name="date_dalle" id="mc_date_dalle" class="form-input">
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Documents dalle</label>
                        <input type="text" name="documents_dalle" id="mc_documents_dalle" class="form-input" placeholder="Lien vers les documents">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Message Giaume</label>
                        <textarea name="message_giaume" id="mc_message_giaume" class="form-input" rows="2"></textarea>
                    </div>
                </div>
                
                <div class="section-header">📐 Plans</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Statut Plans</label>
                        <select name="statut_plan" id="mc_plan" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Commandé">Commandé (Email auto)</option>
                            <option value="En production">En production</option>
                            <option value="Prêt à vérifier">Prêt à vérifier</option>
                            <option value="En cour de modification">En cour de modification (Email auto)</option>
                            <option value="En attente d'approbation">En attente d'approbation (Email auto)</option>
                            <option value="Approuvé">Approuvé (Email auto)</option>
                            <option value="Plans modifié envoyé">Plans modifié envoyé (Email auto)</option>
                            <option value="Documents manquants">Documents manquants (Email auto)</option>
                            <option value="Terminé pas de plans">Terminé pas de plans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Plans fait par</label>
                        <select name="plans_fait_par" id="mc_plans_fait_par" class="form-select">
                            <option value="">Sélectionner...</option>
                            <option value="Nabil Bouzidi">Nabil Bouzidi</option>
                            <option value="Emanuelle">Emanuelle</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Fichier des plans (lien)</label>
                    <input type="text" name="plans_fichier" id="mc_plans_fichier" class="form-input" placeholder="Lien vers les plans">
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">À rajouter au courriel plans</label>
                        <textarea name="a_rajouter_courriel_plans" id="mc_a_rajouter_courriel_plans" class="form-input" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Documents manquants plans</label>
                        <textarea name="documents_manquants_plans" id="mc_documents_manquants_plans" class="form-input" rows="2"></textarea>
                    </div>
                </div>
                
                <div class="section-header">📋 Permis</div>
                <div class="form-group">
                    <label class="form-label">Statut Permis</label>
                    <select name="statut_permis" id="mc_permis" class="form-select">
                        <option value="N/A">N/A</option>
                        <option value="Demandé">Demandé (Email auto)</option>
                        <option value="Reçu">Reçu (Email auto)</option>
                        <option value="Par le client pas reçu">Par le client pas reçu (Email auto)</option>
                        <option value="Par le client reçu">Par le client reçu</option>
                        <option value="Permis refusé par la ville">Permis refusé par la ville (Email auto)</option>
                        <option value="Stanby">Stanby</option>
                    </select>
                </div>
                
                <div class="section-header">🏭 Production</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Statut Truss</label>
                        <select name="statut_truss" id="mc_truss" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="À calculé">À calculé</option>
                            <option value="Dessiné">Dessiné</option>
                            <option value="Imprimé">Imprimé</option>
                            <option value="À la coupe">À la coupe</option>
                            <option value="Prête à produire">Prête à produire</option>
                            <option value="En production">En production</option>
                            <option value="Terminé">Terminé</option>
                            <option value="Stanby">Stanby</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Murs</label>
                        <select name="statut_murs" id="mc_murs" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Dessiné">Dessiné</option>
                            <option value="Imprimé">Imprimé</option>
                            <option value="En cour">En cour</option>
                            <option value="Terminé">Terminé</option>
                            <option value="Stanby">Stanby</option>
                        </select>
                    </div>
                </div>
                
                <div class="section-header">🪟 Fenêtres et Portes</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Fenêtres</label>
                        <select name="fenetres" id="mc_fenetres" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Oui">Oui</option>
                            <option value="Par le client">Par le client</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Fenêtres</label>
                        <select name="statut_fenetres" id="mc_statut_fenetres" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Commandé">Commandé</option>
                            <option value="Reçu">Reçu</option>
                            <option value="2027">2027</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Portes</label>
                        <select name="portes" id="mc_portes" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Oui">Oui</option>
                            <option value="Par le client">Par le client</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Portes</label>
                        <select name="statut_portes" id="mc_statut_portes" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Commandé">Commandé</option>
                            <option value="Approuvé">Approuvé</option>
                            <option value="Reçu">Reçu</option>
                            <option value="Sans">Sans</option>
                            <option value="Stanby">Stanby</option>
                        </select>
                    </div>
                </div>
                
                <div class="section-header">🚪 Porte de Garage</div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">Porte de garage</label>
                        <select name="porte_garage" id="mc_porte_garage" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Oui">Oui</option>
                            <option value="Par le client">Par le client</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Porte de Garage</label>
                        <select name="statut_pg" id="mc_pg" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Commandé">Commandé</option>
                            <option value="Pour approbation">Pour approbation</option>
                            <option value="Approuvé">Approuvé</option>
                            <option value="Non approuvé">Non approuvé</option>
                            <option value="Reçu usine">Reçu usine</option>
                            <option value="Alain">Alain (Email auto)</option>
                            <option value="Confirmé">Confirmé</option>
                            <option value="Installé">Installé</option>
                            <option value="Sans">Sans</option>
                            <option value="Info client pour alain">Info client pour alain</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Installation PG le</label>
                        <input type="date" name="installation_pg_le" id="mc_installation_pg_le" class="form-input">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Fichier PG (lien)</label>
                    <input type="text" name="fichier_pg" id="mc_fichier_pg" class="form-input" placeholder="Lien vers le fichier">
                </div>
                
                <div class="section-header">🎨 Revêtements</div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">Revêtement Extérieur</label>
                        <select name="rev_ext" id="mc_rev_ext" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Oui">Oui</option>
                            <option value="Par le client">Par le client</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type Revêtement</label>
                        <select name="type_rev" id="mc_type_rev" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Vinyle">Vinyle</option>
                            <option value="Tôle">Tôle</option>
                            <option value="Bois">Bois</option>
                            <option value="Fibre de bois">Fibre de bois</option>
                            <option value="Fibro-Ciment">Fibro-Ciment</option>
                            <option value="Bois usiné">Bois usiné</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Statut Revêtement</label>
                        <select name="statut_rev" id="mc_statut_rev" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Commandé">Commandé</option>
                            <option value="Arrivé">Arrivé</option>
                            <option value="Sans">Sans</option>
                            <option value="Stanby">Stanby</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Type de Toit</label>
                        <select name="type_toit" id="mc_type_toit" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Bardeaux">Bardeaux</option>
                            <option value="Tôle">Tôle</option>
                            <option value="Membrane">Membrane</option>
                            <option value="Sans">Sans</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Matériaux</label>
                        <select name="materiaux" id="mc_materiaux" class="form-select">
                            <option value="N/A">N/A</option>
                            <option value="Commandé">Commandé</option>
                            <option value="Livré en chantier">Livré en chantier</option>
                            <option value="Livré en usine">Livré en usine</option>
                            <option value="Préparé en attente">Préparé en attente</option>
                        </select>
                    </div>
                </div>
                
                <div class="section-header">📧 Préférences de Notification</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Préférence notification</label>
                        <select name="preference_notification" id="mc_preference_notification" class="form-select">
                            <option value="courriel">📧 Par courriel</option>
                            <option value="plateforme">🌐 Plateforme uniquement</option>
                        </select>
                    </div>
                    <div class="form-group" style="display: flex; align-items: center; gap: 10px; padding-top: 25px;">
                        <input type="checkbox" name="acompte_paye" id="mc_acompte_paye" style="width: auto;">
                        <label for="mc_acompte_paye" style="margin: 0;">Acompte payé</label>
                    </div>
                </div>
                
                <div class="form-group" style="background: #EFF6FF; padding: 15px; border-radius: 8px; border-left: 4px solid #3B82F6;">
                    <input type="checkbox" name="envoyer_bienvenue" id="mc_envoyer_bienvenue" style="width: auto; margin-right: 10px;">
                    <label for="mc_envoyer_bienvenue" style="margin: 0; font-weight: 600; color: #1E40AF;">
                        📨 Envoyer le courriel de bienvenue maintenant
                    </label>
                    <p style="font-size: 12px; color: #6B7280; margin-top: 5px; margin-left: 23px;">
                        Cochez cette case pour envoyer le courriel de bienvenue avec les infos de paiement
                    </p>
                    
                    <div id="montant_acompte_field" style="display:none; margin-top: 15px; margin-left: 23px;">
                        <label class="form-label">Montant de l'acompte (pour le courriel)</label>
                        <input type="number" name="montant_acompte" id="mc_montant_acompte" class="form-input" placeholder="Ex: 5000" step="0.01">
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="width:100%; margin-top:30px; padding: 15px; font-size: 16px;">
                    <i class="fa-solid fa-save"></i> Enregistrer le chantier
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL HISTORIQUE SUIVI -->
    <div id="modalHistoriqueSuivi" class="modal">
        <div class="modal-card" style="max-width:800px;">
            <span class="modal-close" onclick="closeModal('modalHistoriqueSuivi')">&times;</span>
            <h3 style="margin-bottom:20px; color: var(--primary);">
                <i class="fas fa-history"></i> Historique de Suivi - Soumission #<span id="hist_soumission_id"></span>
            </h3>
            
            <div id="historique_content" style="max-height: 500px; overflow-y: auto;">
                <!-- Le contenu sera chargé dynamiquement via JavaScript -->
                <div style="text-align: center; padding: 40px; color: #9CA3AF;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 32px;"></i>
                    <p style="margin-top: 15px;">Chargement de l'historique...</p>
                </div>
            </div>
        </div>
    </div>

<script>
    function showTab(id, btn) {
        document.querySelectorAll('.content-section').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.nav-btn').forEach(el => el.classList.remove('active'));
        document.getElementById(id).classList.add('active');
        btn.classList.add('active');
        
        const titles = {
            'nouveau': 'Soumissions - À Traiter',
            'envoye': 'Soumissions - Envoyées',
            'suivi': 'Soumissions - En Suivi',
            'contrat': 'Contrats Signés',
            'chantiers': 'Gestion des Chantiers'
        };
        document.getElementById('page-title').textContent = titles[id] || 'Dashboard';
    }

    function closeModal(id) { 
        document.getElementById(id).classList.remove('open'); 
    }

    function openView(d) {
        // Tous les champs basiques
        const basicFields = [
            'id', 'nom_complet', 'telephone', 'email', 'adresse_projet', 'source_connaissance', 'soumission_existante',
            'type_batiment', 'installation_par', 'modele', 'dimensions', 'hauteur_mur', 'pente_toit', 'type_fermes', 'plancher_rangement',
            'dalle_beton', 'isolation_dalle', 'isolation_batiment', 'finition_interieure',
            'revetement_mur', 'vinyle_couleur', 'revetement_toit', 'bardeau_couleur', 'membrane_toit', 'ventilateur_maximum',
            'fenetres_qte', 'fenetres_type', 'fenetres_couleur', 'fenetres_details',
            'portes_pieton_qte', 'portes_pieton_modele', 'portes_pieton_type',
            'portes_garage_qte_dim', 'fenetre_porte_garage', 'portes_garage_couleur', 'commentaires'
        ];
        
        basicFields.forEach(field => {
            const el = document.getElementById('v_' + field);
            if (el) el.textContent = d[field] || '-';
        });
        
        // Fichiers joints
        const fichierEl = document.getElementById('v_fichiers_joints');
        if (d.fichiers_joints && d.fichiers_joints !== '') {
            fichierEl.innerHTML = `<a href="uploads/${d.fichiers_joints}" target="_blank" style="color:var(--primary)"><i class="fa-solid fa-file-pdf"></i> Télécharger</a>`;
        } else {
            fichierEl.textContent = 'Aucun fichier joint';
        }
        
        document.getElementById('modalView').classList.add('open');
    }

    function openAdmin(d) {
        document.getElementById('ma_id').value = d.id;
        document.getElementById('ma_email').value = d.email;
        document.getElementById('ma_nom').value = d.nom_complet;
        document.getElementById('ma_statut').value = d.statut_admin;
        document.getElementById('modalAdmin').classList.add('open');
        togglePromoSection();
    }

    function openChantier(d) {
        document.getElementById('mc_id').value = d.id;
        
        document.getElementById('mc_nom_client').value = d.nom_client || d.soum_nom || '';
        document.getElementById('mc_num_contrat').value = d.num_contrat || '';
        document.getElementById('mc_email_client').value = d.email_client || d.soum_email || '';
        document.getElementById('mc_telephone_client').value = d.telephone_client || d.soum_telephone || '';
        document.getElementById('mc_date_signature_contrat').value = d.date_signature_contrat || '';
        document.getElementById('mc_adresse').value = d.adresse || d.soum_adresse || '';
        
        document.getElementById('mc_chef').value = d.chef_equipe || '';
        document.getElementById('mc_statut').value = d.statut_global || 'En cours';
        document.getElementById('mc_statut_suivi').value = d.statut_suivi || 'Dépôt non reçu';
        document.getElementById('mc_note_admin').value = d.note_admin || '';
        document.getElementById('mc_note_installateur').value = d.note_pour_installateur || '';
        
        document.getElementById('mc_type_projet').value = d.type_projet || d.soum_type || '';
        document.getElementById('mc_periode_debut').value = d.periode_debut || '';
        document.getElementById('mc_periode_fin').value = d.periode_fin || '';
        document.getElementById('mc_duree_projet').value = d.duree_projet || '';
        
        document.getElementById('mc_dalle_type').value = d.dalle_type || 'N/A';
        document.getElementById('mc_dalle').value = d.statut_dalle || 'N/A';
        document.getElementById('mc_date_dalle').value = d.date_dalle || '';
        document.getElementById('mc_documents_dalle').value = d.documents_dalle || '';
        document.getElementById('mc_message_giaume').value = d.message_giaume || '';
        
        document.getElementById('mc_plan').value = d.statut_plan || 'N/A';
        document.getElementById('mc_plans_fait_par').value = d.plans_fait_par || '';
        document.getElementById('mc_plans_fichier').value = d.plans_fichier || '';
        document.getElementById('mc_a_rajouter_courriel_plans').value = d.a_rajouter_courriel_plans || '';
        document.getElementById('mc_documents_manquants_plans').value = d.documents_manquants_plans || '';
        
        document.getElementById('mc_permis').value = d.statut_permis || 'N/A';
        
        document.getElementById('mc_truss').value = d.statut_truss || 'N/A';
        document.getElementById('mc_murs').value = d.statut_murs || 'N/A';
        
        document.getElementById('mc_fenetres').value = d.fenetres || 'N/A';
        document.getElementById('mc_statut_fenetres').value = d.statut_fenetres || 'N/A';
        document.getElementById('mc_portes').value = d.portes || 'N/A';
        document.getElementById('mc_statut_portes').value = d.statut_portes || 'N/A';
        
        document.getElementById('mc_porte_garage').value = d.porte_garage || 'N/A';
        document.getElementById('mc_pg').value = d.statut_pg || 'N/A';
        document.getElementById('mc_installation_pg_le').value = d.installation_pg_le || '';
        document.getElementById('mc_fichier_pg').value = d.fichier_pg || '';
        
        document.getElementById('mc_rev_ext').value = d.rev_ext || 'N/A';
        document.getElementById('mc_type_rev').value = d.type_rev || 'N/A';
        document.getElementById('mc_statut_rev').value = d.statut_rev || 'N/A';
        document.getElementById('mc_type_toit').value = d.type_toit || 'N/A';
        document.getElementById('mc_materiaux').value = d.materiaux || 'N/A';
        
        document.getElementById('mc_preference_notification').value = d.preference_notification || 'courriel';
        document.getElementById('mc_acompte_paye').checked = d.acompte_paye == 1;
        
        if (!d.courriel_bienvenue_envoye || d.courriel_bienvenue_envoye == 0) {
            document.getElementById('alert-bienvenue').style.display = 'block';
        } else {
            document.getElementById('alert-bienvenue').style.display = 'none';
        }
        
        document.getElementById('modalChantier').classList.add('open');
    }

    document.getElementById('mc_envoyer_bienvenue').addEventListener('change', function() {
        document.getElementById('montant_acompte_field').style.display = this.checked ? 'block' : 'none';
    });

    /**
     * Fonction pour changer le statut de suivi d'une soumission
     */
    function changerStatutSuivi(soumissionId, nouveauStatut) {
        // Demander confirmation
        if (!confirm('Changer le statut vers "' + nouveauStatut + '" ?\n\nUn email automatique sera envoyé au client si un template est configuré pour ce statut.')) {
            // Recharger la page pour réinitialiser le select
            location.reload();
            return;
        }
        
        // Demander un commentaire optionnel
        const commentaire = prompt('Commentaire (optionnel) :', '');
        
        // Afficher un indicateur de chargement
        const selectElement = event.target;
        const originalHTML = selectElement.parentElement.innerHTML;
        selectElement.disabled = true;
        selectElement.parentElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mise à jour...';
        
        // Envoyer la requête
        fetch('action_gestion_suivi.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=modifier_statut_soumission&soumission_id=' + soumissionId + 
                  '&nouveau_statut=' + encodeURIComponent(nouveauStatut) + 
                  '&commentaire=' + encodeURIComponent(commentaire || '')
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let message = '✅ Statut mis à jour avec succès!';
                
                if (data.email_envoye) {
                    message += '\n\n📧 Email automatique envoyé au client.';
                } else if (!data.template_trouve) {
                    message += '\n\n⚠️ Aucun template email configuré pour ce statut.';
                }
                
                alert(message);
                location.reload();
            } else {
                alert('❌ Erreur: ' + (data.error || 'Erreur inconnue'));
                location.reload();
            }
        })
        .catch(error => {
            alert('❌ Erreur réseau: ' + error);
            location.reload();
        });
    }

    /**
     * Fonction pour envoyer un rappel à un client
     */
    function envoyerRappel(soumissionId) {
        // Empêcher la propagation pour ne pas déclencher d'autres events
        event.stopPropagation();
        
        // Demander confirmation
        if (!confirm('Envoyer un rappel au client ?\n\nLe client recevra un email avec des boutons pour mettre à jour le statut de son projet.')) {
            return;
        }
        
        // Afficher un indicateur de chargement
        const btn = event.target.closest('.btn-rappel');
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi...';
        
        // Envoyer la requête
        fetch('action_rappel_suivi.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'soumission_id=' + soumissionId + '&type_rappel=standard'
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalHTML;
            
            if (data.success) {
                alert('✅ Rappel envoyé avec succès!\n\n📧 Destinataires: ' + data.destinataires);
            } else {
                alert('❌ Erreur lors de l\'envoi: ' + (data.error || 'Erreur inconnue'));
            }
        })
        .catch(error => {
            btn.disabled = false;
            btn.innerHTML = originalHTML;
            alert('❌ Erreur réseau: ' + error);
        });
    }

    /**
     * Fonction pour afficher l'historique de suivi
     */
    function afficherHistoriqueSuivi(soumissionId) {
        // Empêcher la propagation
        event.stopPropagation();
        
        // Mettre l'ID de la soumission dans le titre
        document.getElementById('hist_soumission_id').textContent = soumissionId;
        
        // Ouvrir la modal
        document.getElementById('modalHistoriqueSuivi').classList.add('open');
        
        // Charger l'historique via AJAX
        fetch('get_historique_suivi.php?soumission_id=' + soumissionId)
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('historique_content');
            
            if (data.success && data.historique && data.historique.length > 0) {
                let html = '<div style="padding: 20px;">';
                
                data.historique.forEach((entry, index) => {
                    const date = new Date(entry.date_changement);
                    const dateStr = date.toLocaleDateString('fr-CA', { 
                        year: 'numeric', 
                        month: 'long', 
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    
                    html += `
                        <div style="border-left: 3px solid var(--primary); padding: 15px; margin-bottom: 15px; background: #F9FAFB; border-radius: 0 8px 8px 0;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                <div>
                                    <strong style="color: var(--primary); font-size: 15px;">${entry.nouveau_statut}</strong>
                                    ${entry.ancien_statut ? `<span style="color: #9CA3AF; font-size: 13px;"> (depuis: ${entry.ancien_statut})</span>` : ''}
                                </div>
                                <span style="font-size: 12px; color: #6B7280;">${dateStr}</span>
                            </div>
                            ${entry.commentaire ? `
                                <div style="background: white; padding: 10px; border-radius: 6px; margin-top: 8px;">
                                    <i class="fas fa-comment" style="color: #9CA3AF; margin-right: 5px;"></i>
                                    <span style="color: #374151; font-size: 14px;">${entry.commentaire}</span>
                                </div>
                            ` : ''}
                            ${entry.utilisateur ? `
                                <div style="margin-top: 8px; font-size: 12px; color: #9CA3AF;">
                                    <i class="fas fa-user"></i> ${entry.utilisateur}
                                </div>
                            ` : ''}
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #9CA3AF;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p>Aucun historique disponible pour cette soumission.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('historique_content').innerHTML = `
                <div style="text-align: center; padding: 40px; color: #EF4444;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>Erreur lors du chargement de l'historique.</p>
                    <p style="font-size: 12px; margin-top: 10px;">${error}</p>
                </div>
            `;
        });
    }

    window.onclick = function(e) { 
        if(e.target.classList.contains('modal')) {
            e.target.classList.remove('open'); 
        }
    };
</script>

<!-- Quill JS -->
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
    var quillAdmin = null;
    var quillConfig = null;
    var textePromoDefault = '<p><strong>🌟 Promo spéciale!</strong></p><p>Rabais équivalent aux deux taxes!</p>';

    // Charger le texte par défaut
    fetch('get_promo_default.php').then(r=>r.json()).then(d=>{if(d.texte)textePromoDefault=d.texte;}).catch(()=>{});

    function initQuillAdmin() {
        if(quillAdmin) return;
        quillAdmin = new Quill('#quill-editor-admin', {
            theme: 'snow',
            modules: { toolbar: [['bold','italic','underline'],[{'color':[]}],['clean']] }
        });
        quillAdmin.root.innerHTML = textePromoDefault;
    }
    
    function initQuillConfig() {
        if(quillConfig) return;
        quillConfig = new Quill('#quill-editor-config', {
            theme: 'snow',
            modules: { toolbar: [['bold','italic','underline'],[{'color':[]}],['clean']] }
        });
        quillConfig.root.innerHTML = textePromoDefault;
    }

    function togglePromoSection() {
        var statut = document.getElementById('ma_statut').value;
        var section = document.getElementById('promo-section');
        if(statut === 'Envoyé') {
            section.style.display = 'block';
            initQuillAdmin();
        } else {
            section.style.display = 'none';
        }
    }
    
    function openPromoConfig() {
        document.getElementById('modalPromoConfig').classList.add('open');
        initQuillConfig();
    }

    document.getElementById('formAdmin').addEventListener('submit', function() {
        if(quillAdmin) document.getElementById('texte_promo_hidden').value = quillAdmin.root.innerHTML;
    });
    
    document.getElementById('formPromoConfig').addEventListener('submit', function() {
        if(quillConfig) document.getElementById('texte_promo_default_hidden').value = quillConfig.root.innerHTML;
    });
    
    document.getElementById('inclure_promo').addEventListener('change', function() {
        document.getElementById('quill-container').style.display = this.checked ? 'block' : 'none';
    });
</script>

</body>
</html>