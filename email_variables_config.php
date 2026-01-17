<?php
/**
 * email_variables_config.php - CORRIGÃ‰
 * Configuration complète de toutes les variables disponibles pour les emails
 * MAPPÃ‰ EXACTEMENT AUX COLONNES RÃ‰ELLES DE LA BASE DE DONNÃ‰ES
 */

// ============================================================================
// VARIABLES GLOBALES (disponibles dans tous les emails)
// ============================================================================
$variables_globales = [
    'date_aujourdhui' => [
        'description' => 'Date d\'aujourd\'hui',
        'exemple' => '15 janvier 2025',
        'type' => 'date',
        'source' => 'système'
    ],
    'annee' => [
        'description' => 'Année en cours',
        'exemple' => '2025',
        'type' => 'nombre',
        'source' => 'système'
    ]
];

// ============================================================================
// VARIABLES POUR SOUMISSIONS
// Colonnes réelles de la table `soumissions`
// ============================================================================
$variables_soumissions = [
    // --- SECTION IDENTIFICATION ---
    'nom_complet' => [
        'description' => 'Nom complet du client',
        'exemple' => 'Jean Tremblay',
        'type' => 'texte',
        'colonne' => 'nom_complet'
    ],
    'telephone' => [
        'description' => 'Numéro de téléphone',
        'exemple' => '514-123-4567',
        'type' => 'texte',
        'colonne' => 'telephone'
    ],
    'email' => [
        'description' => 'Adresse email du client',
        'exemple' => 'jean.tremblay@example.com',
        'type' => 'email',
        'colonne' => 'email'
    ],
    'adresse_projet' => [
        'description' => 'Adresse complète du projet',
        'exemple' => '123 Rue Principale, Montréal, QC H2X 1Y7',
        'type' => 'texte',
        'colonne' => 'adresse_projet'
    ],
    'source_connaissance' => [
        'description' => 'Comment le client a connu l\'entreprise',
        'exemple' => 'Référence d\'un ami',
        'type' => 'texte',
        'colonne' => 'source_connaissance'
    ],
    'soumission_existante' => [
        'description' => 'Si c\'est une soumission existante (Oui/Non)',
        'exemple' => 'Non',
        'type' => 'texte',
        'colonne' => 'soumission_existante'
    ],
    'numero_soumission_existante' => [
        'description' => 'Numéro de la soumission existante',
        'exemple' => 'SOUM-2024-123',
        'type' => 'texte',
        'colonne' => 'numero_soumission_existante'
    ],
    
    // --- SECTION TYPE DE PROJET ---
    'type_batiment' => [
        'description' => 'Type de bâtiment',
        'exemple' => 'Garage double',
        'type' => 'texte',
        'colonne' => 'type_batiment'
    ],
    'installation_par' => [
        'description' => 'Qui effectue l\'installation',
        'exemple' => 'Garage Expert',
        'type' => 'texte',
        'colonne' => 'installation_par'
    ],
    'modele' => [
        'description' => 'Modèle de garage',
        'exemple' => 'Garage sur dalle',
        'type' => 'texte',
        'colonne' => 'modele'
    ],
    'autre_modele' => [
        'description' => 'Autre modèle (si spécifié)',
        'exemple' => 'Modèle personnalisé',
        'type' => 'texte',
        'colonne' => 'autre_modele'
    ],
    'dimensions' => [
        'description' => 'Dimensions du garage',
        'exemple' => '24\' x 28\'',
        'type' => 'texte',
        'colonne' => 'dimensions'
    ],
    'hauteur_mur' => [
        'description' => 'Hauteur des murs',
        'exemple' => '8 pieds',
        'type' => 'texte',
        'colonne' => 'hauteur_mur'
    ],
    'hauteur_mur_autre' => [
        'description' => 'Autre hauteur de mur',
        'exemple' => '10 pieds',
        'type' => 'texte',
        'colonne' => 'hauteur_mur_autre'
    ],
    'pente_toit' => [
        'description' => 'Pente du toit',
        'exemple' => '4/12',
        'type' => 'texte',
        'colonne' => 'pente_toit'
    ],
    'pente_toit_autre' => [
        'description' => 'Autre pente de toit',
        'exemple' => '6/12',
        'type' => 'texte',
        'colonne' => 'pente_toit_autre'
    ],
    'type_fermes' => [
        'description' => 'Type de fermes de toit',
        'exemple' => 'Standard',
        'type' => 'texte',
        'colonne' => 'type_fermes'
    ],
    'plancher_rangement' => [
        'description' => 'Plancher de rangement',
        'exemple' => 'Avec plancher',
        'type' => 'texte',
        'colonne' => 'plancher_rangement'
    ],
    
    // --- SECTION FONDATION ---
    'dalle_beton' => [
        'description' => 'Dalle de béton (Oui/Non)',
        'exemple' => 'Oui',
        'type' => 'texte',
        'colonne' => 'dalle_beton'
    ],
    'isolation_dalle' => [
        'description' => 'Isolation de la dalle (Oui/Non)',
        'exemple' => 'Non',
        'type' => 'texte',
        'colonne' => 'isolation_dalle'
    ],
    
    // --- SECTION ISOLATION & FINITION ---
    'isolation_batiment' => [
        'description' => 'Isolation du bâtiment (Oui/Non)',
        'exemple' => 'Oui',
        'type' => 'texte',
        'colonne' => 'isolation_batiment'
    ],
    'finition_interieure' => [
        'description' => 'Finition intérieure',
        'exemple' => 'Gypse',
        'type' => 'texte',
        'colonne' => 'finition_interieure'
    ],
    'finition_autre' => [
        'description' => 'Autre finition',
        'exemple' => 'Lambris',
        'type' => 'texte',
        'colonne' => 'finition_autre'
    ],
    
    // --- SECTION EXTÃ‰RIEUR ---
    'revetement_mur' => [
        'description' => 'Revêtement de mur',
        'exemple' => 'Vinyle',
        'type' => 'texte',
        'colonne' => 'revetement_mur'
    ],
    'revetement_mur_autre' => [
        'description' => 'Autre revêtement de mur',
        'exemple' => 'Canexel',
        'type' => 'texte',
        'colonne' => 'revetement_mur_autre'
    ],
    'vinyle_couleur' => [
        'description' => 'Couleur du vinyle',
        'exemple' => 'Blanc',
        'type' => 'texte',
        'colonne' => 'vinyle_couleur'
    ],
    'revetement_toit' => [
        'description' => 'Revêtement de toit',
        'exemple' => 'Bardeaux',
        'type' => 'texte',
        'colonne' => 'revetement_toit'
    ],
    'revetement_toit_autre' => [
        'description' => 'Autre revêtement de toit',
        'exemple' => 'Tôle',
        'type' => 'texte',
        'colonne' => 'revetement_toit_autre'
    ],
    'bardeau_couleur' => [
        'description' => 'Couleur des bardeaux',
        'exemple' => 'Gris ardoise',
        'type' => 'texte',
        'colonne' => 'bardeau_couleur'
    ],
    'membrane_toit' => [
        'description' => 'Membrane de toit (Oui/Non)',
        'exemple' => 'Oui',
        'type' => 'texte',
        'colonne' => 'membrane_toit'
    ],
    'ventilateur_maximum' => [
        'description' => 'Ventilateur maximum (Oui/Non)',
        'exemple' => 'Non',
        'type' => 'texte',
        'colonne' => 'ventilateur_maximum'
    ],
    
    // --- SECTION PORTES & FENÃŠTRES ---
    'fenetres_qte' => [
        'description' => 'Quantité de fenêtres',
        'exemple' => '2',
        'type' => 'nombre',
        'colonne' => 'fenetres_qte'
    ],
    'fenetres_type' => [
        'description' => 'Type de fenêtres',
        'exemple' => 'Coulissantes',
        'type' => 'texte',
        'colonne' => 'fenetres_type'
    ],
    'fenetres_type_autre' => [
        'description' => 'Autre type de fenêtres',
        'exemple' => 'Fixes',
        'type' => 'texte',
        'colonne' => 'fenetres_type_autre'
    ],
    'fenetres_couleur' => [
        'description' => 'Couleur des fenêtres',
        'exemple' => 'Blanc',
        'type' => 'texte',
        'colonne' => 'fenetres_couleur'
    ],
    'fenetres_couleur_autre' => [
        'description' => 'Autre couleur de fenêtres',
        'exemple' => 'Noir',
        'type' => 'texte',
        'colonne' => 'fenetres_couleur_autre'
    ],
    'fenetres_details' => [
        'description' => 'Détails sur les fenêtres',
        'exemple' => 'Fenêtres 24" x 36"',
        'type' => 'texte',
        'colonne' => 'fenetres_details'
    ],
    'portes_pieton_qte' => [
        'description' => 'Quantité de portes piétonnes',
        'exemple' => '1',
        'type' => 'nombre',
        'colonne' => 'portes_pieton_qte'
    ],
    'portes_pieton_modele' => [
        'description' => 'Modèle de porte piétonne',
        'exemple' => 'Standard',
        'type' => 'texte',
        'colonne' => 'portes_pieton_modele'
    ],
    'portes_pieton_modele_autre' => [
        'description' => 'Autre modèle de porte piétonne',
        'exemple' => 'Personnalisée',
        'type' => 'texte',
        'colonne' => 'portes_pieton_modele_autre'
    ],
    'portes_pieton_type' => [
        'description' => 'Type de porte piétonne',
        'exemple' => 'Battante',
        'type' => 'texte',
        'colonne' => 'portes_pieton_type'
    ],
    'portes_garage_qte_dim' => [
        'description' => 'Quantité et dimensions des portes de garage',
        'exemple' => '2 portes 9\' x 7\'',
        'type' => 'texte',
        'colonne' => 'portes_garage_qte_dim'
    ],
    'fenetre_porte_garage' => [
        'description' => 'Fenêtres dans les portes de garage',
        'exemple' => 'Sans fenêtre',
        'type' => 'texte',
        'colonne' => 'fenetre_porte_garage'
    ],
    'portes_garage_couleur' => [
        'description' => 'Couleur des portes de garage',
        'exemple' => 'Blanc',
        'type' => 'texte',
        'colonne' => 'portes_garage_couleur'
    ],
    'portes_garage_couleur_autre' => [
        'description' => 'Autre couleur des portes de garage',
        'exemple' => 'Beige',
        'type' => 'texte',
        'colonne' => 'portes_garage_couleur_autre'
    ],
    
    // --- SECTION INFORMATIONS SUPPLÃ‰MENTAIRES ---
    'commentaires' => [
        'description' => 'Commentaires du client',
        'exemple' => 'Prévoir accès par la ruelle',
        'type' => 'texte',
        'colonne' => 'commentaires'
    ],
    'fichiers_joints' => [
        'description' => 'Nom du fichier joint',
        'exemple' => 'plan_terrain.pdf',
        'type' => 'texte',
        'colonne' => 'fichiers_joints'
    ],
    
    // --- SECTION ADMINISTRATIVE ---
    'statut_admin' => [
        'description' => 'Statut administratif',
        'exemple' => 'Nouveau',
        'type' => 'texte',
        'colonne' => 'statut_admin'
    ],
    'date_soumission' => [
        'description' => 'Date de la soumission',
        'exemple' => '15 janvier 2025',
        'type' => 'date',
        'colonne' => 'date_soumission'
    ],
    'numero_soumission' => [
        'description' => 'Numéro de la soumission (ID)',
        'exemple' => 'SOUM-2025-001',
        'type' => 'texte',
        'colonne' => 'id'
    ]
];

// ============================================================================
// VARIABLES POUR CHANTIERS
// Colonnes réelles de la table `chantiers`
// ============================================================================
$variables_chantiers = [
    // --- SECTION CLIENT ---
    'nom_client' => [
        'description' => 'Nom du client',
        'exemple' => 'Jean Tremblay',
        'type' => 'texte',
        'colonne' => 'nom_client'
    ],
    'num_contrat' => [
        'description' => 'Numéro de contrat',
        'exemple' => 'CONT-2025-042',
        'type' => 'texte',
        'colonne' => 'num_contrat'
    ],
    'email_client' => [
        'description' => 'Email du client',
        'exemple' => 'jean.tremblay@example.com',
        'type' => 'email',
        'colonne' => 'email_client'
    ],
    'telephone_client' => [
        'description' => 'Téléphone du client',
        'exemple' => '514-123-4567',
        'type' => 'texte',
        'colonne' => 'telephone_client'
    ],
    'date_signature_contrat' => [
        'description' => 'Date de signature du contrat',
        'exemple' => '15 janvier 2025',
        'type' => 'date',
        'colonne' => 'date_signature_contrat'
    ],
    'adresse' => [
        'description' => 'Adresse du chantier',
        'exemple' => '123 Rue Principale, Montréal',
        'type' => 'texte',
        'colonne' => 'adresse'
    ],
    
    // --- SECTION Ã‰QUIPE & STATUT ---
    'chef_equipe' => [
        'description' => 'Chef d\'équipe assigné',
        'exemple' => 'Pierre Gagnon',
        'type' => 'texte',
        'colonne' => 'chef_equipe'
    ],
    'statut_global' => [
        'description' => 'Statut global du chantier',
        'exemple' => 'En cours',
        'type' => 'texte',
        'colonne' => 'statut_global'
    ],
    'statut_suivi' => [
        'description' => 'Statut de suivi',
        'exemple' => 'Confirmé',
        'type' => 'texte',
        'colonne' => 'statut_suivi'
    ],
    'note_admin' => [
        'description' => 'Note administrative',
        'exemple' => 'Client préfère être contacté le matin',
        'type' => 'texte',
        'colonne' => 'note_admin'
    ],
    'note_pour_installateur' => [
        'description' => 'Note pour l\'installateur',
        'exemple' => 'Accès par la ruelle seulement',
        'type' => 'texte',
        'colonne' => 'note_pour_installateur'
    ],
    
    // --- SECTION PROJET ---
    'type_projet' => [
        'description' => 'Type de projet',
        'exemple' => 'Garage double',
        'type' => 'texte',
        'colonne' => 'type_projet'
    ],
    'nom_projet' => [
        'description' => 'Nom du projet',
        'exemple' => 'Garage Tremblay',
        'type' => 'texte',
        'colonne' => 'nom_projet'
    ],
    'periode_debut' => [
        'description' => 'Date de début de période',
        'exemple' => '1er février 2025',
        'type' => 'date',
        'colonne' => 'periode_debut'
    ],
    'periode_fin' => [
        'description' => 'Date de fin de période',
        'exemple' => '15 mars 2025',
        'type' => 'date',
        'colonne' => 'periode_fin'
    ],
    'duree_projet' => [
        'description' => 'Durée du projet',
        'exemple' => '6 semaines',
        'type' => 'texte',
        'colonne' => 'duree_projet'
    ],
    
    // --- SECTION DALLE ---
    'dalle_type' => [
        'description' => 'Type de dalle',
        'exemple' => 'Dalle sur sol',
        'type' => 'texte',
        'colonne' => 'dalle_type'
    ],
    'statut_dalle' => [
        'description' => 'Statut de la dalle',
        'exemple' => 'Cédulé',
        'type' => 'texte',
        'colonne' => 'statut_dalle'
    ],
    'date_dalle' => [
        'description' => 'Date du coulage de dalle',
        'exemple' => '25 janvier 2025',
        'type' => 'date',
        'colonne' => 'date_dalle'
    ],
    'documents_dalle' => [
        'description' => 'Documents relatifs à la dalle',
        'exemple' => 'plan_dalle.pdf',
        'type' => 'texte',
        'colonne' => 'documents_dalle'
    ],
    'message_giaume' => [
        'description' => 'Message pour Giaume',
        'exemple' => 'Dalle standard 4 pouces',
        'type' => 'texte',
        'colonne' => 'message_giaume'
    ],
    
    // --- SECTION PLANS ---
    'statut_plan' => [
        'description' => 'Statut des plans',
        'exemple' => 'Approuvé',
        'type' => 'texte',
        'colonne' => 'statut_plan'
    ],
    'plans_fait_par' => [
        'description' => 'Plans faits par',
        'exemple' => 'Architecte Dupont',
        'type' => 'texte',
        'colonne' => 'plans_fait_par'
    ],
    'plans_fichier' => [
        'description' => 'Fichier des plans',
        'exemple' => 'plans_garage_tremblay.pdf',
        'type' => 'texte',
        'colonne' => 'plans_fichier'
    ],
    'a_rajouter_courriel_plans' => [
        'description' => 'À rajouter dans le courriel des plans',
        'exemple' => 'Voir détails page 3',
        'type' => 'texte',
        'colonne' => 'a_rajouter_courriel_plans'
    ],
    'documents_manquants_plans' => [
        'description' => 'Documents manquants pour les plans',
        'exemple' => 'Certificat de localisation',
        'type' => 'texte',
        'colonne' => 'documents_manquants_plans'
    ],
    
    // --- SECTION PERMIS ---
    'statut_permis' => [
        'description' => 'Statut du permis',
        'exemple' => 'Obtenu',
        'type' => 'texte',
        'colonne' => 'statut_permis'
    ],
    
    // --- SECTION STRUCTURE ---
    'statut_truss' => [
        'description' => 'Statut des fermes de toit',
        'exemple' => 'Commandé',
        'type' => 'texte',
        'colonne' => 'statut_truss'
    ],
    'statut_murs' => [
        'description' => 'Statut des murs',
        'exemple' => 'En production',
        'type' => 'texte',
        'colonne' => 'statut_murs'
    ],
    
    // --- SECTION FENÃŠTRES & PORTES ---
    'fenetres' => [
        'description' => 'Détails des fenêtres',
        'exemple' => '2 fenêtres coulissantes',
        'type' => 'texte',
        'colonne' => 'fenetres'
    ],
    'statut_fenetres' => [
        'description' => 'Statut des fenêtres',
        'exemple' => 'Commandé',
        'type' => 'texte',
        'colonne' => 'statut_fenetres'
    ],
    'portes' => [
        'description' => 'Détails des portes',
        'exemple' => '1 porte piétonne',
        'type' => 'texte',
        'colonne' => 'portes'
    ],
    'statut_portes' => [
        'description' => 'Statut des portes',
        'exemple' => 'Reçu',
        'type' => 'texte',
        'colonne' => 'statut_portes'
    ],
    'porte_garage' => [
        'description' => 'Détails des portes de garage',
        'exemple' => '2 portes 9\' x 7\'',
        'type' => 'texte',
        'colonne' => 'porte_garage'
    ],
    'statut_pg' => [
        'description' => 'Statut des portes de garage',
        'exemple' => 'En attente',
        'type' => 'texte',
        'colonne' => 'statut_pg'
    ],
    'installation_pg_le' => [
        'description' => 'Date d\'installation des portes de garage',
        'exemple' => '10 février 2025',
        'type' => 'date',
        'colonne' => 'installation_pg_le'
    ],
    'fichier_pg' => [
        'description' => 'Fichier des portes de garage',
        'exemple' => 'commande_pg.pdf',
        'type' => 'texte',
        'colonne' => 'fichier_pg'
    ],
    
    // --- SECTION REVÃŠTEMENT ---
    'rev_ext' => [
        'description' => 'Revêtement extérieur',
        'exemple' => 'Vinyle',
        'type' => 'texte',
        'colonne' => 'rev_ext'
    ],
    'type_rev' => [
        'description' => 'Type de revêtement',
        'exemple' => 'Standard',
        'type' => 'texte',
        'colonne' => 'type_rev'
    ],
    'statut_rev' => [
        'description' => 'Statut du revêtement',
        'exemple' => 'Commandé',
        'type' => 'texte',
        'colonne' => 'statut_rev'
    ],
    'type_toit' => [
        'description' => 'Type de toit',
        'exemple' => 'Bardeaux d\'asphalte',
        'type' => 'texte',
        'colonne' => 'type_toit'
    ],
    'materiaux' => [
        'description' => 'Matériaux divers',
        'exemple' => 'Isolation R20',
        'type' => 'texte',
        'colonne' => 'materiaux'
    ],
    
    // --- SECTION PAIEMENT & PRÃ‰FÃ‰RENCES ---
    'preference_notification' => [
        'description' => 'Préférence de notification',
        'exemple' => 'courriel',
        'type' => 'texte',
        'colonne' => 'preference_notification'
    ],
    'acompte_paye' => [
        'description' => 'Acompte payé (1 = Oui, 0 = Non)',
        'exemple' => '1',
        'type' => 'nombre',
        'colonne' => 'acompte_paye'
    ],
    'montant_acompte' => [
        'description' => 'Montant de l\'acompte',
        'exemple' => '5,000 $',
        'type' => 'argent',
        'colonne' => 'montant_acompte'
    ],
    
    // --- SECTION LIENS & TOKENS ---
    'lien_mon_garage' => [
        'description' => 'Lien vers l\'espace Mon Garage',
        'exemple' => 'https://crm.garages.expert/mon_garage.php?token=abc123',
        'type' => 'url',
        'source' => 'généré'
    ],
    'lien_choix_courriel' => [
        'description' => 'Lien pour choisir notification par courriel',
        'exemple' => 'https://crm.garages.expert/action_preference_notif.php?token=abc123&pref=courriel',
        'type' => 'url',
        'source' => 'généré'
    ],
    'lien_choix_plateforme' => [
        'description' => 'Lien pour choisir notification par plateforme',
        'exemple' => 'https://crm.garages.expert/action_preference_notif.php?token=abc123&pref=plateforme',
        'type' => 'url',
        'source' => 'généré'
    ]
];

// ============================================================================
// VARIABLES POUR RENDEZ-VOUS
// Colonnes réelles de la table `rendezvous`
// ============================================================================
$variables_rendezvous = [
    'type_rdv' => [
        'description' => 'Type de rendez-vous',
        'exemple' => 'Visite terrain',
        'type' => 'texte',
        'colonne' => 'type_rencontre'
    ],
    'date_rencontre' => [
        'description' => 'Date du rendez-vous',
        'exemple' => '20 janvier 2025',
        'type' => 'date',
        'colonne' => 'date_rencontre'
    ],
    'heure_debut' => [
        'description' => 'Heure de début',
        'exemple' => '10h00',
        'type' => 'heure',
        'colonne' => 'heure_debut'
    ],
    'heure_fin' => [
        'description' => 'Heure de fin',
        'exemple' => '11h00',
        'type' => 'heure',
        'colonne' => 'heure_fin'
    ],
    'adresse_rencontre' => [
        'description' => 'Adresse du rendez-vous',
        'exemple' => '123 Rue Principale, Montréal',
        'type' => 'texte',
        'colonne' => 'adresse_rencontre'
    ],
    'details_supplementaires' => [
        'description' => 'Détails supplémentaires',
        'exemple' => 'Apporter les plans',
        'type' => 'texte',
        'colonne' => 'details_supplementaires'
    ],
    'statut' => [
        'description' => 'Statut du rendez-vous',
        'exemple' => 'Confirmé',
        'type' => 'texte',
        'colonne' => 'statut'
    ],
    'envoye_courriel' => [
        'description' => 'Courriel envoyé (Envoyé/Pas envoyé)',
        'exemple' => 'Envoyé',
        'type' => 'texte',
        'colonne' => 'envoye_courriel'
    ]
];

// ============================================================================
// VARIABLES POUR PAIEMENTS
// Colonnes réelles de la table `paiements`
// ============================================================================
$variables_paiements = [
    'numero_facture' => [
        'description' => 'Numéro de facture (ID paiement)',
        'exemple' => 'FACT-2025-123',
        'type' => 'texte',
        'colonne' => 'id'
    ],
    'montant' => [
        'description' => 'Montant du paiement',
        'exemple' => '12,500 $',
        'type' => 'argent',
        'colonne' => 'montant'
    ],
    'statut_paiement' => [
        'description' => 'Statut du paiement',
        'exemple' => 'Payé',
        'type' => 'texte',
        'colonne' => 'statut_paiement'
    ],
    'date_paiement' => [
        'description' => 'Date du paiement',
        'exemple' => '15 janvier 2025',
        'type' => 'date',
        'colonne' => 'date_paiement'
    ],
    'mode_paiement' => [
        'description' => 'Mode de paiement',
        'exemple' => 'Virement bancaire',
        'type' => 'texte',
        'colonne' => 'mode_paiement'
    ],
    'note_paiement' => [
        'description' => 'Note sur le paiement',
        'exemple' => 'Acompte initial',
        'type' => 'texte',
        'colonne' => 'note'
    ]
];

// ============================================================================
// FONCTIONS UTILITAIRES
// ============================================================================

/**
 * Obtenir toutes les variables pour une catégorie spécifique
 */
function getVariablesForCategorie($categorie) {
    global $variables_globales, $variables_soumissions, $variables_chantiers, $variables_rendezvous, $variables_paiements;
    
    // Commencer avec les variables globales
    $variables = $variables_globales;
    
    // Ajouter les variables spécifiques à la catégorie
    switch ($categorie) {
        case 'vente':
        case 'soumission':
            $variables = array_merge($variables, $variables_soumissions);
            break;
        case 'chantier':
            $variables = array_merge($variables, $variables_chantiers);
            break;
        case 'rendezvous':
        case 'rdv':
            $variables = array_merge($variables, $variables_rendezvous);
            break;
        case 'paiement':
            $variables = array_merge($variables, $variables_paiements);
            break;
        case 'notification':
            // Les notifications peuvent utiliser les variables de n'importe quelle catégorie
            $variables = array_merge($variables, $variables_soumissions, $variables_chantiers, $variables_rendezvous);
            break;
    }
    
    return $variables;
}

/**
 * Obtenir toutes les variables (toutes catégories confondues)
 */
function getAllVariables() {
    global $variables_globales, $variables_soumissions, $variables_chantiers, $variables_rendezvous, $variables_paiements;
    
    return array_merge(
        $variables_globales,
        $variables_soumissions,
        $variables_chantiers,
        $variables_rendezvous,
        $variables_paiements
    );
}

/**
 * Générer le HTML pour afficher les variables
 */
function renderVariablesHTML($categorie = null) {
    $variables = $categorie ? getVariablesForCategorie($categorie) : getAllVariables();
    
    $html = '<div class="variables-reference">';
    $html .= '<div class="variables-header">';
    $html .= '<h4>📋 Variables disponibles</h4>';
    $html .= '<p class="variables-subtitle">Cliquez sur une variable pour la copier</p>';
    $html .= '</div>';
    
    // Grouper par type
    $types = [
        'texte' => ['label' => '📝 Texte', 'vars' => []],
        'date' => ['label' => '📅 Dates', 'vars' => []],
        'argent' => ['label' => '💰 Montants', 'vars' => []],
        'url' => ['label' => '🔗 Liens', 'vars' => []],
        'email' => ['label' => '📧 Emails', 'vars' => []],
        'nombre' => ['label' => '🔢 Nombres', 'vars' => []],
        'heure' => ['label' => '⏰ Heures', 'vars' => []]
    ];
    
    foreach ($variables as $var => $info) {
        $type = $info['type'];
        if (isset($types[$type])) {
            $types[$type]['vars'][$var] = $info;
        }
    }
    
    foreach ($types as $type_key => $type_info) {
        if (!empty($type_info['vars'])) {
            $html .= '<div class="variables-section">';
            $html .= '<div class="variables-section-title">' . $type_info['label'] . '</div>';
            $html .= '<div class="variables-grid">';
            
            foreach ($type_info['vars'] as $var => $info) {
                $html .= '<div class="variable-item" onclick="copyVariable(\'' . $var . '\')" title="Cliquer pour copier">';
                $html .= '<div class="variable-code">{{' . $var . '}}</div>';
                $html .= '<div class="variable-desc">' . htmlspecialchars($info['description']) . '</div>';
                $html .= '<div class="variable-exemple">Ex: ' . htmlspecialchars($info['exemple']) . '</div>';
                $html .= '</div>';
            }
            
            $html .= '</div></div>';
        }
    }
    
    $html .= '</div>';
    
    return $html;
}

/**
 * Valider qu'une variable existe
 */
function variableExists($variable_name, $categorie = null) {
    $variables = $categorie ? getVariablesForCategorie($categorie) : getAllVariables();
    return isset($variables[$variable_name]);
}

/**
 * Obtenir les informations d'une variable
 */
function getVariableInfo($variable_name, $categorie = null) {
    $variables = $categorie ? getVariablesForCategorie($categorie) : getAllVariables();
    return $variables[$variable_name] ?? null;
}
?>