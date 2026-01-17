<?php
/**
 * action_chantier.php - GESTION DES CHANTIERS
 * VERSION 3.0 - Avec les 8 modifications du document
 * 
 * MODIFICATIONS IMPLEMENTÉES:
 * 1. Fonctionnement des statuts et tableaux
 * 2. Cédulation et confirmation des projets  
 * 3. Notification 4 jours avant + demande 2e paiement
 * 4. Modification de date avec email
 * 5. Statuts d'exécution (En cours, Terminé pas payé, Terminé complètement)
 * 6. Travaux confirmés (travaux restants / appels de service)
 * 7. Projets 2027
 * 8. Dalles de béton (céduler + confirmer)
 * 9. Gestion des plans avec tous les statuts
 * 10. Notifications internes à chaque étape
 */

// Mode DEBUG
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';
require 'mailer_engine.php';

if (!isset($_SESSION['user_email'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

// ============================================================================
// FONCTION "PONT" : UTILISE LES TEMPLATES HARDCODÉS
// ============================================================================
function envoyerEmail($destinataire, $code_template, $variables, $pdo) {
    if (empty($destinataire)) {
        throw new Exception("L'adresse email du destinataire est vide.");
    }

    // Utilise getEmailTemplate qui lit maintenant les templates hardcodés
    $template = getEmailTemplate($code_template, $variables);
    
    if (empty($template['subject'])) {
        throw new Exception("Le template '$code_template' est introuvable.");
    }

    $resultat = sendMailSMTP($destinataire, $template['subject'], $template['message']);

    if (!$resultat) {
        throw new Exception("Erreur lors de l'envoi SMTP.");
    }

    return true;
}

// ============================================================================
// FONCTION HELPER (Vérifie les préférences)
// ============================================================================
function envoyerEmailSiAutorise($email_client, $preference, $template_nom, $variables, $pdo) {
    if ($preference !== 'courriel') {
        return true; 
    }
    
    if (empty($email_client)) {
        return false;
    }

    return envoyerEmail($email_client, $template_nom, $variables, $pdo);
}

// ============================================================================
// FONCTION NOTIFICATION INTERNE (pour moi/admin)
// ============================================================================
function envoyerNotificationInterne($sujet, $message, $pdo) {
    $admin_email = 'info@garageexpert.ca'; // Email admin pour notifications
    try {
        sendMailSMTP($admin_email, $sujet, getEmailWrapper($message));
        return true;
    } catch (Exception $e) {
        error_log("Erreur notification interne: " . $e->getMessage());
        return false;
    }
}

// ============================================================================
// FONCTION LOG NOTIFICATION (enregistre en base)
// ============================================================================
function logNotification($chantier_id, $type, $message, $pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications_log (chantier_id, type_notification, message, date_creation, lu) 
            VALUES (?, ?, ?, NOW(), 0)
        ");
        $stmt->execute([$chantier_id, $type, $message]);
    } catch (PDOException $e) {
        error_log("Erreur log notification: " . $e->getMessage());
    }
}

// ============================================================================
// DÉBUT DU TRAITEMENT PRINCIPAL
// ============================================================================
try {
    $chantier_id = $_POST['chantier_id'] ?? null;

    if (!$chantier_id) {
        throw new Exception("ID chantier manquant");
    }

    // ========================================================================
    // RÉCUPÉRER LES ANCIENNES DONNÉES
    // ========================================================================
    $stmt_old = $pdo->prepare("SELECT * FROM chantiers WHERE id = ?");
    $stmt_old->execute([$chantier_id]);
    $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);

    if (!$old_data) {
        throw new Exception("Chantier introuvable");
    }

    // ========================================================================
    // RÉCUPÉRER TOUTES LES NOUVELLES DONNÉES
    // ========================================================================
    $nom_client = $_POST['nom_client'] ?? '';
    $num_contrat = $_POST['num_contrat'] ?? '';
    $email_client = $_POST['email_client'] ?? '';
    $telephone_client = $_POST['telephone_client'] ?? '';
    $date_signature_contrat = $_POST['date_signature_contrat'] ?: null;
    $adresse = $_POST['adresse'] ?? '';

    $chef_equipe = $_POST['chef_equipe'] ?? '';
    $statut_global = $_POST['statut_global'] ?? 'En cours';
    $statut_suivi = $_POST['statut_suivi'] ?? 'Dépôt non reçu';
    $note_admin = $_POST['note_admin'] ?? '';
    $note_pour_installateur = $_POST['note_pour_installateur'] ?? '';

    $type_projet = $_POST['type_projet'] ?? '';
    $periode_debut = $_POST['periode_debut'] ?: null;
    $periode_fin = $_POST['periode_fin'] ?: null;
    $duree_projet = $_POST['duree_projet'] ?: null;

    $dalle_type = $_POST['dalle_type'] ?? 'N/A';
    $statut_dalle = $_POST['statut_dalle'] ?? 'N/A';
    $date_dalle = $_POST['date_dalle'] ?: null;
    $documents_dalle = $_POST['documents_dalle'] ?? '';
    $message_giaume = $_POST['message_giaume'] ?? '';

    $statut_plan = $_POST['statut_plan'] ?? 'N/A';
    $plans_fait_par = $_POST['plans_fait_par'] ?? '';
    $plans_fichier = $_POST['plans_fichier'] ?? '';
    $a_rajouter_courriel_plans = $_POST['a_rajouter_courriel_plans'] ?? '';
    $documents_manquants_plans = $_POST['documents_manquants_plans'] ?? '';

    $statut_permis = $_POST['statut_permis'] ?? 'N/A';

    $statut_truss = $_POST['statut_truss'] ?? 'N/A';
    $statut_murs = $_POST['statut_murs'] ?? 'N/A';

    $fenetres = $_POST['fenetres'] ?? 'N/A';
    $statut_fenetres = $_POST['statut_fenetres'] ?? 'N/A';
    $portes = $_POST['portes'] ?? 'N/A';
    $statut_portes = $_POST['statut_portes'] ?? 'N/A';

    $porte_garage = $_POST['porte_garage'] ?? 'N/A';
    $statut_pg = $_POST['statut_pg'] ?? 'N/A';
    $installation_pg_le = $_POST['installation_pg_le'] ?: null;
    $fichier_pg = $_POST['fichier_pg'] ?? '';

    $rev_ext = $_POST['rev_ext'] ?? 'N/A';
    $type_rev = $_POST['type_rev'] ?? 'N/A';
    $statut_rev = $_POST['statut_rev'] ?? 'N/A';
    $type_toit = $_POST['type_toit'] ?? 'N/A';
    $materiaux = $_POST['materiaux'] ?? 'N/A';

    $preference_notification = $_POST['preference_notification'] ?? 'courriel';
    $acompte_paye = isset($_POST['acompte_paye']) ? 1 : 0;
    $envoyer_bienvenue = isset($_POST['envoyer_bienvenue']) ? 1 : 0;
    $montant_acompte = $_POST['montant_acompte'] ?? '';
    
    // Nouveaux champs pour travaux restants
    $date_travaux_restants = $_POST['date_travaux_restants'] ?: null;

    // ========================================================================
    // MISE À JOUR EN BASE DE DONNÉES
    // ========================================================================
    $stmt = $pdo->prepare("
        UPDATE chantiers SET 
            nom_client = ?, num_contrat = ?, email_client = ?, telephone_client = ?, 
            date_signature_contrat = ?, adresse = ?,
            chef_equipe = ?, statut_global = ?, statut_suivi = ?, 
            note_admin = ?, note_pour_installateur = ?,
            type_projet = ?, periode_debut = ?, periode_fin = ?, duree_projet = ?,
            dalle_type = ?, statut_dalle = ?, date_dalle = ?, documents_dalle = ?, message_giaume = ?,
            statut_plan = ?, plans_fait_par = ?, plans_fichier = ?, 
            a_rajouter_courriel_plans = ?, documents_manquants_plans = ?,
            statut_permis = ?,
            statut_truss = ?, statut_murs = ?,
            fenetres = ?, statut_fenetres = ?, portes = ?, statut_portes = ?,
            porte_garage = ?, statut_pg = ?, installation_pg_le = ?, fichier_pg = ?,
            rev_ext = ?, type_rev = ?, statut_rev = ?, type_toit = ?, materiaux = ?,
            preference_notification = ?, acompte_paye = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $nom_client, $num_contrat, $email_client, $telephone_client, 
        $date_signature_contrat, $adresse,
        $chef_equipe, $statut_global, $statut_suivi,
        $note_admin, $note_pour_installateur,
        $type_projet, $periode_debut, $periode_fin, $duree_projet,
        $dalle_type, $statut_dalle, $date_dalle, $documents_dalle, $message_giaume,
        $statut_plan, $plans_fait_par, $plans_fichier,
        $a_rajouter_courriel_plans, $documents_manquants_plans,
        $statut_permis,
        $statut_truss, $statut_murs,
        $fenetres, $statut_fenetres, $portes, $statut_portes,
        $porte_garage, $statut_pg, $installation_pg_le, $fichier_pg,
        $rev_ext, $type_rev, $statut_rev, $type_toit, $materiaux,
        $preference_notification, $acompte_paye,
        $chantier_id
    ]);

    // Compteur d'emails envoyés
    $emails_envoyes = 0;
    $notifications_internes = 0;

    // Variables communes pour les emails
    $token = md5($chantier_id . $email_client . 'secret_key_garage_expert_2024');
    $lien_mon_garage = "https://mon.garages.expert/?token=$token";
    $lien_preference_courriel = "https://crm.garages.expert/action_preference_notif.php?token=$token&pref=courriel";
    $lien_preference_plateforme = "https://crm.garages.expert/action_preference_notif.php?token=$token&pref=plateforme";

    // ========================================================================
    // MODIFICATION 1: COURRIEL DE BIENVENUE MANUEL
    // ========================================================================
    if ($envoyer_bienvenue == 1 && ($old_data['courriel_bienvenue_envoye'] ?? 0) != 1) {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'type_projet' => $type_projet,
            'adresse' => $adresse,
            'montant_acompte' => number_format((float)$montant_acompte, 2, ',', ' ') . ' $',
            'lien_mon_garage' => $lien_mon_garage,
            'lien_preference_courriel' => $lien_preference_courriel,
            'lien_preference_plateforme' => $lien_preference_plateforme
        ];
        
        envoyerEmail($email_client, 'bienvenue_chantier', $vars, $pdo);
        $pdo->prepare("UPDATE chantiers SET courriel_bienvenue_envoye = 1 WHERE id = ?")->execute([$chantier_id]);
        $emails_envoyes++;
        
        // Notification interne
        logNotification($chantier_id, 'bienvenue', "Email de bienvenue envoyé à $nom_client", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 1: DÉPÔT NON REÇU → PAS TRAITÉ (Acompte payé)
    // Le client reçoit le courriel de bienvenue espace gestion
    // ========================================================================
    if ($old_data['statut_suivi'] === 'Dépôt non reçu' && $statut_suivi === 'Pas traité') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'type_projet' => $type_projet,
            'adresse' => $adresse,
            'lien_mon_garage' => $lien_mon_garage,
            'lien_preference_courriel' => $lien_preference_courriel,
            'lien_preference_plateforme' => $lien_preference_plateforme
        ];
        
        // Email 1: Bienvenue espace gestion
        envoyerEmail($email_client, 'bienvenue_espace', $vars, $pdo);
        $emails_envoyes++;
        
        // Créer entrée paiement
        try {
            $pdo->prepare("INSERT INTO paiements (chantier_id, num_contrat, nom_client, montant, statut_paiement, date_creation, note) VALUES (?, ?, ?, 0, 'En attente', NOW(), 'Acompte reçu')")->execute([$chantier_id, $num_contrat, $nom_client]);
        } catch (PDOException $e) {}
        
        // Notification interne
        logNotification($chantier_id, 'statut', "Projet passé à 'Pas traité' - Acompte reçu", $pdo);
        envoyerNotificationInterne(
            "Projet passé à 'Pas traité' - $num_contrat",
            "<p><strong>Client:</strong> $nom_client</p><p><strong>Contrat:</strong> $num_contrat</p><p>L'acompte a été reçu et le projet est maintenant en traitement.</p>",
            $pdo
        );
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 2: CÉDULATION (Céduler → Projets cédulés)
    // Email avec date début et date fin
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Cédulé' && $statut_suivi === 'Cédulé') {
        $date_debut_format = $periode_debut ? date('d/m/Y', strtotime($periode_debut)) : 'À déterminer';
        $date_fin_format = $periode_fin ? date('d/m/Y', strtotime($periode_fin)) : 'À déterminer';
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'type_projet' => $type_projet,
            'adresse' => $adresse,
            'date_debut' => $date_debut_format,
            'date_fin_estimee' => $date_fin_format
        ];
        
        // Email 5: Dates de construction prévues
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'date_construction', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'cedulation', "Projet cédulé du $date_debut_format au $date_fin_format", $pdo);
        envoyerNotificationInterne(
            "Projet cédulé - $num_contrat",
            "<p><strong>Client:</strong> $nom_client</p><p><strong>Dates:</strong> $date_debut_format au $date_fin_format</p>",
            $pdo
        );
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 3: CONFIRMATION (Confirmé → Projets confirmés)
    // + Notification Mathias pour 2e paiement
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Confirmé' && $statut_suivi === 'Confirmé') {
        $date_debut_format = $periode_debut ? date('d/m/Y', strtotime($periode_debut)) : 'À déterminer';
        $date_fin_format = $periode_fin ? date('d/m/Y', strtotime($periode_fin)) : 'À déterminer';
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'type_projet' => $type_projet,
            'adresse' => $adresse,
            'date_debut' => $date_debut_format,
            'date_fin_estimee' => $date_fin_format
        ];
        
        // Email 2: Confirmation travaux
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'confirmation_travaux', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Créer entrée pour 2e paiement
        try {
            $pdo->prepare("INSERT INTO paiements (chantier_id, num_contrat, nom_client, montant, statut_paiement, date_creation, note) VALUES (?, ?, ?, 0, 'En attente', NOW(), '2e paiement - À demander 4 jours avant travaux')")->execute([$chantier_id, $num_contrat, $nom_client]);
        } catch (PDOException $e) {}
        
        // Email 7: Notification Mathias pour 2e paiement
        $vars_mathias = [
            'num_contrat' => $num_contrat,
            'nom_client' => $nom_client,
            'date_debut' => $date_debut_format
        ];
        try {
            envoyerEmail('mathias@garageexpert.ca', 'notif_mathias', $vars_mathias, $pdo);
            $emails_envoyes++;
        } catch (Throwable $e) {
            error_log("Erreur envoi notif Mathias: " . $e->getMessage());
        }
        
        // Notification interne
        logNotification($chantier_id, 'confirmation', "Travaux confirmés - Demander 2e paiement", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 4: DATE MODIFIÉE
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Date modifié' && $statut_suivi === 'Date modifié') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'ancienne_date' => $old_data['periode_debut'] ? date('d/m/Y', strtotime($old_data['periode_debut'])) : 'N/A',
            'nouvelle_date' => $periode_debut ? date('d/m/Y', strtotime($periode_debut)) : 'À déterminer'
        ];
        
        // Email 6: Modification de date
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'date_modifiee', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'date_modifiee', "Date modifiée pour $nom_client", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 5: EN COURS
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'En cours' && $statut_suivi === 'En cours') {
        // Email 20: Début des travaux (optionnel)
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat
        ];
        
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'debut_travaux', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'en_cours', "Travaux démarrés pour $nom_client", $pdo);
        envoyerNotificationInterne(
            "Travaux démarrés - $num_contrat",
            "<p><strong>Client:</strong> $nom_client</p><p>Les travaux ont commencé.</p>",
            $pdo
        );
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 5: TERMINÉ PAS PAYÉ
    // + Notification Mathias
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Terminé pas payé' && $statut_suivi === 'Terminé pas payé') {
        // Créer entrée paiement final
        try {
            $pdo->prepare("INSERT INTO paiements (chantier_id, num_contrat, nom_client, montant, statut_paiement, date_creation, note) VALUES (?, ?, ?, 0, 'En attente', NOW(), 'Paiement final')")->execute([$chantier_id, $num_contrat, $nom_client]);
        } catch (PDOException $e) {}
        
        // Notification Mathias
        $vars_notif = [
            'num_contrat' => $num_contrat,
            'nom_client' => $nom_client
        ];
        try {
            envoyerEmail('mathias@garageexpert.ca', 'notif_termine_pas_paye', $vars_notif, $pdo);
            $emails_envoyes++;
        } catch (Throwable $e) {}
        
        // Notification interne
        logNotification($chantier_id, 'termine_pas_paye', "Projet terminé mais impayé - $nom_client", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 5: TERMINÉ COMPLÈTEMENT
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Terminé complètement' && $statut_suivi === 'Terminé complètement') {
        // Notification interne
        logNotification($chantier_id, 'termine', "Projet terminé et payé - $nom_client", $pdo);
        envoyerNotificationInterne(
            "Projet terminé - $num_contrat",
            "<p><strong>Client:</strong> $nom_client</p><p>Le projet est entièrement complété et payé.</p>",
            $pdo
        );
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 6: TRAVAUX CONFIRMÉS (travaux restants / appels de service)
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Travaux confirmés' && $statut_suivi === 'Travaux confirmés') {
        $date_travaux = $date_travaux_restants ? date('d/m/Y', strtotime($date_travaux_restants)) : ($periode_debut ? date('d/m/Y', strtotime($periode_debut)) : 'À déterminer');
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'date_travaux_restants' => $date_travaux
        ];
        
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'travaux_restants_confirmes', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'travaux_confirmes', "Travaux restants confirmés pour le $date_travaux", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 7: 2027
    // ========================================================================
    if ($old_data['statut_suivi'] !== '2027' && $statut_suivi === '2027') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat
        ];
        
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'projet_2027', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, '2027', "Projet reporté à 2027 - $nom_client", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 8: DALLE DE BÉTON - CÉDULÉ
    // ========================================================================
    if ($old_data['statut_dalle'] !== 'Cédulé' && $statut_dalle === 'Cédulé') {
        $date_dalle_format = $date_dalle ? date('d/m/Y', strtotime($date_dalle)) : 'À déterminer';
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'date_dalle' => $date_dalle_format,
            'adresse' => $adresse
        ];
        
        // Email 3: Dalle de béton cédulée
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'dalle_cedulee', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'dalle_cedulee', "Dalle cédulée pour le $date_dalle_format", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 8: DALLE DE BÉTON - CONFIRMÉ
    // ========================================================================
    if ($old_data['statut_dalle'] !== 'Confirmé' && $statut_dalle === 'Confirmé') {
        $date_dalle_format = $date_dalle ? date('d/m/Y', strtotime($date_dalle)) : 'À déterminer';
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'date_dalle' => $date_dalle_format
        ];
        
        // Email 22: Dalle confirmée
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'dalle_confirmee', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'dalle_confirmee', "Dalle confirmée pour le $date_dalle_format", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // MODIFICATION 8: DALLE DATE MODIFIÉE
    // ========================================================================
    if (!empty($old_data['date_dalle']) && !empty($date_dalle) && $old_data['date_dalle'] != $date_dalle) {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'ancienne_date' => date('d/m/Y', strtotime($old_data['date_dalle'])),
            'nouvelle_date' => date('d/m/Y', strtotime($date_dalle))
        ];
        
        // Email 4: Dalle date modifiée
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'dalle_date_modifiee', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne
        logNotification($chantier_id, 'dalle_modifiee', "Date dalle modifiée", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // GESTION DES PLANS - MODIFICATION 9
    // ========================================================================

    // PLANS - À COMMANDER / COMMANDÉ
    if ($old_data['statut_plan'] !== 'Commandé' && $statut_plan === 'Commandé') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'type_projet' => $type_projet,
            'dessinateur' => $plans_fait_par
        ];
        
        // Email 24: Plans commandés
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'plans_commandes', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'plans', "Plans commandés", $pdo);
        $notifications_internes++;
    }

    // PLANS - EN PRODUCTION
    if ($old_data['statut_plan'] !== 'En production' && $statut_plan === 'En production') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'plans_fait_par' => $plans_fait_par
        ];
        
        // Email 10: Plans en production
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'plans_production', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'plans', "Plans en production par $plans_fait_par", $pdo);
        $notifications_internes++;
    }

    // PLANS - PRÊT À VÉRIFIER (pas d'email au client)
    if ($old_data['statut_plan'] !== 'Prêt à vérifier' && $statut_plan === 'Prêt à vérifier') {
        // Pas d'email - notification interne seulement
        logNotification($chantier_id, 'plans', "Plans prêts à vérifier", $pdo);
        envoyerNotificationInterne(
            "Plans prêts à vérifier - $num_contrat",
            "<p><strong>Client:</strong> $nom_client</p><p>Les plans sont prêts pour vérification interne.</p>",
            $pdo
        );
        $notifications_internes++;
    }

    // PLANS - EN ATTENTE D'APPROBATION
    if ($old_data['statut_plan'] !== 'En attente d\'approbation' && $statut_plan === 'En attente d\'approbation') {
        $lien_approbation = "https://crm.garages.expert/approuver_plans.php?token=$token&chantier=$chantier_id";
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'lien_approbation' => $lien_approbation,
            'lien_plans' => $plans_fichier,
            'texte_additionnel' => $a_rajouter_courriel_plans
        ];
        
        // Email 25: Plans en attente d'approbation
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'plans_attente_approbation', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'plans', "Plans envoyés pour approbation client", $pdo);
        $notifications_internes++;
    }

    // PLANS - MODIFICATIONS DEMANDÉES / EN COURS DE MODIFICATION
    if ($old_data['statut_plan'] !== 'En cour de modification' && $statut_plan === 'En cour de modification') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'commentaires' => $documents_manquants_plans
        ];
        
        // Email 26: Plans en modification
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'plans_en_modification', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'plans', "Plans en cours de modification", $pdo);
        $notifications_internes++;
    }

    // PLANS - MODIFIÉS / ENVOYÉS
    if ($old_data['statut_plan'] !== 'Plans modifié envoyé' && $statut_plan === 'Plans modifié envoyé') {
        $lien_approbation = "https://crm.garages.expert/approuver_plans.php?token=$token&chantier=$chantier_id";
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'lien_approbation' => $lien_approbation,
            'lien_plans' => $plans_fichier
        ];
        
        // Email 27: Plans modifiés disponibles
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'plans_modifies_envoyes', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'plans', "Plans modifiés envoyés au client", $pdo);
        $notifications_internes++;
    }

    // PLANS - DOCUMENTS MANQUANTS
    if ($old_data['statut_plan'] !== 'Documents manquants' && $statut_plan === 'Documents manquants') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'documents_manquants' => $documents_manquants_plans
        ];
        
        // Email 21: Documents manquants
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'documents_manquants_plans', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'plans', "Documents manquants demandés", $pdo);
        $notifications_internes++;
    }

    // PLANS - APPROUVÉ
    if ($old_data['statut_plan'] !== 'Approuvé' && $statut_plan === 'Approuvé') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat
        ];
        
        // Email 23: Plans approuvés
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'plans_approuves', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        // Notification interne (Naj)
        try {
            envoyerEmail('naj@garageexpert.ca', 'notification_plans_approuves', $vars, $pdo);
        } catch (Throwable $e) {}
        
        logNotification($chantier_id, 'plans', "Plans approuvés par le client", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // PORTE DE GARAGE
    // ========================================================================

    // PG - Envoi à Alain
    if ($old_data['statut_pg'] !== 'Alain' && $statut_pg === 'Alain') {
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'telephone_client' => $telephone_client,
            'adresse' => $adresse,
            'date_installation' => $installation_pg_le ? date('d/m/Y', strtotime($installation_pg_le)) : 'À déterminer'
        ];
        
        // Email 8: Installation PG - Alain
        try {
            envoyerEmail('alain@garageexpert.ca', 'pg_alain_infos', $vars, $pdo);
            $emails_envoyes++;
        } catch (Throwable $e) {}
        
        logNotification($chantier_id, 'porte_garage', "Info PG envoyée à Alain", $pdo);
        $notifications_internes++;
    }

    // PG - Confirmé au client
    if ($old_data['statut_pg'] !== 'Confirmé' && $statut_pg === 'Confirmé') {
        $vars = [
            'nom_client' => $nom_client,
            'date_installation' => $installation_pg_le ? date('d/m/Y', strtotime($installation_pg_le)) : 'À déterminer'
        ];
        
        // Email 9: Installation porte confirmée
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'pg_confirmee', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'porte_garage', "Installation PG confirmée", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // CHEF D'ÉQUIPE
    // ========================================================================
    if ($old_data['statut_suivi'] !== 'Chef d\'équipe' && $statut_suivi === 'Chef d\'équipe') {
        // Récupérer info chef
        $stmt_chef = $pdo->prepare("SELECT nom, telephone FROM staff WHERE nom = ?");
        $stmt_chef->execute([$chef_equipe]);
        $chef_info = $stmt_chef->fetch(PDO::FETCH_ASSOC);
        
        $vars = [
            'nom_client' => $nom_client,
            'num_contrat' => $num_contrat,
            'chef_equipe' => $chef_equipe,
            'telephone_chef' => $chef_info['telephone'] ?? 'N/A',
            'date_debut' => $periode_debut ? date('d/m/Y', strtotime($periode_debut)) : 'À déterminer'
        ];
        
        // Email 11: Suivi contacts
        if (envoyerEmailSiAutorise($email_client, $preference_notification, 'suivi_contacts', $vars, $pdo)) {
            $emails_envoyes++;
        }
        
        logNotification($chantier_id, 'chef_equipe', "Chef d'équipe assigné: $chef_equipe", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // NOTE ADMIN
    // ========================================================================
    if ($old_data['note_admin'] !== $note_admin && !empty($note_admin)) {
        try {
            $pdo->prepare("INSERT INTO notes_log (chantier_id, type_note, contenu, date_creation, auteur) VALUES (?, 'admin', ?, NOW(), ?)")->execute([$chantier_id, $note_admin, $_SESSION['user_email']]);
        } catch (PDOException $e) {}
        
        logNotification($chantier_id, 'note', "Nouvelle note admin ajoutée", $pdo);
    }

    // ========================================================================
    // NOTIFICATIONS POUR AUTRES CHANGEMENTS (fenêtres, portes, permis, etc.)
    // ========================================================================
    
    // Fenêtres
    if ($old_data['statut_fenetres'] !== $statut_fenetres && $statut_fenetres !== 'N/A') {
        logNotification($chantier_id, 'fenetres', "Statut fenêtres: $statut_fenetres", $pdo);
        $notifications_internes++;
    }
    
    // Portes
    if ($old_data['statut_portes'] !== $statut_portes && $statut_portes !== 'N/A') {
        logNotification($chantier_id, 'portes', "Statut portes: $statut_portes", $pdo);
        $notifications_internes++;
    }
    
    // Permis
    if ($old_data['statut_permis'] !== $statut_permis && $statut_permis !== 'N/A') {
        logNotification($chantier_id, 'permis', "Statut permis: $statut_permis", $pdo);
        $notifications_internes++;
    }
    
    // Truss
    if ($old_data['statut_truss'] !== $statut_truss && $statut_truss !== 'N/A') {
        logNotification($chantier_id, 'truss', "Statut truss: $statut_truss", $pdo);
        $notifications_internes++;
    }
    
    // Murs
    if ($old_data['statut_murs'] !== $statut_murs && $statut_murs !== 'N/A') {
        logNotification($chantier_id, 'murs', "Statut murs: $statut_murs", $pdo);
        $notifications_internes++;
    }

    // ========================================================================
    // SUCCÈS - REDIRECTION AVEC MESSAGE
    // ========================================================================
    $message_succes = "✅ Chantier mis à jour avec succès!";
    if ($emails_envoyes > 0) {
        $message_succes .= " ($emails_envoyes email" . ($emails_envoyes > 1 ? 's' : '') . " envoyé" . ($emails_envoyes > 1 ? 's' : '') . ")";
    }
    if ($notifications_internes > 0) {
        $message_succes .= " - $notifications_internes notification" . ($notifications_internes > 1 ? 's' : '') . " interne" . ($notifications_internes > 1 ? 's' : '');
    }
    
    $_SESSION['success_message'] = $message_succes;
    header('Location: dashboard.php#chantiers');
    exit;

} catch (Throwable $e) {
    // ========================================================================
    // GESTION ERREURS FATALES
    // ========================================================================
    echo "<div style='background: #fee; border: 2px solid red; padding: 20px; font-family: sans-serif; margin: 20px;'>";
    echo "<h2 style='color: red; margin-top: 0;'>🛑 UNE ERREUR EST SURVENUE</h2>";
    echo "<p><strong>Message :</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<hr>";
    echo "<p><strong>Détails techniques :</strong></p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "<p><a href='dashboard.php' style='color: #D32F2F;'>← Retour au dashboard</a></p>";
    echo "</div>";
    die();
}
?>
