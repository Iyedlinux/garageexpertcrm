<?php
/**
 * templates.php - SYSTÈME DE TEMPLATES D'EMAILS CENTRALISÉ
 * VERSION 3.0 - Emails intégrés directement (sans base de données)
 * 
 * Header: http://garages.expert/haut.jpg
 * Footer: http://garages.expert/BAS.jpg
 */

require_once __DIR__ . '/email_templates_hardcoded.php';
if (!$template) {
    error_log("❌ Template '$code' non trouvé");
    return [
        'subject' => "ERREUR : Template '$code' introuvable",
        'message' => getEmailWrapper("<p>Le système a tenté d'utiliser le code <strong>$code</strong> qui n'existe pas.</p>")
    ];
}
/**
 * Récupère un template email depuis les templates HARDCODÉS
 * Compatible avec l'ancien système (même signature de fonction)
 */
function getEmailTemplate($code, $data) {
    // Récupérer le template hardcodé
    $template = getEmailByCode($code);
    
    if (!$template) {
        error_log("❌ Template '$code' non trouvé dans les templates hardcodés");
        return [
            'subject' => 'Garage Expert',
            'message' => getEmailWrapper("<p>Notification Garage Expert</p>")
        ];
    }
    
    $sujet = $template['sujet'];
    $corps = $template['corps'];
    
    // Remplacer les variables {{nom}}, {nom}, etc.
    foreach ($data as $key => $value) {
        // Format {{variable}}
        $sujet = str_replace('{{' . $key . '}}', $value, $sujet);
        $corps = str_replace('{{' . $key . '}}', $value, $corps);
        // Format {variable}
        $sujet = str_replace('{' . $key . '}', $value, $sujet);
        $corps = str_replace('{' . $key . '}', $value, $corps);
    }
    
    // Ajouter le wrapper HTML (header + footer images)
    $message_complete = getEmailWrapper($corps);
    
    return [
        'subject' => $sujet,
        'message' => $message_complete
    ];
}

/**
 * Structure HTML complète avec images header/footer
 * NOUVELLE VERSION - Images fixes
 */
function getEmailStructure($contenu) {
    return getEmailWrapper($contenu);
}

/**
 * Design par défaut (fallback)
 */
function getDefaultEmailStructure($contenu) {
    return getEmailWrapper($contenu);
}

/**
 * FONCTIONS UTILITAIRES (compatibilité avec ancien système)
 */

// Récupère le design actif (retourne toujours les images fixes)
function getActiveEmailDesign() {
    return [
        'id' => 1,
        'header_html' => '<img src="http://garages.expert/haut.jpg" style="width:100%; max-width:600px;">',
        'footer_html' => '<img src="http://garages.expert/BAS.jpg" style="width:100%; max-width:600px;">',
        'couleur_primaire' => '#D32F2F',
        'actif' => 1
    ];
}

// Met à jour le design (désactivé - retourne toujours true pour compatibilité)
function updateEmailDesign($id, $header, $footer, $couleur = '#D32F2F') {
    // Fonction désactivée - design fixe avec images
    return true;
}

// Liste tous les templates d'une catégorie
function getTemplatesByCategorie($categorie = null) {
    $templates = getHardcodedEmailTemplates();
    $result = [];
    
    foreach ($templates as $code => $template) {
        if ($categorie === null || $template['categorie'] === $categorie) {
            $result[] = [
                'id' => $code,
                'code' => $code,
                'nom' => $template['nom'],
                'sujet' => $template['sujet'],
                'corps' => $template['corps'],
                'categorie' => $template['categorie'],
                'actif' => 1
            ];
        }
    }
    
    return $result;
}

// Vérifie si un template existe
function templateExists($code) {
    return getEmailByCode($code) !== null;
}

// Liste tous les templates disponibles
function getAllTemplates() {
    return getTemplatesByCategorie(null);
}

// Récupérer un template par code (alias)
function getTemplateByCode($code) {
    $template = getEmailByCode($code);
    if ($template) {
        return [
            'id' => $code,
            'code' => $code,
            'nom' => $template['nom'],
            'sujet' => $template['sujet'],
            'corps' => $template['corps'],
            'categorie' => $template['categorie'],
            'actif' => 1
        ];
    }
    return null;
}
?>
