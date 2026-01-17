<?php
// test_installation.php - Script de vérification post-installation
// Exécuter ce script après l'installation pour vérifier que tout fonctionne

require 'db.php';

$errors = [];
$warnings = [];
$success = [];

echo "===========================================\n";
echo "   TEST D'INSTALLATION - GARAGE EXPERT CRM\n";
echo "===========================================\n\n";

// ============================================================================
// 1. VÉRIFICATION DE LA BASE DE DONNÉES
// ============================================================================
echo "1. Vérification de la structure de la base de données...\n";

// Colonnes essentielles à vérifier
$colonnes_requises = [
    'nom_client', 'num_contrat', 'adresse', 'email_client', 'telephone_client',
    'date_signature_contrat', 'statut_suivi', 'note_pour_installateur',
    'type_projet', 'periode_debut', 'periode_fin', 'duree_projet',
    'dalle_type', 'date_dalle', 'fenetres', 'statut_fenetres',
    'portes', 'statut_portes', 'porte_garage', 'installation_pg_le',
    'rev_ext', 'type_rev', 'statut_rev', 'type_toit', 'materiaux',
    'preference_notification', 'courriel_bienvenue_envoye', 'acompte_paye'
];

try {
    $stmt = $pdo->query("SHOW COLUMNS FROM chantiers");
    $colonnes_existantes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $manquantes = array_diff($colonnes_requises, $colonnes_existantes);
    
    if (empty($manquantes)) {
        $success[] = "✅ Toutes les colonnes de 'chantiers' sont présentes (" . count($colonnes_requises) . " colonnes vérifiées)";
    } else {
        $errors[] = "❌ Colonnes manquantes dans 'chantiers': " . implode(', ', $manquantes);
    }
} catch (Exception $e) {
    $errors[] = "❌ Erreur lors de la vérification de la table 'chantiers': " . $e->getMessage();
}

// Vérifier la table staff
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM staff");
    $count = $stmt->fetchColumn();
    if ($count >= 3) {
        $success[] = "✅ Table 'staff' créée avec $count entrées";
    } else {
        $warnings[] = "⚠️  Table 'staff' existe mais contient seulement $count entrées (attendu: 3+)";
    }
} catch (Exception $e) {
    $errors[] = "❌ Table 'staff' non trouvée: " . $e->getMessage();
}

// ============================================================================
// 2. VÉRIFICATION DES TEMPLATES D'EMAILS
// ============================================================================
echo "\n2. Vérification des templates d'emails...\n";

$templates_requis = [
    'bienvenue_chantier', 'confirmation_prise_en_charge',
    'plans_commandes', 'plans_attente_approbation', 'plans_en_modification',
    'plans_modifies_envoyes', 'documents_manquants_plans', 'plans_approuves',
    'permis_demande', 'permis_recu', 'permis_client_attente', 'permis_refuse',
    'dalle_cedulee', 'dalle_date_modifiee',
    'garage_date_confirmee', 'garage_date_modifiee',
    'confirmation_4_jours_avant', 'jour_des_travaux',
    'pg_alain_notif', 'rdv_modifie', 'confirmation_rdv'
];

try {
    $stmt = $pdo->query("SELECT code FROM email_templates");
    $templates_existants = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $manquants = array_diff($templates_requis, $templates_existants);
    
    if (empty($manquants)) {
        $success[] = "✅ Tous les templates d'emails sont présents (" . count($templates_requis) . " templates vérifiés)";
    } else {
        $errors[] = "❌ Templates manquants: " . implode(', ', $manquants);
    }
} catch (Exception $e) {
    $errors[] = "❌ Erreur lors de la vérification des templates: " . $e->getMessage();
}

// ============================================================================
// 3. VÉRIFICATION DES FICHIERS PHP
// ============================================================================
echo "\n3. Vérification des fichiers PHP...\n";

$fichiers_requis = [
    'action_chantier.php',
    'action_rdv.php',
    'mon_garage.php',
    'action_preference_notif.php',
    'approuver_plans.php',
    'confirmer_permis.php',
    'cron_4_jours_avant.php',
    'cron_jour_travaux.php'
];

foreach ($fichiers_requis as $fichier) {
    if (file_exists($fichier)) {
        $success[] = "✅ Fichier '$fichier' trouvé";
    } else {
        $errors[] = "❌ Fichier '$fichier' manquant";
    }
}

// ============================================================================
// 4. VÉRIFICATION DES PERMISSIONS
// ============================================================================
echo "\n4. Vérification des permissions...\n";

// Vérifier le dossier logs
if (!is_dir('logs')) {
    $warnings[] = "⚠️  Dossier 'logs/' n'existe pas. Créer avec: mkdir logs && chmod 777 logs";
} else {
    if (is_writable('logs')) {
        $success[] = "✅ Dossier 'logs/' est accessible en écriture";
    } else {
        $errors[] = "❌ Dossier 'logs/' n'est pas accessible en écriture. Exécuter: chmod 777 logs";
    }
}

// Vérifier le dossier uploads si nécessaire
if (is_dir('uploads')) {
    if (is_writable('uploads')) {
        $success[] = "✅ Dossier 'uploads/' est accessible en écriture";
    } else {
        $warnings[] = "⚠️  Dossier 'uploads/' n'est pas accessible en écriture";
    }
}

// ============================================================================
// 5. VÉRIFICATION DE LA CONFIGURATION
// ============================================================================
echo "\n5. Vérification de la configuration...\n";

// Vérifier que mailer_engine.php existe
if (file_exists('mailer_engine.php')) {
    $success[] = "✅ Fichier 'mailer_engine.php' trouvé";
} else {
    $errors[] = "❌ Fichier 'mailer_engine.php' manquant (requis pour les emails)";
}

// Vérifier la config SMTP
if (file_exists('config_smtp.php')) {
    $success[] = "✅ Configuration SMTP trouvée";
} else {
    $warnings[] = "⚠️  Fichier 'config_smtp.php' non trouvé (vérifier la config email)";
}

// ============================================================================
// 6. RÉSUMÉ
// ============================================================================
echo "\n===========================================\n";
echo "   RÉSUMÉ DES TESTS\n";
echo "===========================================\n\n";

echo "✅ SUCCÈS: " . count($success) . "\n";
foreach ($success as $msg) {
    echo "   $msg\n";
}

if (!empty($warnings)) {
    echo "\n⚠️  AVERTISSEMENTS: " . count($warnings) . "\n";
    foreach ($warnings as $msg) {
        echo "   $msg\n";
    }
}

if (!empty($errors)) {
    echo "\n❌ ERREURS: " . count($errors) . "\n";
    foreach ($errors as $msg) {
        echo "   $msg\n";
    }
    echo "\n⚠️  INSTALLATION INCOMPLÈTE - Corriger les erreurs ci-dessus\n";
} else {
    echo "\n🎉 INSTALLATION RÉUSSIE!\n";
    echo "   La plateforme est prête à être utilisée.\n";
}

echo "\n===========================================\n";

// Retourner un code d'erreur si des erreurs sont détectées
exit(empty($errors) ? 0 : 1);
?>
