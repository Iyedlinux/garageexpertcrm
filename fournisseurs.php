<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

// Récupérer tous les fournisseurs
try {
    $stmt = $pdo->query("SELECT * FROM fournisseurs WHERE actif = 1 ORDER BY nom ASC");
    $fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt_inactifs = $pdo->query("SELECT * FROM fournisseurs WHERE actif = 0 ORDER BY nom ASC");
    $fournisseurs_inactifs = $stmt_inactifs->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    $fournisseurs = [];
    $fournisseurs_inactifs = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Fournisseurs | Garage Expert</title>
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
        body { font-family: 'Inter', sans-serif; background-color: var(--light); color: #333; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        
        .page-header { background: white; padding: 30px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .page-header h1 { margin: 0 0 10px 0; color: var(--primary); font-size: 28px; display: flex; align-items: center; gap: 15px; }
        .page-header p { margin: 0; color: #666; }
        
        .btn-back { display: inline-flex; align-items: center; gap: 10px; padding: 10px 20px; background: #f5f5f5; color: #333; text-decoration: none; border-radius: 8px; margin-bottom: 20px; transition: 0.3s; }
        .btn-back:hover { background: #e0e0e0; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-card h3 { margin: 0 0 5px 0; color: #666; font-size: 14px; font-weight: 500; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: var(--primary); }
        
        .actions-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .search-box { position: relative; flex: 1; max-width: 400px; }
        .search-box input { width: 100%; padding: 12px 40px 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; }
        .search-box i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #999; }
        
        .btn { padding: 12px 24px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; transition: 0.3s; display: inline-flex; align-items: center; gap: 10px; text-decoration: none; font-size: 14px; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 4px 8px rgba(211, 47, 47, 0.3); }
        .btn-secondary { background: #f5f5f5; color: #333; }
        .btn-secondary:hover { background: #e0e0e0; }
        
        .table-container { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #f8f9fa; }
        th { text-align: left; padding: 15px 20px; font-weight: 600; color: #333; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 15px 20px; border-bottom: 1px solid #f0f0f0; }
        tr:hover { background: #f8f9fa; }
        tr:last-child td { border-bottom: none; }
        
        .action-btns { display: flex; gap: 8px; }
        .action-btn { width: 35px; height: 35px; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: 0.2s; }
        .btn-view { background: #e3f2fd; color: #1976d2; }
        .btn-view:hover { background: #1976d2; color: white; }
        .btn-edit { background: #fff3e0; color: #f57c00; }
        .btn-edit:hover { background: #f57c00; color: white; }
        .btn-delete { background: #ffebee; color: #c62828; }
        .btn-delete:hover { background: #c62828; color: white; }
        .btn-activate { background: #d4edda; color: #155724; }
        .btn-activate:hover { background: #155724; color: white; }
        
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal.show { display: flex; }
        .modal-content { background: white; border-radius: 12px; width: 90%; max-width: 700px; max-height: 90vh; overflow-y: auto; }
        .modal-header { padding: 25px 30px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { margin: 0; color: var(--primary); font-size: 22px; }
        .modal-close { font-size: 28px; cursor: pointer; color: #999; border: none; background: none; }
        .modal-close:hover { color: #333; }
        .modal-body { padding: 30px; }
        
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; font-size: 14px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; font-family: 'Inter', sans-serif; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(211, 47, 47, 0.1); }
        .form-group textarea { min-height: 100px; resize: vertical; }
        
        .modal-footer { padding: 20px 30px; border-top: 1px solid #f0f0f0; display: flex; justify-content: flex-end; gap: 10px; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #999; }
        .empty-state i { font-size: 64px; margin-bottom: 20px; }
        .empty-state h3 { margin: 0 0 10px 0; color: #666; }
        
        .section-title { margin: 40px 0 20px 0; padding-bottom: 10px; border-bottom: 2px solid var(--primary); color: var(--primary); font-size: 20px; font-weight: 700; }
        
        .badge { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .badge-inactive { background: #f0f0f0; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Bouton retour -->
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Retour au Dashboard
        </a>

        <!-- En-tête -->
        <div class="page-header">
            <h1><i class="fas fa-truck"></i> Gestion des Fournisseurs</h1>
            <p>Gérez vos fournisseurs et leurs informations de contact</p>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Actifs</h3>
                <div class="value"><?php echo count($fournisseurs); ?></div>
            </div>
            <div class="stat-card">
                <h3>Avec Email</h3>
                <div class="value"><?php echo count(array_filter($fournisseurs, fn($f) => !empty($f['email']))); ?></div>
            </div>
            <div class="stat-card">
                <h3>Avec Contact</h3>
                <div class="value"><?php echo count(array_filter($fournisseurs, fn($f) => !empty($f['contact']))); ?></div>
            </div>
            <div class="stat-card">
                <h3>Inactifs</h3>
                <div class="value"><?php echo count($fournisseurs_inactifs); ?></div>
            </div>
        </div>

        <!-- Barre d'actions -->
        <div class="actions-bar">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Rechercher un fournisseur...">
                <i class="fas fa-search"></i>
            </div>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Ajouter un Fournisseur
            </button>
        </div>

        <!-- Tableau des fournisseurs actifs -->
        <div class="table-container">
            <table id="fournisseursTable">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Téléphone</th>
                        <th>Ville</th>
                        <th>Dernière MAJ</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($fournisseurs)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="fas fa-truck"></i>
                                    <h3>Aucun fournisseur</h3>
                                    <p>Ajoutez votre premier fournisseur pour commencer</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($fournisseurs as $f): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($f['nom']); ?></strong></td>
                                <td><?php echo $f['email'] ? htmlspecialchars($f['email']) : '<span style="color: #999;">—</span>'; ?></td>
                                <td><?php echo $f['contact'] ? htmlspecialchars($f['contact']) : '<span style="color: #999;">—</span>'; ?></td>
                                <td><?php echo $f['telephone'] ? htmlspecialchars($f['telephone']) : '<span style="color: #999;">—</span>'; ?></td>
                                <td><?php echo $f['ville'] ? htmlspecialchars($f['ville']) : '<span style="color: #999;">—</span>'; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($f['date_modification'])); ?></td>
                                <td style="text-align: center;">
                                    <div class="action-btns">
                                        <button class="action-btn btn-view" onclick='viewFournisseur(<?php echo json_encode($f); ?>)' title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn btn-edit" onclick='editFournisseur(<?php echo json_encode($f); ?>)' title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn btn-delete" onclick="toggleFournisseur(<?php echo $f['id']; ?>, 0)" title="Désactiver">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Fournisseurs inactifs -->
        <?php if (!empty($fournisseurs_inactifs)): ?>
            <h2 class="section-title">Fournisseurs Inactifs (<?php echo count($fournisseurs_inactifs); ?>)</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Contact</th>
                            <th>Téléphone</th>
                            <th>Désactivé le</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fournisseurs_inactifs as $f): ?>
                            <tr style="opacity: 0.6;">
                                <td><strong><?php echo htmlspecialchars($f['nom']); ?></strong> <span class="badge badge-inactive">Inactif</span></td>
                                <td><?php echo $f['email'] ? htmlspecialchars($f['email']) : '—'; ?></td>
                                <td><?php echo $f['contact'] ? htmlspecialchars($f['contact']) : '—'; ?></td>
                                <td><?php echo $f['telephone'] ? htmlspecialchars($f['telephone']) : '—'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($f['date_modification'])); ?></td>
                                <td style="text-align: center;">
                                    <button class="action-btn btn-activate" onclick="toggleFournisseur(<?php echo $f['id']; ?>, 1)" title="Réactiver">
                                        <i class="fas fa-check-circle"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Ajouter/Modifier -->
    <div id="formModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Ajouter un Fournisseur</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form id="fournisseurForm" onsubmit="saveFournisseur(event)">
                <div class="modal-body">
                    <input type="hidden" id="fournisseur_id" name="id">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nom du Fournisseur *</label>
                            <input type="text" name="nom" id="nom" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Personne Contact</label>
                            <input type="text" name="contact" id="contact">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" id="email">
                        </div>
                        
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="text" name="telephone" id="telephone">
                        </div>
                    </div>
                    
                    <div class="form-group full">
                        <label>Adresse</label>
                        <input type="text" name="adresse" id="adresse">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ville</label>
                            <input type="text" name="ville" id="ville">
                        </div>
                        
                        <div class="form-group">
                            <label>Code Postal</label>
                            <input type="text" name="code_postal" id="code_postal">
                        </div>
                    </div>
                    
                    <div class="form-group full">
                        <label>Notes</label>
                        <textarea name="notes" id="notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Voir -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Détails du Fournisseur</h2>
                <button class="modal-close" onclick="closeViewModal()">&times;</button>
            </div>
            <div class="modal-body" id="viewContent"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeViewModal()">Fermer</button>
            </div>
        </div>
    </div>

    <script>
        // Recherche
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#fournisseursTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Ouvrir modal ajout
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un Fournisseur';
            document.getElementById('fournisseurForm').reset();
            document.getElementById('fournisseur_id').value = '';
            document.getElementById('formModal').classList.add('show');
        }

        // Modifier fournisseur
        function editFournisseur(data) {
            document.getElementById('modalTitle').textContent = 'Modifier le Fournisseur';
            document.getElementById('fournisseur_id').value = data.id;
            document.getElementById('nom').value = data.nom || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('contact').value = data.contact || '';
            document.getElementById('telephone').value = data.telephone || '';
            document.getElementById('adresse').value = data.adresse || '';
            document.getElementById('ville').value = data.ville || '';
            document.getElementById('code_postal').value = data.code_postal || '';
            document.getElementById('notes').value = data.notes || '';
            document.getElementById('formModal').classList.add('show');
        }

        // Voir fournisseur
        function viewFournisseur(data) {
            const content = `
                <div style="display: grid; gap: 15px;">
                    <div style="border-bottom: 1px solid #f0f0f0; padding-bottom: 10px;">
                        <strong>Nom:</strong><br>
                        <span style="font-size: 18px; color: var(--primary);">${data.nom}</span>
                    </div>
                    <div><strong>Email:</strong><br>${data.email || '<span style="color: #999;">Non renseigné</span>'}</div>
                    <div><strong>Personne Contact:</strong><br>${data.contact || '<span style="color: #999;">Non renseigné</span>'}</div>
                    <div><strong>Téléphone:</strong><br>${data.telephone || '<span style="color: #999;">Non renseigné</span>'}</div>
                    <div><strong>Adresse:</strong><br>${data.adresse || '<span style="color: #999;">Non renseigné</span>'}</div>
                    <div><strong>Ville:</strong><br>${data.ville || '<span style="color: #999;">Non renseigné</span>'}</div>
                    <div><strong>Code Postal:</strong><br>${data.code_postal || '<span style="color: #999;">Non renseigné</span>'}</div>
                    <div><strong>Notes:</strong><br>${data.notes || '<span style="color: #999;">Aucune note</span>'}</div>
                    <div style="border-top: 1px solid #f0f0f0; padding-top: 10px; font-size: 12px; color: #999;">
                        <strong>Créé le:</strong> ${new Date(data.date_creation).toLocaleString('fr-FR')}<br>
                        <strong>Modifié le:</strong> ${new Date(data.date_modification).toLocaleString('fr-FR')}
                    </div>
                </div>
            `;
            document.getElementById('viewContent').innerHTML = content;
            document.getElementById('viewModal').classList.add('show');
        }

        // Sauvegarder
        function saveFournisseur(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            
            fetch('action_fournisseur.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Fournisseur enregistré avec succès!');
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

        // Activer/Désactiver
        function toggleFournisseur(id, actif) {
            const message = actif ? 'Réactiver ce fournisseur ?' : 'Désactiver ce fournisseur ?';
            if (!confirm(message)) return;
            
            fetch('action_fournisseur.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=toggle&id=${id}&actif=${actif}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }

        // Fermer modals
        function closeModal() {
            document.getElementById('formModal').classList.remove('show');
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('show');
        }

        // Fermer modal en cliquant à l'extérieur
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>
