<?php
session_start();
require 'db.php';

// Activer les erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h2>🔍 DIAGNOSTIC D'ENREGISTREMENT DES SOUMISSIONS</h2>";
echo "<hr>";

// TEST 1: Vérifier la connexion à la base de données
echo "<h3>✅ TEST 1: Connexion à la base de données</h3>";
try {
    $test_query = $pdo->query("SELECT 1");
    echo "<p style='color:green;'>✓ Connexion réussie à la base de données</p>";
} catch (Exception $e) {
    echo "<p style='color:red;'>✗ Erreur de connexion: " . $e->getMessage() . "</p>";
    exit;
}

// TEST 2: Vérifier si la table soumissions existe
echo "<h3>✅ TEST 2: Vérification de la table 'soumissions'</h3>";
try {
    $table_check = $pdo->query("SHOW TABLES LIKE 'soumissions'");
    if ($table_check->rowCount() > 0) {
        echo "<p style='color:green;'>✓ La table 'soumissions' existe</p>";
    } else {
        echo "<p style='color:red;'>✗ La table 'soumissions' n'existe pas!</p>";
        exit;
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>✗ Erreur: " . $e->getMessage() . "</p>";
    exit;
}

// TEST 3: Vérifier toutes les colonnes nécessaires
echo "<h3>✅ TEST 3: Vérification des colonnes</h3>";
$required_columns = [
    'nom_complet', 'telephone', 'email', 'adresse_projet', 
    'source_connaissance', 'soumission_existante', 'type_batiment', 'installation_par',
    'modele', 'autre_modele', 'dimensions', 'hauteur_mur', 'pente_toit', 'type_fermes', 'plancher_rangement',
    'dalle_beton', 'isolation_dalle', 'isolation_dalle_autre',
    'isolation_batiment', 'finition_interieure',
    'revetement_mur', 'revetement_mur_autre', 'vinyle_couleur',
    'revetement_toit', 'revetement_toit_autre', 'bardeau_couleur',
    'membrane_toit', 'ventilateur_maximum', 'gouttiere', 'gouttiere_detail',
    'fenetres_qte', 'fenetres_type', 'fenetres_couleur', 'fenetres_couleur_autre', 'fenetres_details',
    'portes_pieton_qte', 'portes_pieton_modele', 'portes_pieton_type',
    'portes_garage_qte_dim', 'portes_garage_couleur', 'portes_garage_couleur_autre',
    'commentaires', 'fichiers_joints', 'statut_admin', 'date_soumission'
];

$existing_columns = $pdo->query("SHOW COLUMNS FROM soumissions")->fetchAll(PDO::FETCH_COLUMN);
$missing_columns = array_diff($required_columns, $existing_columns);

if (empty($missing_columns)) {
    echo "<p style='color:green;'>✓ Toutes les colonnes nécessaires sont présentes (" . count($required_columns) . " colonnes)</p>";
} else {
    echo "<p style='color:red;'>✗ Colonnes manquantes: " . implode(', ', $missing_columns) . "</p>";
    echo "<p><strong>Action requise:</strong> Exécutez à nouveau le script SQL de correction</p>";
}

// TEST 4: Compter les soumissions existantes
echo "<h3>✅ TEST 4: Nombre de soumissions dans la base</h3>";
try {
    $count = $pdo->query("SELECT COUNT(*) FROM soumissions")->fetchColumn();
    echo "<p style='color:green;'>✓ Nombre de soumissions actuelles: <strong>$count</strong></p>";
    
    // Afficher les dernières soumissions
    if ($count > 0) {
        echo "<h4>Dernières soumissions:</h4>";
        $last_submissions = $pdo->query("SELECT id, nom_complet, email, date_soumission FROM soumissions ORDER BY id DESC LIMIT 5")->fetchAll();
        echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Email</th><th>Date</th></tr>";
        foreach ($last_submissions as $sub) {
            echo "<tr>";
            echo "<td>" . $sub['id'] . "</td>";
            echo "<td>" . $sub['nom_complet'] . "</td>";
            echo "<td>" . $sub['email'] . "</td>";
            echo "<td>" . $sub['date_soumission'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>✗ Erreur: " . $e->getMessage() . "</p>";
}

// TEST 5: Insérer une soumission de test
echo "<h3>✅ TEST 5: Insertion d'une soumission de test</h3>";
try {
    $test_data = [
        'nom_complet' => 'Test Diagnostic',
        'telephone' => '514-555-0000',
        'email' => 'test@diagnostic.com',
        'adresse_projet' => 'Montréal, QC',
        'source_connaissance' => 'Test',
        'soumission_existante' => 'Non',
        'type_batiment' => 'Garage',
        'installation_par' => 'Expert',
        'modele' => 'Standard',
        'autre_modele' => '',
        'dimensions' => '24x24',
        'hauteur_mur' => '8 pieds',
        'pente_toit' => '4/12',
        'type_fermes' => 'Standard',
        'plancher_rangement' => 'Sans',
        'dalle_beton' => 'Non',
        'isolation_dalle' => 'Non',
        'isolation_dalle_autre' => '',
        'isolation_batiment' => 'Non',
        'finition_interieure' => 'Sans',
        'revetement_mur' => 'Vinyle',
        'revetement_mur_autre' => '',
        'vinyle_couleur' => 'Blanc',
        'revetement_toit' => 'Bardeaux',
        'revetement_toit_autre' => '',
        'bardeau_couleur' => 'Noir',
        'membrane_toit' => 'Non',
        'ventilateur_maximum' => 'Non',
        'gouttiere' => 'Non',
        'gouttiere_detail' => '',
        'fenetres_qte' => 0,
        'fenetres_type' => '',
        'fenetres_couleur' => '',
        'fenetres_couleur_autre' => '',
        'fenetres_details' => '',
        'portes_pieton_qte' => 0,
        'portes_pieton_modele' => '',
        'portes_pieton_type' => '',
        'portes_garage_qte_dim' => '',
        'portes_garage_couleur' => '',
        'portes_garage_couleur_autre' => '',
        'commentaires' => 'Test automatique de diagnostic',
        'fichiers_joints' => ''
    ];
    
    $stmt = $pdo->prepare("
        INSERT INTO soumissions (
            nom_complet, telephone, email, adresse_projet, 
            source_connaissance, soumission_existante, type_batiment, installation_par,
            modele, autre_modele, dimensions, hauteur_mur, pente_toit, type_fermes, plancher_rangement,
            dalle_beton, isolation_dalle, isolation_dalle_autre,
            isolation_batiment, finition_interieure,
            revetement_mur, revetement_mur_autre, vinyle_couleur,
            revetement_toit, revetement_toit_autre, bardeau_couleur,
            membrane_toit, ventilateur_maximum, gouttiere, gouttiere_detail,
            fenetres_qte, fenetres_type, fenetres_couleur, fenetres_couleur_autre, fenetres_details,
            portes_pieton_qte, portes_pieton_modele, portes_pieton_type,
            portes_garage_qte_dim, portes_garage_couleur, portes_garage_couleur_autre,
            commentaires, fichiers_joints, statut_admin, date_soumission
        ) VALUES (
            ?, ?, ?, ?, 
            ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?,
            ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, 'Nouveau', NOW()
        )
    ");
    
    $result = $stmt->execute(array_values($test_data));
    
    if ($result) {
        $test_id = $pdo->lastInsertId();
        echo "<p style='color:green;'>✓ Insertion réussie! ID de la soumission test: <strong>$test_id</strong></p>";
        
        // Vérifier que les données ont bien été enregistrées
        $verify = $pdo->query("SELECT * FROM soumissions WHERE id = $test_id")->fetch();
        echo "<h4>Données enregistrées:</h4>";
        echo "<ul>";
        echo "<li><strong>Nom:</strong> " . $verify['nom_complet'] . "</li>";
        echo "<li><strong>Email:</strong> " . $verify['email'] . "</li>";
        echo "<li><strong>Téléphone:</strong> " . $verify['telephone'] . "</li>";
        echo "<li><strong>Modèle:</strong> " . $verify['modele'] . "</li>";
        echo "<li><strong>Dimensions:</strong> " . $verify['dimensions'] . "</li>";
        echo "</ul>";
        
        echo "<p><strong>Voulez-vous supprimer cette entrée de test?</strong></p>";
        echo "<form method='POST' action='test_diagnostic.php'>";
        echo "<input type='hidden' name='delete_test' value='$test_id'>";
        echo "<button type='submit' style='background:#d32f2f;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;'>Supprimer l'entrée de test</button>";
        echo "</form>";
        
    } else {
        echo "<p style='color:red;'>✗ Échec de l'insertion</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red;'>✗ Erreur lors de l'insertion: " . $e->getMessage() . "</p>";
    echo "<p><strong>Détails:</strong></p>";
    echo "<pre>" . print_r($e, true) . "</pre>";
}

// Gérer la suppression de l'entrée de test
if (isset($_POST['delete_test'])) {
    $test_id = intval($_POST['delete_test']);
    $pdo->query("DELETE FROM soumissions WHERE id = $test_id");
    echo "<p style='color:green;'>✓ Entrée de test supprimée! <a href='test_diagnostic.php'>Recharger la page</a></p>";
}

echo "<hr>";
echo "<h3>📊 RÉSUMÉ</h3>";
echo "<p>Si tous les tests sont verts (✓), alors le système fonctionne correctement.</p>";
echo "<p>Si vous voyez toujours un problème d'enregistrement après une vraie soumission:</p>";
echo "<ol>";
echo "<li>Vérifiez que le formulaire pointe vers <code>traitement_soumission.php</code></li>";
echo "<li>Vérifiez que la méthode du formulaire est <code>method='POST'</code></li>";
echo "<li>Vérifiez qu'il n'y a pas de redirection qui empêche l'enregistrement</li>";
echo "</ol>";

echo "<br><a href='soumission.php' style='background:#1976d2;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Retour au formulaire</a>";
echo " <a href='dashboard.php' style='background:#388e3c;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;margin-left:10px;'>Voir le dashboard</a>";
?>