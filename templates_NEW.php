<?php
// templates.php - CENTRALISATION DES COURRIELS (VERSION BASE DE DONNÉES)
require_once 'db.php';

/**
 * Récupère un template email depuis la base de données
 * @param string $code Code unique du template (ex: 'envoye', 'rappel', etc.)
 * @param array $data Données à remplacer dans le template
 * @return array ['subject' => ..., 'message' => ...] ou array vide si erreur
 */
function getEmailTemplate($code, $data) {
    global $pdo;
    
    try {
        // Récupérer le template depuis la base de données
        $stmt = $pdo->prepare("
            SELECT sujet, corps 
            FROM email_templates 
            WHERE code = ? AND actif = 1
        ");
        $stmt->execute([$code]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            error_log("Template '$code' non trouvé ou inactif");
            return ['subject' => '', 'message' => ''];
        }
        
        $sujet = $template['sujet'];
        $corps = $template['corps'];
        
        // Remplacer les variables dans le sujet et le corps
        // Format: {{variable}}
        foreach ($data as $key => $value) {
            $sujet = str_replace('{{' . $key . '}}', $value, $sujet);
            $corps = str_replace('{{' . $key . '}}', $value, $corps);
        }
        
        // Ajouter le header et footer Garage Expert
        $header = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #eee; border-radius: 8px; overflow: hidden;'>
            <div style='background-color: #D32F2F; padding: 20px; text-align: center;'>
                <h1 style='color: white; margin: 0;'>Garage Expert</h1>
            </div>
            <div style='padding: 20px; color: #333;'>";
        
        $footer = "
            <br><p>Cordialement,<br><strong>L'équipe Garage Expert</strong></p>
            </div>
            <div style='background-color: #f9f9f9; padding: 10px; text-align: center; font-size: 12px; color: #888;'>
                &copy; " . date('Y') . " Garage Expert. Tous droits réservés.
            </div>
        </div>";
        
        return [
            'subject' => $sujet,
            'message' => $header . $corps . $footer
        ];
        
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération du template '$code': " . $e->getMessage());
        return ['subject' => '', 'message' => ''];
    }
}

/**
 * RÉTROCOMPATIBILITÉ - Ancienne fonction avec switch
 * Redirige vers la nouvelle fonction basée sur la base de données
 * Cette fonction est conservée pour ne pas casser le code existant
 */
function getEmailTemplate_OLD($type, $data) {
    // Mapping des anciens types vers les nouveaux codes
    $code_mapping = [
        'envoye' => 'envoye',
        'rappel' => 'rappel',
        'manque_info' => 'manque_info',
        'date_dalle' => 'date_dalle',
        'debut_travaux' => 'debut_travaux',
        'pg_alain' => 'pg_alain',
        'plans_approuves' => 'plans_approuves'
    ];
    
    $code = $code_mapping[$type] ?? $type;
    return getEmailTemplate($code, $data);
}

/**
 * Récupère tous les templates actifs d'une catégorie
 * @param string $categorie vente|chantier|notification|autre
 * @return array Liste des templates
 */
function getTemplatesByCategorie($categorie = null) {
    global $pdo;
    
    try {
        if ($categorie) {
            $stmt = $pdo->prepare("
                SELECT * FROM email_templates 
                WHERE categorie = ? AND actif = 1
                ORDER BY nom
            ");
            $stmt->execute([$categorie]);
        } else {
            $stmt = $pdo->query("
                SELECT * FROM email_templates 
                WHERE actif = 1
                ORDER BY categorie, nom
            ");
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des templates: " . $e->getMessage());
        return [];
    }
}

/**
 * Vérifie si un template existe et est actif
 * @param string $code Code du template
 * @return bool
 */
function templateExists($code) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM email_templates 
            WHERE code = ? AND actif = 1
        ");
        $stmt->execute([$code]);
        return $stmt->fetchColumn() > 0;
        
    } catch (PDOException $e) {
        error_log("Erreur lors de la vérification du template: " . $e->getMessage());
        return false;
    }
}

/**
 * Récupère la liste des variables disponibles pour un template
 * @param string $code Code du template
 * @return array Variables disponibles
 */
function getTemplateVariables($code) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT variables_disponibles 
            FROM email_templates 
            WHERE code = ?
        ");
        $stmt->execute([$code]);
        $result = $stmt->fetchColumn();
        
        return json_decode($result, true) ?? [];
        
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des variables: " . $e->getMessage());
        return [];
    }
}
?>
