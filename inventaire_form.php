<?php
session_start();
require 'db.php';
if (!isset($_SESSION['user_email'])) { header('Location: index.php'); exit; }

$id = $_GET['id'] ?? null;
$item = null;

try {
    $categories = $pdo->query("SELECT * FROM inventaire_categories WHERE actif = 1 ORDER BY ordre")->fetchAll(PDO::FETCH_ASSOC);
    $fournisseurs = $pdo->query("SELECT id, nom FROM fournisseurs WHERE actif = 1 ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM inventaire WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) die("Article non trouvé");
    }
} catch (Exception $e) {
    die("Erreur: " . $e->getMessage());
}

$title = $id ? "Modifier l'Article" : "Nouvel Article";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= $title ?> | Inventaire</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary:#D32F2F;--success:#10B981;--dark:#1F2937}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',sans-serif;background:#f5f5f5;padding:20px}
        .container{max-width:900px;margin:0 auto}
        .btn-back{display:inline-flex;align-items:center;gap:10px;padding:10px 20px;background:#f5f5f5;color:#333;text-decoration:none;border-radius:8px;margin-bottom:20px;transition:0.3s}
        .btn-back:hover{background:#e0e0e0}
        .card{background:white;padding:30px;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,0.1)}
        .card h1{color:var(--primary);margin-bottom:30px;display:flex;align-items:center;gap:15px}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
        .form-group{margin-bottom:20px}
        .form-group.full{grid-column:1/-1}
        label{display:block;font-weight:600;margin-bottom:8px;font-size:14px;color:#333}
        label .required{color:var(--primary)}
        input,select,textarea{width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-size:14px;font-family:inherit;transition:0.3s}
        input:focus,select:focus,textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(211,47,47,0.1)}
        textarea{resize:vertical;min-height:100px}
        .section-title{font-size:18px;font-weight:700;color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid #e0e0e0;display:flex;align-items:center;gap:10px}
        .btn-group{display:flex;gap:15px;margin-top:30px;padding-top:30px;border-top:2px solid #e0e0e0}
        .btn{padding:14px 28px;border:none;border-radius:8px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:10px;transition:0.3s;text-decoration:none}
        .btn-primary{background:var(--primary);color:white}
        .btn-primary:hover{background:#b71c1c;transform:translateY(-2px);box-shadow:0 4px 12px rgba(211,47,47,0.3)}
        .btn-secondary{background:#e0e0e0;color:#333}
        .btn-secondary:hover{background:#d0d0d0}
        .help-text{font-size:12px;color:#666;margin-top:4px}
        .alert{padding:12px 16px;border-radius:8px;margin-bottom:20px;display:flex;align-items:center;gap:10px}
        .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
        .alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
    </style>
</head>
<body>
    <div class="container">
        <a href="inventaire.php" class="btn-back"><i class="fas fa-arrow-left"></i> Retour à l'Inventaire</a>
        
        <div class="card">
            <h1>
                <i class="fas fa-<?= $id ? 'edit' : 'plus' ?>"></i>
                <?= $title ?>
            </h1>
            
            <form id="inventaireForm">
                <input type="hidden" name="id" value="<?= $id ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Catégorie <span class="required">*</span></label>
                        <select name="categorie_id" required>
                            <option value="">-- Sélectionnez --</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $item && $item['categorie_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Nom de l'Article <span class="required">*</span></label>
                        <input type="text" name="nom" value="<?= htmlspecialchars($item['nom'] ?? '') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Référence / Code</label>
                        <input type="text" name="reference" value="<?= htmlspecialchars($item['reference'] ?? '') ?>" placeholder="Ex: BOS-2X4-10">
                    </div>
                    
                    <div class="form-group">
                        <label>Fournisseur</label>
                        <select name="fournisseur_id">
                            <option value="">-- Aucun --</option>
                            <?php foreach($fournisseurs as $f): ?>
                                <option value="<?= $f['id'] ?>" <?= $item && $item['fournisseur_id'] == $f['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($f['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="section-title"><i class="fas fa-info-circle"></i> Spécifications</div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Type</label>
                        <input type="text" name="type" value="<?= htmlspecialchars($item['type'] ?? '') ?>" placeholder="Ex: Bois de construction">
                    </div>
                    
                    <div class="form-group">
                        <label>Marque</label>
                        <input type="text" name="marque" value="<?= htmlspecialchars($item['marque'] ?? '') ?>" placeholder="Ex: Sarto, KP">
                    </div>
                    
                    <div class="form-group">
                        <label>Modèle</label>
                        <input type="text" name="modele" value="<?= htmlspecialchars($item['modele'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Couleur</label>
                        <input type="text" name="couleur" value="<?= htmlspecialchars($item['couleur'] ?? '') ?>" placeholder="Ex: Beige, Gris carbone">
                    </div>
                </div>
                
                <div class="section-title"><i class="fas fa-box"></i> Quantités et Prix</div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Quantité Actuelle <span class="required">*</span></label>
                        <input type="number" step="0.01" name="quantite" value="<?= $item['quantite'] ?? '0' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Unité</label>
                        <select name="unite">
                            <option value="unité" <?= ($item['unite'] ?? '') == 'unité' ? 'selected' : '' ?>>Unité</option>
                            <option value="pied" <?= ($item['unite'] ?? '') == 'pied' ? 'selected' : '' ?>>Pied</option>
                            <option value="m²" <?= ($item['unite'] ?? '') == 'm²' ? 'selected' : '' ?>>m²</option>
                            <option value="boîte" <?= ($item['unite'] ?? '') == 'boîte' ? 'selected' : '' ?>>Boîte</option>
                            <option value="bundle" <?= ($item['unite'] ?? '') == 'bundle' ? 'selected' : '' ?>>Bundle</option>
                            <option value="kg" <?= ($item['unite'] ?? '') == 'kg' ? 'selected' : '' ?>>Kg</option>
                            <option value="litre" <?= ($item['unite'] ?? '') == 'litre' ? 'selected' : '' ?>>Litre</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantité Minimale (Alerte)</label>
                        <input type="number" step="0.01" name="quantite_min" value="<?= $item['quantite_min'] ?? '' ?>" placeholder="Seuil alerte stock bas">
                        <div class="help-text">Alerte si la quantité descend en dessous</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Quantité Maximale</label>
                        <input type="number" step="0.01" name="quantite_max" value="<?= $item['quantite_max'] ?? '' ?>" placeholder="Stock maximum">
                    </div>
                    
                    <div class="form-group">
                        <label>Prix Unitaire ($)</label>
                        <input type="number" step="0.01" name="prix_unitaire" value="<?= $item['prix_unitaire'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut">
                            <option value="En stock" <?= ($item['statut'] ?? 'En stock') == 'En stock' ? 'selected' : '' ?>>En stock</option>
                            <option value="Stock bas" <?= ($item['statut'] ?? '') == 'Stock bas' ? 'selected' : '' ?>>Stock bas</option>
                            <option value="Rupture" <?= ($item['statut'] ?? '') == 'Rupture' ? 'selected' : '' ?>>Rupture</option>
                            <option value="Commandé" <?= ($item['statut'] ?? '') == 'Commandé' ? 'selected' : '' ?>>Commandé</option>
                            <option value="Arrivé" <?= ($item['statut'] ?? '') == 'Arrivé' ? 'selected' : '' ?>>Arrivé</option>
                            <option value="À vérifier" <?= ($item['statut'] ?? '') == 'À vérifier' ? 'selected' : '' ?>>À vérifier</option>
                            <option value="Pas commandé" <?= ($item['statut'] ?? '') == 'Pas commandé' ? 'selected' : '' ?>>Pas commandé</option>
                        </select>
                    </div>
                </div>
                
                <div class="section-title"><i class="fas fa-warehouse"></i> Stockage (pour Bois)</div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Bundles Ouverts</label>
                        <input type="text" name="bdle_ouvert" value="<?= htmlspecialchars($item['bdle_ouvert'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Bundles Pleins</label>
                        <input type="text" name="bdle_plein" value="<?= htmlspecialchars($item['bdle_plein'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group full">
                        <label>Emplacement</label>
                        <input type="text" name="emplacement" value="<?= htmlspecialchars($item['emplacement'] ?? '') ?>" placeholder="Ex: Zone A-12-3">
                    </div>
                </div>
                
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" rows="3"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes" rows="3"><?= htmlspecialchars($item['notes'] ?? '') ?></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        <?= $id ? 'Mettre à Jour' : 'Ajouter' ?>
                    </button>
                    <a href="inventaire.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('inventaireForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'save');
            
            fetch('action_inventaire_COMPLET.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert(data.message || 'Article enregistré avec succès!');
                    window.location = 'inventaire.php';
                } else {
                    alert('Erreur: ' + (data.message || 'Une erreur est survenue'));
                }
            })
            .catch(err => {
                alert('Erreur de connexion: ' + err);
            });
        });
    </script>
</body>
</html>
