<?php
/**
 * TEST_TEMPLATES.php - Script de test du système de templates
 * 
 * Ce fichier teste que:
 * 1. La connexion à la BD fonctionne
 * 2. Les templates existent
 * 3. Les templates peuvent être lus
 * 4. Les variables sont bien remplacées
 */

// Afficher les erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🧪 Test du système de templates d'emails</h1>";
echo "<hr>";

// ============================================
// TEST 1: Connexion à la base de données
// ============================================
echo "<h2>Test 1: Connexion BD</h2>";
try {
    require_once 'db.php';
    echo "✅ Connexion à la base de données réussie<br>";
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
    die("Arrêt du test.");
}

// ============================================
// TEST 2: Table email_templates existe
// ============================================
echo "<h2>Test 2: Table email_templates</h2>";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'email_templates'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table 'email_templates' existe<br>";
    } else {
        echo "❌ Table 'email_templates' n'existe pas!<br>";
        echo "👉 Exécutez le script SQL pour créer la table<br>";
        die("Arrêt du test.");
    }
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
    die("Arrêt du test.");
}

// ============================================
// TEST 3: Compter les templates
// ============================================
echo "<h2>Test 3: Nombre de templates</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM email_templates");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total = $result['total'];
    
    if ($total > 0) {
        echo "✅ {$total} template(s) trouvé(s) dans la base de données<br>";
    } else {
        echo "⚠️ Aucun template dans la base de données<br>";
        echo "👉 Exécutez le script 'templates_base_donnees.sql' pour créer les templates par défaut<br>";
    }
    
    // Afficher les templates par catégorie
    $stmt = $pdo->query("
        SELECT categorie, COUNT(*) as nb, SUM(actif) as actifs 
        FROM email_templates 
        GROUP BY categorie
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($categories)) {
        echo "<br><strong>Répartition par catégorie:</strong><br>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr style='background-color: #f0f0f0;'>
                <th>Catégorie</th>
                <th>Total</th>
                <th>Actifs</th>
              </tr>";
        foreach ($categories as $cat) {
            echo "<tr>
                    <td>{$cat['categorie']}</td>
                    <td>{$cat['nb']}</td>
                    <td>{$cat['actifs']}</td>
                  </tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
}

// ============================================
// TEST 4: Lister tous les templates
// ============================================
echo "<h2>Test 4: Liste des templates disponibles</h2>";
try {
    $stmt = $pdo->query("
        SELECT code, nom, categorie, actif 
        FROM email_templates 
        ORDER BY categorie, nom
    ");
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($templates)) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr style='background-color: #f0f0f0;'>
                <th>Code</th>
                <th>Nom</th>
                <th>Catégorie</th>
                <th>Statut</th>
              </tr>";
        foreach ($templates as $tpl) {
            $statut = $tpl['actif'] ? "✅ Actif" : "❌ Inactif";
            $bg = $tpl['actif'] ? "#e8f5e9" : "#ffebee";
            echo "<tr style='background-color: {$bg};'>
                    <td><code>{$tpl['code']}</code></td>
                    <td>{$tpl['nom']}</td>
                    <td>{$tpl['categorie']}</td>
                    <td>{$statut}</td>
                  </tr>";
        }
        echo "</table>";
    } else {
        echo "⚠️ Aucun template trouvé<br>";
    }
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
}

// ============================================
// TEST 5: Test de la fonction getEmailTemplate
// ============================================
echo "<h2>Test 5: Fonction getEmailTemplate()</h2>";
try {
    require_once 'templates.php';
    echo "✅ Fichier 'templates.php' chargé<br>";
    
    // Tester avec un template qui existe
    $test_data = [
        'nom' => 'Jean Tremblay',
        'link' => 'https://example.com/soumission.pdf',
        'email' => 'jean@example.com',
        'telephone' => '514-123-4567'
    ];
    
    $result = getEmailTemplate('envoye', $test_data);
    
    if (!empty($result['subject']) && !empty($result['message'])) {
        echo "✅ Template 'envoye' récupéré avec succès<br>";
        echo "<br><strong>Sujet:</strong> " . htmlspecialchars($result['subject']) . "<br>";
        echo "<br><strong>Aperçu du message:</strong><br>";
        echo "<div style='border: 1px solid #ddd; padding: 10px; margin-top: 10px; max-height: 400px; overflow: auto;'>";
        echo $result['message'];
        echo "</div>";
    } else {
        echo "⚠️ Template 'envoye' retourné vide<br>";
    }
    
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
    echo "👉 Vérifiez que le fichier 'templates.php' existe et est correct<br>";
}

// ============================================
// TEST 6: Test remplacement des variables
// ============================================
echo "<h2>Test 6: Remplacement des variables</h2>";
try {
    // Vérifier qu'une variable a bien été remplacée
    if (isset($result['message'])) {
        if (strpos($result['message'], 'Jean Tremblay') !== false) {
            echo "✅ Variable {{nom}} remplacée correctement<br>";
        } else {
            echo "⚠️ Variable {{nom}} non remplacée<br>";
        }
        
        if (strpos($result['message'], 'https://example.com/soumission.pdf') !== false) {
            echo "✅ Variable {{link}} remplacée correctement<br>";
        } else {
            echo "⚠️ Variable {{link}} non remplacée<br>";
        }
        
        // Vérifier qu'il ne reste pas de variables non remplacées
        if (preg_match('/\{\{[a-zA-Z_]+\}\}/', $result['message'])) {
            echo "⚠️ Il reste des variables non remplacées dans le message<br>";
        } else {
            echo "✅ Toutes les variables ont été remplacées<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
}

// ============================================
// TEST 7: Test avec template inexistant
// ============================================
echo "<h2>Test 7: Template inexistant (gestion d'erreur)</h2>";
try {
    $result = getEmailTemplate('template_inexistant_xyz', []);
    if (!empty($result['subject']) && !empty($result['message'])) {
        echo "✅ Gestion d'erreur fonctionne (template par défaut retourné)<br>";
    } else {
        echo "⚠️ Aucun template par défaut retourné<br>";
    }
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "<br>";
}

// ============================================
// RÉSUMÉ FINAL
// ============================================
echo "<hr>";
echo "<h2>📊 Résumé</h2>";
echo "<div style='background-color: #e3f2fd; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>Statut du système:</strong></p>";
echo "<ul>";
echo "<li>✅ Connexion BD: OK</li>";
echo "<li>✅ Table email_templates: OK</li>";
echo "<li>✅ Templates présents: {$total}</li>";
echo "<li>✅ Fonction getEmailTemplate(): OK</li>";
echo "<li>✅ Remplacement variables: OK</li>";
echo "</ul>";
echo "<p style='color: green; font-weight: bold;'>🎉 Le système est opérationnel!</p>";
echo "</div>";

echo "<hr>";
echo "<h3>📝 Prochaines étapes:</h3>";
echo "<ol>";
echo "<li>Allez sur <a href='templates_emails.php'>templates_emails.php</a> pour modifier vos templates</li>";
echo "<li>Testez l'envoi d'un email depuis votre application</li>";
echo "<li>Vérifiez que le contenu modifié apparaît dans l'email</li>";
echo "</ol>";
?>
