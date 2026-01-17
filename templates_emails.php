<?php
session_start();
require_once 'db.php';

// Vérifier la session
if (!isset($_SESSION['user_email'])) {
    header("Location: index.php");
    exit;
}

// Récupérer tous les templates
$stmt = $pdo->query("
    SELECT * FROM email_templates 
    ORDER BY categorie, nom
");
$templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Grouper par catégorie
$templates_par_categorie = [];
foreach ($templates as $template) {
    $cat = $template['categorie'];
    if (!isset($templates_par_categorie[$cat])) {
        $templates_par_categorie[$cat] = [];
    }
    $templates_par_categorie[$cat][] = $template;
}

// Configuration des catégories
$categories_config = [
    'vente' => [
        'label' => 'Vente & Soumissions',
        'icon' => '💼',
        'color' => '#3B82F6',
        'gradient' => 'linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%)'
    ],
    'chantier' => [
        'label' => 'Chantier & Construction',
        'icon' => '�️',
        'color' => '#F59E0B',
        'gradient' => 'linear-gradient(135deg, #F59E0B 0%, #D97706 100%)'
    ],
    'notification' => [
        'label' => 'Notifications Internes',
        'icon' => '🔔',
        'color' => '#8B5CF6',
        'gradient' => 'linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%)'
    ],
    'autre' => [
        'label' => 'Autres Templates',
        'icon' => '🔧',
        'color' => '#10B981',
        'gradient' => 'linear-gradient(135deg, #10B981 0%, #059669 100%)'
    ]
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Templates Emails - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: #1E293B;
            border-right: 1px solid #334155;
            padding: 30px 20px;
            overflow-y: auto;
            z-index: 1000;
        }

        .logo {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #334155;
        }

        .logo h1 {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, #3B82F6 0%, #8B5CF6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 5px;
        }

        .logo p {
            font-size: 13px;
            color: #64748B;
            font-weight: 500;
        }

        .sidebar-section {
            margin-bottom: 30px;
        }

        .sidebar-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #64748B;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #94A3B8;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #334155;
            color: #F1F5F9;
        }

        .sidebar-link .icon {
            font-size: 20px;
        }

        .sidebar-link .badge {
            margin-left: auto;
            background: #334155;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }

        .back-link {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 15px;
            background: #334155;
            color: #F1F5F9;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 600;
            margin-top: auto;
        }

        .back-link:hover {
            background: #475569;
            transform: translateX(-3px);
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 280px;
            padding: 40px;
            min-height: 100vh;
        }

        /* TOPBAR */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 1px solid #334155;
        }

        .topbar h2 {
            font-size: 32px;
            font-weight: 800;
            color: #F1F5F9;
        }

        .topbar-actions {
            display: flex;
            gap: 15px;
        }

        .search-bar {
            position: relative;
        }

        .search-bar input {
            background: #1E293B;
            border: 1px solid #334155;
            padding: 12px 20px 12px 45px;
            border-radius: 12px;
            color: #F1F5F9;
            width: 300px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .search-bar input:focus {
            outline: none;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .search-bar::before {
            content: '🔍';
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
        }

        .btn-add-template {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-add-template:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        /* INFO ALERT */
        .info-alert {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .info-alert h3 {
            color: #93C5FD;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .info-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }

        .info-item {
            color: #CBD5E1;
            font-size: 13px;
            padding: 8px 12px;
            background: rgba(15, 23, 42, 0.5);
            border-radius: 8px;
        }

        .info-item strong {
            color: #F1F5F9;
            font-family: 'Courier New', monospace;
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #1E293B;
            border: 1px solid #334155;
            border-radius: 16px;
            padding: 25px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.3);
            border-color: #3B82F6;
        }

        .stat-label {
            color: #94A3B8;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .stat-value {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 32px;
            font-weight: 800;
            color: #F1F5F9;
        }

        .stat-icon {
            font-size: 28px;
        }

        /* CATEGORY TABS */
        .category-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
            overflow-x: auto;
            padding-bottom: 10px;
        }

        .category-tab {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            background: #1E293B;
            border: 2px solid #334155;
            border-radius: 12px;
            color: #94A3B8;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }

        .category-tab:hover {
            border-color: #3B82F6;
            color: #F1F5F9;
        }

        .category-tab.active {
            background: linear-gradient(135deg, #3B82F6 0%, #8B5CF6 100%);
            border-color: transparent;
            color: white;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
        }

        .category-tab .count {
            background: rgba(255, 255, 255, 0.2);
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        /* TEMPLATES CONTAINER */
        .templates-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(450px, 1fr));
            gap: 25px;
        }

        /* TEMPLATE CARD */
        .template-card {
            background: #1E293B;
            border: 1px solid #334155;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s;
            position: relative;
        }

        .template-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--category-gradient);
        }

        .template-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            border-color: var(--category-color);
        }

        .template-header-bar {
            padding: 20px;
            background: rgba(15, 23, 42, 0.5);
            border-bottom: 1px solid #334155;
        }

        .template-meta {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .template-title {
            font-size: 18px;
            font-weight: 700;
            color: #F1F5F9;
            margin-bottom: 5px;
        }

        .template-code {
            font-size: 12px;
            color: #64748B;
            font-family: 'Courier New', monospace;
            padding: 2px 8px;
            background: #0F172A;
            border-radius: 6px;
            display: inline-block;
        }

        .template-status {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.2);
            color: #34D399;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .status-inactive {
            background: rgba(239, 68, 68, 0.2);
            color: #F87171;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .template-subject {
            color: #CBD5E1;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
        }

        .template-body {
            padding: 20px;
        }

        .template-description {
            color: #94A3B8;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .template-variables {
            margin-bottom: 20px;
        }

        .variables-label {
            font-size: 11px;
            color: #64748B;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .variables-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .variable-tag {
            background: #0F172A;
            color: #3B82F6;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-family: 'Courier New', monospace;
            font-weight: 600;
            border: 1px solid #334155;
        }

        .template-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: #334155;
            color: #F1F5F9;
        }

        .btn-secondary:hover {
            background: #475569;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 24px;
            color: #F1F5F9;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #64748B;
            font-size: 16px;
        }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: #1E293B;
            border-radius: 20px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid #334155;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
        }

        .modal-header {
            padding: 25px 30px;
            border-bottom: 1px solid #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #F1F5F9;
        }

        .close-btn {
            background: #334155;
            border: none;
            color: #F1F5F9;
            font-size: 28px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .close-btn:hover {
            background: #EF4444;
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #334155;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #F1F5F9;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 10px;
            color: #F1F5F9;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* DESIGN SECTION - NOUVEAU */
        .design-section {
            background: #1E293B;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            border: 2px solid #8B5CF6;
            box-shadow: 0 4px 20px rgba(139, 92, 246, 0.2);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .section-header h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #8B5CF6 0%, #EC4899 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .section-subtitle {
            color: #94A3B8;
            font-size: 14px;
        }

        .design-preview-cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .preview-card {
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 12px;
            overflow: hidden;
        }

        .preview-card-header {
            padding: 15px 20px;
            background: #1E293B;
            border-bottom: 1px solid #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .preview-card-header h3 {
            font-size: 16px;
            font-weight: 600;
        }

        .preview-card-body {
            padding: 20px;
        }

        .html-preview {
            background: white;
            color: #333;
            border-radius: 4px;
            padding: 15px;
            min-height: 150px;
            max-height: 300px;
            overflow: auto;
            font-family: Arial, sans-serif;
            border: 1px solid #E2E8F0;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-info {
            background: rgba(59, 130, 246, 0.2);
            color: #93C5FD;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #334155;
        }

        .tab-btn {
            padding: 12px 20px;
            background: none;
            border: none;
            color: #94A3B8;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }

        .tab-btn:hover {
            color: #E2E8F0;
        }

        .tab-btn.active {
            color: #3B82F6;
            border-bottom-color: #3B82F6;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Code Editor */
        .code-editor {
            width: 100%;
            padding: 15px;
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 6px;
            color: #E2E8F0;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.5;
            resize: vertical;
        }

        .code-editor:focus {
            outline: none;
            border-color: #3B82F6;
        }

        /* Color Picker */
        .color-picker-wrapper {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .color-picker-wrapper input[type="color"] {
            width: 60px;
            height: 40px;
            border: 1px solid #334155;
            border-radius: 6px;
            cursor: pointer;
        }

        .color-picker-wrapper input[type="text"] {
            flex: 1;
            padding: 10px 15px;
            background: #0F172A;
            border: 1px solid #334155;
            border-radius: 6px;
            color: #E2E8F0;
            font-family: monospace;
        }

        /* Email Preview */
        .email-preview-container {
            background: white;
            border: 1px solid #334155;
            border-radius: 8px;
            overflow: hidden;
            height: 500px;
        }

        .email-preview-frame {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Alert */
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 14px;
        }

        .alert-info {
            background: rgba(59, 130, 246, 0.1);
            border: 1px solid rgba(59, 130, 246, 0.3);
            color: #93C5FD;
        }

        .alert code {
            background: rgba(0, 0, 0, 0.2);
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }

        /* Help Text */
        .help-text {
            display: block;
            font-size: 12px;
            color: #94A3B8;
            margin-top: 5px;
            font-weight: 400;
        }

        /* Modal Large */
        .modal-large {
            max-width: 900px;
            width: 90%;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .templates-container {
                grid-template-columns: 1fr;
            }

            .design-preview-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">
            <h1>📧 Emails</h1>
            <p>Gestion des Templates</p>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-title">Navigation</div>
            <a href="#" class="sidebar-link active">
                <span class="icon">📝</span>
                <span>Tous les templates</span>
                <span class="badge"><?= count($templates) ?></span>
            </a>
            <?php foreach ($categories_config as $cat => $config): ?>
                <?php if (isset($templates_par_categorie[$cat])): ?>
                <a href="#cat-<?= $cat ?>" class="sidebar-link">
                    <span class="icon"><?= $config['icon'] ?></span>
                    <span><?= $config['label'] ?></span>
                    <span class="badge"><?= count($templates_par_categorie[$cat]) ?></span>
                </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="sidebar-section">
            <div class="sidebar-title">Stats</div>
            <div style="padding: 15px; background: #334155; border-radius: 10px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span style="color: #64748B; font-size: 13px;">Actifs</span>
                    <span style="color: #10B981; font-weight: 700;"><?= count(array_filter($templates, fn($t) => $t['actif'])) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #64748B; font-size: 13px;">Inactifs</span>
                    <span style="color: #EF4444; font-weight: 700;"><?= count(array_filter($templates, fn($t) => !$t['actif'])) ?></span>
                </div>
            </div>
        </div>

        <a href="nouveau_template.php" class="sidebar-link" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; margin-bottom: 15px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">
            <span class="icon">➕</span>
            <span>Nouveau Template</span>
        </a>

        <a href="dashboard.php" class="back-link">
            <span>←</span>
            <span>Retour au Dashboard</span>
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- TOPBAR -->
        <div class="topbar">
            <h2>🔧 Gestion des Templates</h2>
            <div class="topbar-actions">
                <div class="search-bar">
                    <input type="text" id="searchInput" placeholder="Rechercher un template...">
                </div>
                <a href="nouveau_template.php" class="btn-add-template">
                    <span>➕</span>
                    <span>Nouveau Template</span>
                </a>
            </div>
        </div>

        <!-- SECTION: Design Global (Header & Footer) - NOUVEAU -->
        <div class="design-section">
            <div class="section-header">
                <div>
                    <h2>🎨 Design Global des Emails</h2>
                    <p class="section-subtitle">Modifiez le header (en-tête) et le footer (pied de page) de tous vos emails</p>
                </div>
                <button class="btn-primary" onclick="openDesignEditor()">
                    <span>✏️</span> Modifier le Design
                </button>
            </div>
            
            <div class="design-preview-cards">
                <!-- Card Header -->
                <div class="preview-card">
                    <div class="preview-card-header">
                        <h3>📄 Header (En-tête)</h3>
                        <span class="badge badge-info">Apparaît en haut de chaque email</span>
                    </div>
                    <div class="preview-card-body">
                        <div id="headerPreview" class="html-preview"></div>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <div class="preview-card">
                    <div class="preview-card-header">
                        <h3>📄 Footer (Pied de page)</h3>
                        <span class="badge badge-info">Apparaît en bas de chaque email</span>
                    </div>
                    <div class="preview-card-body">
                        <div id="footerPreview" class="html-preview"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- INFO ALERT -->
        <div class="info-alert">
            <h3>💡 Variables disponibles</h3>
            <div class="info-content">
                <div class="info-item"><strong>{{nom}}</strong> - Nom du client</div>
                <div class="info-item"><strong>{{email}}</strong> - Email</div>
                <div class="info-item"><strong>{{telephone}}</strong> - Téléphone</div>
                <div class="info-item"><strong>{{link}}</strong> - Lien document</div>
                <div class="info-item"><strong>{{date}}</strong> - Date</div>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Templates</div>
                <div class="stat-value">
                    <span class="stat-icon">📊</span>
                    <span><?= count($templates) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Templates Actifs</div>
                <div class="stat-value">
                    <span class="stat-icon">✅</span>
                    <span><?= count(array_filter($templates, fn($t) => $t['actif'])) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Catégories</div>
                <div class="stat-value">
                    <span class="stat-icon">🗂️</span>
                    <span><?= count($templates_par_categorie) ?></span>
                </div>
            </div>
        </div>

        <!-- CATEGORY TABS -->
        <div class="category-tabs">
            <button class="category-tab active" onclick="filterCategory('all')">
                <span>Tous</span>
                <span class="count"><?= count($templates) ?></span>
            </button>
            <?php foreach ($categories_config as $cat => $config): ?>
                <?php if (isset($templates_par_categorie[$cat])): ?>
                <button class="category-tab" onclick="filterCategory('<?= $cat ?>')">
                    <span><?= $config['icon'] ?></span>
                    <span><?= $config['label'] ?></span>
                    <span class="count"><?= count($templates_par_categorie[$cat]) ?></span>
                </button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <!-- TEMPLATES GRID -->
        <?php if (!empty($templates)): ?>
            <?php foreach ($templates_par_categorie as $categorie => $templates_cat): ?>
            <div id="cat-<?= $categorie ?>" class="category-content" style="margin-bottom: 50px;">
                <div class="templates-container">
                    <?php foreach ($templates_cat as $template): 
                        $config = $categories_config[$categorie];
                        $variables = json_decode($template['variables_disponibles'], true) ?? [];
                    ?>
                    <div class="template-card" 
                         style="--category-color: <?= $config['color'] ?>; --category-gradient: <?= $config['gradient'] ?>"
                         data-category="<?= $categorie ?>">
                        
                        <div class="template-header-bar">
                            <div class="template-meta">
                                <div>
                                    <div class="template-title"><?= htmlspecialchars($template['nom']) ?></div>
                                    <div class="template-code"><?= htmlspecialchars($template['code']) ?></div>
                                </div>
                                <div class="template-status <?= $template['actif'] ? 'status-active' : 'status-inactive' ?>">
                                    <span><?= $template['actif'] ? '●' : '○' ?></span>
                                    <span><?= $template['actif'] ? 'Actif' : 'Inactif' ?></span>
                                </div>
                            </div>
                            <div class="template-subject">
                                <?= htmlspecialchars($template['sujet']) ?>
                            </div>
                        </div>

                        <div class="template-body">
                            <?php if (!empty($template['description'])): ?>
                            <div class="template-description">
                                <?= htmlspecialchars($template['description']) ?>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($variables)): ?>
                            <div class="template-variables">
                                <div class="variables-label">Variables disponibles</div>
                                <div class="variables-list">
                                    <?php foreach ($variables as $var => $desc): ?>
                                    <span class="variable-tag">{{<?= htmlspecialchars($var) ?>}}</span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="template-actions">
                                <a href="editeur_template.php?id=<?= $template['id'] ?>" class="btn btn-primary">
                                    <span>✏️</span>
                                    <span>Modifier</span>
                                </a>
                                <a href="preview_template.php?id=<?= $template['id'] ?>" class="btn btn-secondary" target="_blank">
                                    <span>👁️</span>
                                    <span>Aperçu</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🔭</div>
                <h3>Aucun template trouvé</h3>
                <p>Importez d'abord les templates depuis le fichier SQL fourni.</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- MODAL: Éditeur de Design -->
    <div id="designModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2>🎨 Modifier le Design des Emails</h2>
                <button class="close-btn" onclick="closeDesignModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <div class="tabs">
                    <button class="tab-btn active" onclick="switchTab('header')">📄 Header</button>
                    <button class="tab-btn" onclick="switchTab('footer')">📄 Footer</button>
                    <button class="tab-btn" onclick="switchTab('preview')">👁️ Aperçu</button>
                </div>
                
                <!-- Tab: Header -->
                <div id="tab-header" class="tab-content active">
                    <div class="form-group">
                        <label>
                            HTML du Header (En-tête)
                            <span class="help-text">Le header apparaît en haut de tous les emails</span>
                        </label>
                        <textarea id="headerHtml" class="code-editor" rows="15" placeholder="Code HTML du header..."></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        💡 <strong>Astuce:</strong> Le header doit contenir la balise ouvrante <code>&lt;div&gt;</code> mais PAS la balise fermante. 
                        Le contenu de l'email sera inséré après le header.
                    </div>
                </div>
                
                <!-- Tab: Footer -->
                <div id="tab-footer" class="tab-content">
                    <div class="form-group">
                        <label>
                            HTML du Footer (Pied de page)
                            <span class="help-text">Le footer apparaît en bas de tous les emails (signature + copyright)</span>
                        </label>
                        <textarea id="footerHtml" class="code-editor" rows="15" placeholder="Code HTML du footer..."></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        💡 <strong>Astuce:</strong> Le footer doit fermer toutes les balises ouvertes dans le header et contenir votre signature.
                    </div>
                </div>
                
                <!-- Tab: Preview -->
                <div id="tab-preview" class="tab-content">
                    <div class="form-group">
                        <label>Aperçu complet de l'email</label>
                        <div class="email-preview-container">
                            <iframe id="previewFrame" class="email-preview-frame"></iframe>
                        </div>
                    </div>
                    
                    <button class="btn-secondary" onclick="refreshPreview()">
                        🔄 Rafraîchir l'aperçu
                    </button>
                </div>
                
                <!-- Couleur primaire -->
                <div class="form-group">
                    <label>
                        Couleur primaire
                        <span class="help-text">Couleur principale utilisée dans vos emails</span>
                    </label>
                    <div class="color-picker-wrapper">
                        <input type="color" id="couleurPrimaire" value="#D32F2F">
                        <input type="text" id="couleurPrimaireText" value="#D32F2F" readonly>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button class="btn-secondary" onclick="resetDesign()">
                    🔄 Réinitialiser au design par défaut
                </button>
                <div style="flex: 1;"></div>
                <button class="btn-secondary" onclick="closeDesignModal()">Annuler</button>
                <button class="btn-primary" onclick="saveDesign()">
                    💾 Sauvegarder
                </button>
            </div>
        </div>
    </div>

    <script>
        // ======================================
        // GESTION DES TEMPLATES (existant)
        // ======================================
        
        // Filter by category
        function filterCategory(category) {
            const cards = document.querySelectorAll('.template-card');
            const tabs = document.querySelectorAll('.category-tab');
            
            // Update active tab
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.closest('.category-tab').classList.add('active');
            
            // Filter cards
            cards.forEach(card => {
                if (category === 'all' || card.dataset.category === category) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const search = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.template-card');
            
            cards.forEach(card => {
                const title = card.querySelector('.template-title').textContent.toLowerCase();
                const code = card.querySelector('.template-code').textContent.toLowerCase();
                const subject = card.querySelector('.template-subject').textContent.toLowerCase();
                
                if (title.includes(search) || code.includes(search) || subject.includes(search)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Smooth scroll to category
        document.querySelectorAll('a[href^="#cat-"]').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // ======================================
        // GESTION DU DESIGN (NOUVEAU)
        // ======================================
        
        // Variables globales
        let currentDesignId = null;

        // Charger le design au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            loadCurrentDesign();
            
            // Synchroniser le color picker avec le champ texte
            document.getElementById('couleurPrimaire').addEventListener('input', function() {
                document.getElementById('couleurPrimaireText').value = this.value;
            });
        });

        // Charger le design actuel
        function loadCurrentDesign() {
            fetch('action_email_design.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.design) {
                    currentDesignId = data.design.id;
                    
                    // Afficher les aperçus
                    document.getElementById('headerPreview').innerHTML = data.design.header_html;
                    document.getElementById('footerPreview').innerHTML = data.design.footer_html;
                    
                    // Pré-remplir le modal
                    document.getElementById('headerHtml').value = data.design.header_html;
                    document.getElementById('footerHtml').value = data.design.footer_html;
                    document.getElementById('couleurPrimaire').value = data.design.couleur_primaire || '#D32F2F';
                    document.getElementById('couleurPrimaireText').value = data.design.couleur_primaire || '#D32F2F';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('❌ Erreur lors du chargement du design');
            });
        }

        // Ouvrir l'éditeur
        function openDesignEditor() {
            document.getElementById('designModal').style.display = 'flex';
        }

        // Fermer l'éditeur
        function closeDesignModal() {
            document.getElementById('designModal').style.display = 'none';
        }

        // Changer d'onglet
        function switchTab(tabName) {
            // Retirer la classe active de tous les boutons et contenus
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            // Activer l'onglet sélectionné
            event.target.classList.add('active');
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // Si c'est l'onglet preview, rafraîchir l'aperçu
            if (tabName === 'preview') {
                refreshPreview();
            }
        }

        // Rafraîchir l'aperçu
        function refreshPreview() {
            const header = document.getElementById('headerHtml').value;
            const footer = document.getElementById('footerHtml').value;
            const exempleContenu = '<p>Bonjour <strong>Jean Tremblay</strong>,</p><p>Ceci est un exemple d\'email pour visualiser votre design.</p><p>Votre soumission est prête!</p>';
            
            const fullHtml = `
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <style>body { margin: 0; padding: 20px; background: #f5f5f5; }</style>
                </head>
                <body>
                    ${header}
                    ${exempleContenu}
                    ${footer}
                </body>
                </html>
            `;
            
            const iframe = document.getElementById('previewFrame');
            iframe.srcdoc = fullHtml;
        }

        // Sauvegarder le design
        function saveDesign() {
            const header = document.getElementById('headerHtml').value;
            const footer = document.getElementById('footerHtml').value;
            const couleur = document.getElementById('couleurPrimaire').value;
            
            if (!header.trim() || !footer.trim()) {
                alert('❌ Le header et le footer ne peuvent pas être vides');
                return;
            }
            
            // Afficher un loader
            const btn = event.target;
            const originalText = btn.textContent;
            btn.textContent = '⏳ Sauvegarde...';
            btn.disabled = true;
            
            fetch('action_email_design.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update&id=${currentDesignId}&header_html=${encodeURIComponent(header)}&footer_html=${encodeURIComponent(footer)}&couleur_primaire=${encodeURIComponent(couleur)}`
            })
            .then(response => response.json())
            .then(data => {
                btn.textContent = originalText;
                btn.disabled = false;
                
                if (data.success) {
                    alert('✅ ' + data.message);
                    closeDesignModal();
                    loadCurrentDesign(); // Recharger pour afficher les modifications
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                btn.textContent = originalText;
                btn.disabled = false;
                console.error('Erreur:', error);
                alert('❌ Erreur lors de la sauvegarde');
            });
        }

        // Réinitialiser au design par défaut
        function resetDesign() {
            if (!confirm('⚠️ Voulez-vous vraiment réinitialiser le design au design par défaut? Cette action remplacera vos modifications actuelles.')) {
                return;
            }
            
            fetch('action_email_design.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=reset&id=${currentDesignId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    
                    // Mettre à jour les champs
                    document.getElementById('headerHtml').value = data.header;
                    document.getElementById('footerHtml').value = data.footer;
                    document.getElementById('couleurPrimaire').value = data.couleur;
                    document.getElementById('couleurPrimaireText').value = data.couleur;
                    
                    loadCurrentDesign();
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('❌ Erreur lors de la réinitialisation');
            });
        }
    </script>
</body>
</html>
