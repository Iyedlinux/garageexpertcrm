<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Vérifier la session
if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Session expirée']);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    // Récupérer les données
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $categorie = $_POST['categorie'] ?? '';
    $sujet = trim($_POST['sujet'] ?? '');
    $corps = $_POST['corps'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $actif = isset($_POST['actif']) && $_POST['actif'] == '1' ? 1 : 0;

    // Validation
    if (empty($code)) {
        throw new Exception('Le code du template est obligatoire');
    }

    // Valider le format du code (seulement minuscules, chiffres et underscore)
    if (!preg_match('/^[a-z0-9_]+$/', $code)) {
        throw new Exception('Le code doit contenir uniquement des lettres minuscules, chiffres et underscores');
    }

    if (empty($nom)) {
        throw new Exception('Le nom du template est obligatoire');
    }

    if (empty($categorie) || !in_array($categorie, ['vente', 'chantier', 'notification', 'autre'])) {
        throw new Exception('Catégorie invalide');
    }

    if (empty($sujet)) {
        throw new Exception('Le sujet est obligatoire');
    }

    if (empty($corps)) {
        throw new Exception('Le corps de l\'email est obligatoire');
    }

    // Vérifier que le code n'existe pas déjà
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM email_templates WHERE code = ?");
    $stmt->execute([$code]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Un template avec ce code existe déjà. Veuillez choisir un autre code.');
    }

    // Extraire les variables utilisées dans le sujet et le corps
    $variables_detectees = [];
    preg_match_all('/\{\{(\w+)\}\}/', $sujet . ' ' . $corps, $matches);
    if (!empty($matches[1])) {
        $variables_uniques = array_unique($matches[1]);
        foreach ($variables_uniques as $var) {
            // Descriptions par défaut pour les variables communes
            $descriptions = [
                'nom' => 'Nom du client',
                'email' => 'Email du client',
                'telephone' => 'Téléphone du client',
                'link' => 'Lien vers un document',
                'date' => 'Date',
                'modele' => 'Modèle de garage',
                'dimensions' => 'Dimensions',
                'adresse_projet' => 'Adresse du projet'
            ];
            
            $variables_detectees[$var] = $descriptions[$var] ?? 'Variable personnalisée';
        }
    }
    
    $variables_json = json_encode($variables_detectees, JSON_UNESCAPED_UNICODE);

    // Insérer le nouveau template
    $stmt = $pdo->prepare("
        INSERT INTO email_templates 
        (code, nom, categorie, sujet, corps, description, variables_disponibles, actif, date_creation, date_modification)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");

    $result = $stmt->execute([
        $code,
        $nom,
        $categorie,
        $sujet,
        $corps,
        $description,
        $variables_json,
        $actif
    ]);

    if (!$result) {
        throw new Exception('Erreur lors de la création du template');
    }

    $template_id = $pdo->lastInsertId();

    // Log de l'action (optionnel)
    try {
        $log_stmt = $pdo->prepare("
            INSERT INTO logs_actions (user_email, action, details, date_action)
            VALUES (?, 'creation_template', ?, NOW())
        ");
        $log_stmt->execute([
            $_SESSION['user_email'],
            "Nouveau template créé: '$nom' (Code: $code, ID: $template_id)"
        ]);
    } catch (Exception $e) {
        // Si la table logs n'existe pas, on ignore l'erreur
        error_log("Erreur log: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Template créé avec succès',
        'template_id' => $template_id,
        'template_code' => $code
    ]);

} catch (PDOException $e) {
    error_log("Erreur SQL: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
