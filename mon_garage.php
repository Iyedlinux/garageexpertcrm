<?php
// mon_garage.php - Plateforme client pour suivre l'avancement du projet
session_start();
require 'db.php';

// Récupérer l'ID du chantier depuis l'URL (sécurisé par token)
$token = $_GET['token'] ?? '';

if (empty($token)) {
    die("Accès non autorisé");
}

// Récupérer le chantier associé au token
$stmt = $pdo->prepare("
    SELECT c.*, s.nom_complet, s.email, s.telephone 
    FROM chantiers c
    LEFT JOIN soumissions s ON c.soumission_id = s.id
    WHERE MD5(CONCAT(c.id, c.email_client, 'Garage2024SecureKey!')) = ?
");
$stmt->execute([$token]);
$chantier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chantier) {
    die("Chantier introuvable");
}

// Fonction pour obtenir l'icône selon le statut
function getStatusIcon($statut) {
    if (strpos($statut, 'Terminé') !== false || strpos($statut, 'Reçu') !== false) {
        return '✅';
    } elseif (strpos($statut, 'En cour') !== false || strpos($statut, 'En production') !== false) {
        return '🔄';
    } elseif (strpos($statut, 'N/A') !== false || strpos($statut, 'Sans') !== false) {
        return '➖';
    } else {
        return '⏳';
    }
}

// Fonction pour obtenir la couleur selon le statut
function getStatusColor($statut) {
    if (strpos($statut, 'Terminé') !== false || strpos($statut, 'Reçu') !== false) {
        return '#10B981'; // Vert
    } elseif (strpos($statut, 'En cour') !== false || strpos($statut, 'En production') !== false) {
        return '#3B82F6'; // Bleu
    } elseif (strpos($statut, 'N/A') !== false || strpos($statut, 'Sans') !== false) {
        return '#9CA3AF'; // Gris
    } else {
        return '#F59E0B'; // Orange
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Garage - Suivi de projet</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 18px;
            opacity: 0.9;
        }
        
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            margin-bottom: 30px;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #F3F4F6;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        .card-title {
            font-size: 24px;
            font-weight: 700;
            color: #1F2937;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            padding: 15px;
            background: #F9FAFB;
            border-radius: 10px;
        }
        
        .info-label {
            font-size: 12px;
            text-transform: uppercase;
            color: #6B7280;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            color: #1F2937;
            font-weight: 600;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .status-card {
            background: #F9FAFB;
            border-radius: 12px;
            padding: 20px;
            border-left: 4px solid;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .status-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .status-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .status-icon {
            font-size: 24px;
        }
        
        .status-name {
            font-size: 16px;
            font-weight: 600;
            color: #374151;
        }
        
        .status-value {
            font-size: 14px;
            padding: 6px 12px;
            background: white;
            border-radius: 6px;
            display: inline-block;
            margin-top: 10px;
            font-weight: 600;
        }
        
        .timeline {
            position: relative;
            padding-left: 40px;
            margin-top: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #E5E7EB;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        
        .timeline-dot {
            position: absolute;
            left: -32px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #10B981;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #10B981;
        }
        
        .timeline-dot.pending {
            background: #9CA3AF;
            box-shadow: 0 0 0 2px #9CA3AF;
        }
        
        .timeline-content {
            background: #F9FAFB;
            padding: 15px;
            border-radius: 8px;
        }
        
        .timeline-date {
            font-size: 12px;
            color: #6B7280;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .timeline-title {
            font-size: 16px;
            font-weight: 600;
            color: #1F2937;
        }
        
        @media (max-width: 768px) {
            .header h1 { font-size: 32px; }
            .status-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🏗️ Mon Garage</h1>
        <p>Bienvenue <?= htmlspecialchars($chantier['nom_complet']) ?></p>
    </div>
    
    <!-- INFORMATIONS DU PROJET -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon">📋</div>
            <div class="card-title">Informations du projet</div>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Numéro de contrat</div>
                <div class="info-value"><?= htmlspecialchars($chantier['num_contrat'] ?? 'N/A') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Type de projet</div>
                <div class="info-value"><?= htmlspecialchars($chantier['type_projet'] ?? 'N/A') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Chef d'équipe</div>
                <div class="info-value"><?= htmlspecialchars($chantier['chef_equipe'] ?? 'Non assigné') ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Date de début prévue</div>
                <div class="info-value"><?= $chantier['periode_debut'] ? date('d/m/Y', strtotime($chantier['periode_debut'])) : 'À confirmer' ?></div>
            </div>
        </div>
    </div>
    
    <!-- STATUTS DE PRODUCTION -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon">🏭</div>
            <div class="card-title">Avancement de la production</div>
        </div>
        
        <div class="status-grid">
            <!-- MURS -->
            <div class="status-card" style="border-color: <?= getStatusColor($chantier['statut_murs']) ?>">
                <div class="status-header">
                    <div class="status-icon"><?= getStatusIcon($chantier['statut_murs']) ?></div>
                    <div class="status-name">Murs</div>
                </div>
                <div class="status-value" style="color: <?= getStatusColor($chantier['statut_murs']) ?>">
                    <?= htmlspecialchars($chantier['statut_murs']) ?>
                </div>
            </div>
            
            <!-- TRUSS -->
            <div class="status-card" style="border-color: <?= getStatusColor($chantier['statut_truss']) ?>">
                <div class="status-header">
                    <div class="status-icon"><?= getStatusIcon($chantier['statut_truss']) ?></div>
                    <div class="status-name">Truss (Fermes de toit)</div>
                </div>
                <div class="status-value" style="color: <?= getStatusColor($chantier['statut_truss']) ?>">
                    <?= htmlspecialchars($chantier['statut_truss']) ?>
                </div>
            </div>
            
            <!-- FENÊTRES -->
            <?php if ($chantier['fenetres'] != 'Sans' && $chantier['fenetres'] != 'N/A'): ?>
            <div class="status-card" style="border-color: <?= getStatusColor($chantier['statut_fenetres']) ?>">
                <div class="status-header">
                    <div class="status-icon"><?= getStatusIcon($chantier['statut_fenetres']) ?></div>
                    <div class="status-name">Fenêtres</div>
                </div>
                <div class="status-value" style="color: <?= getStatusColor($chantier['statut_fenetres']) ?>">
                    <?= $chantier['statut_fenetres'] == 'Reçu' ? 'Reçues' : 'Pas encore reçues' ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- PORTES -->
            <?php if ($chantier['portes'] != 'Sans' && $chantier['portes'] != 'N/A'): ?>
            <div class="status-card" style="border-color: <?= getStatusColor($chantier['statut_portes']) ?>">
                <div class="status-header">
                    <div class="status-icon"><?= getStatusIcon($chantier['statut_portes']) ?></div>
                    <div class="status-name">Portes</div>
                </div>
                <div class="status-value" style="color: <?= getStatusColor($chantier['statut_portes']) ?>">
                    <?= $chantier['statut_portes'] == 'Reçu' ? 'Reçues' : 'Pas encore reçues' ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- PORTE DE GARAGE -->
            <?php if ($chantier['porte_garage'] != 'Sans' && $chantier['porte_garage'] != 'N/A'): ?>
            <div class="status-card" style="border-color: <?= getStatusColor($chantier['statut_pg']) ?>">
                <div class="status-header">
                    <div class="status-icon"><?= getStatusIcon($chantier['statut_pg']) ?></div>
                    <div class="status-name">Porte de garage</div>
                </div>
                <div class="status-value" style="color: <?= getStatusColor($chantier['statut_pg']) ?>">
                    <?= htmlspecialchars($chantier['statut_pg']) ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- TIMELINE DU PROJET -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon">📅</div>
            <div class="card-title">Chronologie du projet</div>
        </div>
        
        <div class="timeline">
            <!-- Plans -->
            <div class="timeline-item">
                <div class="timeline-dot <?= ($chantier['statut_plan'] == 'Approuvé' || $chantier['statut_plan'] == 'Terminé pas de plans') ? '' : 'pending' ?>"></div>
                <div class="timeline-content">
                    <div class="timeline-date">Plans</div>
                    <div class="timeline-title"><?= htmlspecialchars($chantier['statut_plan']) ?></div>
                </div>
            </div>
            
            <!-- Permis -->
            <div class="timeline-item">
                <div class="timeline-dot <?= ($chantier['statut_permis'] == 'Reçu' || $chantier['statut_permis'] == 'Par le client reçu') ? '' : 'pending' ?>"></div>
                <div class="timeline-content">
                    <div class="timeline-date">Permis</div>
                    <div class="timeline-title"><?= htmlspecialchars($chantier['statut_permis']) ?></div>
                </div>
            </div>
            
            <!-- Dalle -->
            <?php if ($chantier['dalle_type'] != 'Sans' && $chantier['dalle_type'] != 'N/A'): ?>
            <div class="timeline-item">
                <div class="timeline-dot <?= ($chantier['statut_dalle'] == 'Coulé' || $chantier['statut_dalle'] == 'Terminé') ? '' : 'pending' ?>"></div>
                <div class="timeline-content">
                    <div class="timeline-date">Dalle de béton</div>
                    <div class="timeline-title">
                        <?= htmlspecialchars($chantier['statut_dalle']) ?>
                        <?php if ($chantier['date_dalle']): ?>
                        - <?= date('d/m/Y', strtotime($chantier['date_dalle'])) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Construction -->
            <div class="timeline-item">
                <div class="timeline-dot <?= ($chantier['statut_global'] == 'Terminé') ? '' : 'pending' ?>"></div>
                <div class="timeline-content">
                    <div class="timeline-date">Construction</div>
                    <div class="timeline-title">
                        <?= htmlspecialchars($chantier['statut_suivi']) ?>
                        <?php if ($chantier['periode_debut']): ?>
                        - Début: <?= date('d/m/Y', strtotime($chantier['periode_debut'])) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- CONTACT -->
    <div class="card" style="text-align: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
        <h3 style="margin-bottom: 15px;">Une question sur votre projet ?</h3>
        <p style="margin-bottom: 20px; opacity: 0.9;">Notre équipe est là pour vous aider</p>
        <p>
            <strong>📞 Téléphone:</strong> 1-800-XXX-XXXX<br>
            <strong>📧 Email:</strong> info@garageexpert.ca
        </p>
    </div>
</div>

</body>
</html>
