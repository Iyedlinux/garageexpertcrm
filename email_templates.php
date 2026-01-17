<?php
/**
 * email_templates_hardcoded.php - EMAILS INTÉGRÉS DIRECTEMENT
 * VERSION 3.0 - Sans base de données, tout en dur
 * 
 * Header: http://garages.expert/haut.jpg
 * Footer: http://garages.expert/BAS.jpg
 * 
 * 28 TEMPLATES EMAILS
 */

// ============================================================================
// FONCTION PRINCIPALE - Structure HTML avec header/footer images
// ============================================================================
function getEmailWrapper($content) {
    return '
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0; padding:0; font-family: Arial, sans-serif; background-color: #f5f5f5;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff;">
        <!-- HEADER IMAGE -->
        <div style="text-align: center;">
            <img src="http://garages.expert/haut.jpg" alt="Garage Expert" style="width: 100%; max-width: 600px; display: block;">
        </div>
        
        <!-- CONTENU -->
        <div style="padding: 30px; color: #333333; line-height: 1.6;">
            ' . $content . '
        </div>
        
        <!-- FOOTER IMAGE -->
        <div style="text-align: center;">
            <img src="http://garages.expert/BAS.jpg" alt="Garage Expert Footer" style="width: 100%; max-width: 600px; display: block;">
        </div>
    </div>
</body>
</html>';
}

// ============================================================================
// LES 28 TEMPLATES EMAILS
// ============================================================================
function getHardcodedEmailTemplates() {
    return [
        
        // =====================================================================
        // EMAIL 1: Bienvenue espace gestion
        // =====================================================================
        'bienvenue_espace' => [
            'nom' => 'Bienvenue espace gestion',
            'sujet' => 'Bienvenue dans votre espace de gestion - Garage Expert',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🏠 Bienvenue dans l\'espace Gestion de chantier!</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous avons le plaisir de vous confirmer que votre projet est désormais pris en charge par notre équipe.</p>
                
                <p><strong>À partir de maintenant, nous allons :</strong></p>
                <ul style="margin: 15px 0; padding-left: 20px;">
                    <li>Assurer le suivi rigoureux de chaque étape de son avancement,</li>
                    <li>Préparer et réaliser les travaux nécessaires (plans, coordination, etc.),</li>
                    <li>Vous tenir informé(e) selon le mode de communication que vous privilégiez.</li>
                </ul>
                
                <p>Merci de nous indiquer votre préférence pour le suivi de votre projet en cliquant sur l\'option choisie ci-dessous:</p>
                
                <div style="margin: 25px 0;">
                    <a href="{lien_preference_courriel}" style="display: inline-block; padding: 12px 25px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; margin-right: 10px; margin-bottom: 10px;">📧 J\'accepte recevoir des notifications par courriel</a>
                    <br><br>
                    <a href="{lien_preference_plateforme}" style="display: inline-block; padding: 12px 25px; background-color: #666; color: white; text-decoration: none; border-radius: 5px;">🌐 Je préfère suivre uniquement sur la plateforme</a>
                </div>
                
                <p>Restez informé sur l\'avancée de votre projet en <strong>temps réel</strong> en accédant à votre propre tableau de bord "Mon Garage".</p>
                
                <p><strong>Vous trouverez :</strong></p>
                <ul style="margin: 15px 0; padding-left: 20px;">
                    <li>Statut de la réalisation des plans</li>
                    <li>Statut de la demande de permis (si nous en sommes responsables)</li>
                    <li>Date prévue de la construction de votre dalle de béton (si nous en sommes responsables)</li>
                    <li>Date prévue de la construction de votre Garage détaché</li>
                    <li>Date prévue de l\'installation de votre ou vos portes de garage</li>
                </ul>
                
                <p><em>S\'il n\'y a pas de date c\'est que le projet n\'est pas encore cédulé. <strong>À noter que ces dates sont susceptibles de changer en fonction de notre gestion et des imprévus.</strong></em></p>
                
                <p>Pour accéder à la plateforme, cliquez sur le bouton ci-dessous. Ensuite, renseignez votre <strong>numéro de contrat {num_contrat}</strong> ainsi que les <strong>2 premières lettres de votre prénom</strong> (en majuscules ou minuscules) pour consulter votre projet.</p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="{lien_mon_garage}" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">🚀 Accéder à Mon Garage</a>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe de Garage Expert</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 2: Confirmation travaux
        // =====================================================================
        'confirmation_travaux' => [
            'nom' => 'Confirmation des travaux',
            'sujet' => 'Confirmation de vos travaux - Garage Expert Projet {num_contrat}',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">✅ Travaux confirmés!</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous vous confirmons que le début et la fin de vos travaux sont planifiés comme suit :</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #D32F2F; margin: 0;">📅 du {date_debut} au {date_fin_estimee}</h2>
                </div>
                
                <p style="background-color: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <strong>** Cette confirmation est donnée sous réserve d\'imprévus indépendants de notre volonté (météo, retards de chantier, etc.) **</strong>
                </p>
                
                <p>Si une modification devait avoir lieu, nous vous contacterons sans délai.</p>
                
                <p>Cordialement,<br><strong>L\'équipe de Garage Expert</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 3: Date dalle de béton (cédulée)
        // =====================================================================
        'dalle_cedulee' => [
            'nom' => 'Dalle de béton cédulée',
            'sujet' => 'Date dalle de béton - Garage Expert projet {num_contrat}',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🏗️ Dalle de Béton</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous souhaitons vous informer que le début des travaux de votre dalle de béton est actuellement prévu pour le :</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #D32F2F; margin: 0;">📅 {date_dalle}</h2>
                </div>
                
                <p style="background-color: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <strong>⚠️ Veuillez noter qu\'il s\'agit d\'une date prévisionnelle.</strong> Certains imprévus, tels que les conditions météorologiques ou d\'autres facteurs externes, pourraient entraîner des ajustements.
                </p>
                
                <p>Soyez assuré(e) que nous vous tiendrons informé(e) en temps réel de toute modification à cet échéancier. Le responsable de la fabrication de votre dalle communiquera avec vous au cours de la semaine précédant les travaux.</p>
                
                <p>Vous pouvez également suivre l\'évolution de votre projet en vous connectant à notre plateforme en ligne :</p>
                
                <p>👉 <a href="https://mon.garages.expert/" style="color: #D32F2F;">https://mon.garages.expert/</a></p>
                
                <p>Pour y accéder, veuillez entrer :</p>
                <ul style="margin: 15px 0; padding-left: 20px;">
                    <li>votre <strong>numéro de contrat</strong></li>
                    <li>ainsi que les <strong>deux premières lettres de votre prénom</strong>, en majuscules ou minuscules.</li>
                </ul>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="https://mon.garages.expert/" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px;">Cliquez ici pour accéder à la plateforme</a>
                </div>
                
                <p>Nous espérons que cette nouvelle plateforme vous apportera satisfaction et vous remercions de votre confiance.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 4: Dalle de béton date modifiée
        // =====================================================================
        'dalle_date_modifiee' => [
            'nom' => 'Dalle de béton - Date modifiée',
            'sujet' => 'Modification date dalle de béton - Garage Expert projet {num_contrat}',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🏗️ Dalle de Béton - Modification</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous souhaitons vous informer que le début des travaux de votre dalle de béton <strong>a été modifié</strong>, elle est actuellement prévue pour le :</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #D32F2F; margin: 0;">📅 {nouvelle_date}</h2>
                    <p style="margin-top: 10px; color: #666;"><s>Ancienne date: {ancienne_date}</s></p>
                </div>
                
                <p style="background-color: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <strong>⚠️ Veuillez noter qu\'il s\'agit d\'une date prévisionnelle.</strong> Certains imprévus, tels que les conditions météorologiques ou d\'autres facteurs externes, pourraient entraîner des ajustements.
                </p>
                
                <p>Soyez assuré(e) que nous vous tiendrons informé(e) en temps réel de toute modification à cet échéancier. Le responsable de la fabrication de votre dalle communiquera avec vous au cours de la semaine précédant les travaux.</p>
                
                <p>Vous pouvez également suivre l\'évolution de votre projet en vous connectant à notre plateforme en ligne :</p>
                
                <p>👉 <a href="https://mon.garages.expert/" style="color: #D32F2F;">https://mon.garages.expert/</a></p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="https://mon.garages.expert/" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px;">Cliquez ici pour accéder à la plateforme</a>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 5: Dates de construction prévues (Cédulé)
        // =====================================================================
        'date_construction' => [
            'nom' => 'Dates de construction prévues',
            'sujet' => 'Dates de construction prévues - Garage Expert projet {num_contrat}',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📅 Dates de construction prévues</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous vous informons que le début et fin de vos travaux sont <strong>planifiés de façon prévisionnelle</strong> :</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #D32F2F; margin: 0;">du {date_debut} au {date_fin_estimee}</h2>
                </div>
                
                <p style="background-color: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <strong>Veuillez noter que cette planification est indicative</strong> et pourrait être ajustée selon l\'avancement de nos autres chantiers, la météo ou tout autre imprévu. Nous vous aviserons rapidement si un changement devait survenir.
                </p>
                
                <p>Vous pouvez également suivre l\'évolution de votre projet en vous connectant à notre plateforme en ligne.</p>
                
                <p>Pour y accéder, veuillez entrer :</p>
                <ul style="margin: 15px 0; padding-left: 20px;">
                    <li>votre <strong>numéro de contrat</strong></li>
                    <li>ainsi que les <strong>deux premières lettres de votre prénom</strong>, en majuscules ou minuscules.</li>
                </ul>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="https://mon.garages.expert/" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px;">👉 Cliquez ici pour accéder à la plateforme</a>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe de Garage Expert</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 6: Modification de date
        // =====================================================================
        'date_modifiee' => [
            'nom' => 'Modification de date',
            'sujet' => 'Modification de date de vos travaux - Garage Expert projet {num_contrat}',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📅 Modification de date</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>La date de démarrage de vos travaux a été modifiée:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p style="color: #999; text-decoration: line-through; margin: 0;">Ancienne date: {ancienne_date}</p>
                    <p style="color: #D32F2F; font-size: 20px; font-weight: bold; margin: 10px 0 0 0;">Nouvelle date: {nouvelle_date}</p>
                </div>
                
                <p>Nous nous excusons pour tout inconvénient que ce changement pourrait occasionner.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 7: 2e paiement (notification interne Mathias)
        // =====================================================================
        'notif_mathias_paiement' => [
            'nom' => '2e paiement - Notification Mathias',
            'sujet' => '2e paiement à percevoir - {num_contrat}',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">💰 2e Paiement</h1>
                
                <p>Bonjour Mathias,</p>
                
                <p>Date confirmée, demander 2e paiement:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                    <p><strong>Client:</strong> {nom_client}</p>
                    <p><strong>Date:</strong> {date_debut}</p>
                </div>
                
                <p>Garage Expert</p>
            '
        ],

        // =====================================================================
        // EMAIL 8: Installation PG - Notification Alain
        // =====================================================================
        'pg_alain_infos' => [
            'nom' => 'Installation PG - Alain',
            'sujet' => 'Installation PG demain - {nom_client}',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🚪 Installation PG</h1>
                
                <p>Bonjour Alain,</p>
                
                <p>Installation demain:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Client:</strong> {nom_client}</p>
                    <p><strong>Téléphone:</strong> {telephone_client}</p>
                    <p><strong>Adresse:</strong> {adresse}</p>
                    <p><strong>Date:</strong> {date_installation}</p>
                </div>
                
                <p>Garage Expert</p>
            '
        ],

        // =====================================================================
        // EMAIL 9: Installation porte de garage - Client
        // =====================================================================
        'pg_confirmee' => [
            'nom' => 'Installation porte de garage confirmée',
            'sujet' => 'Installation porte de garage - Garage Expert',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🚪 Installation Porte de Garage</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Votre porte de garage sera installée le:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #D32F2F; margin: 0;">📅 {date_installation}</h2>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 10: Plans en production
        // =====================================================================
        'plans_production' => [
            'nom' => 'Plans en production',
            'sujet' => 'Vos plans en production - Garage Expert',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📐 Plans en production</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Vos plans sont maintenant en cours de production.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                    <p><strong>Dessinateur:</strong> {plans_fait_par}</p>
                    <p><strong>Délai:</strong> 3-5 jours ouvrables.</p>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 11: Suivi contacts projet (chef d'équipe)
        // =====================================================================
        'suivi_contacts' => [
            'nom' => 'Suivi contacts projet',
            'sujet' => 'Votre équipe dédiée - Garage Expert',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">👥 Votre équipe dédiée</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Voici les coordonnées de votre équipe:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <h3 style="color: #D32F2F; margin: 0 0 10px 0;">👷 Chef d\'équipe: {chef_equipe}</h3>
                    <p style="margin: 5px 0;">📞 {telephone_chef}</p>
                    <p style="margin: 15px 0 0 0;"><strong>Début des travaux:</strong> {date_debut}</p>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 12: Confirmation rendez-vous
        // =====================================================================
        'confirmation_rdv' => [
            'nom' => 'Confirmation rendez-vous',
            'sujet' => 'Confirmation de votre rendez-vous chez Garage Expert 📅',
            'categorie' => 'vente',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📅 Confirmation de rendez-vous</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous confirmons votre rendez-vous chez Garage Expert:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>📅 Date:</strong> {date_rdv}</p>
                    <p><strong>🕐 Heure:</strong> {heure_rdv}</p>
                    <p><strong>📍 Type:</strong> {type_rdv}</p>
                    <p><strong>👤 Avec:</strong> {conseiller}</p>
                    {adresse_rdv}
                </div>
                
                <p>Nous avons hâte de discuter de votre projet avec vous!</p>
                
                <p>Si vous avez des questions ou si vous devez modifier ce rendez-vous, n\'hésitez pas à nous contacter.</p>
                
                <p>À bientôt,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 13: Envoi soumission
        // =====================================================================
        'envoi_soumission' => [
            'nom' => 'Envoi soumission',
            'sujet' => 'Votre soumission Garage Expert {numero_soumission}',
            'categorie' => 'vente',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📋 Votre Soumission</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Par la présente, je vous transmets la soumission numéro <strong>{numero_soumission}</strong> en réponse à votre demande, incluant un fichier PDF avec ma proposition. Cette dernière englobe la nomenclature intégrale.</p>
                
                {ajout_texte}
                
                <div style="background-color: #e8f5e9; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p><strong>❓ Saviez-vous que;</strong> nous nous chargerons de réaliser pour vous les plans et de faire la demande de permis auprès de votre mairie.</p>
                </div>
                
                <p><strong>📝 N\'hésitez pas à me faire part de tout commentaire ou besoin de modification</strong> concernant cette soumission. Il est toujours possible d\'ajuster ou de modifier les éléments présentés afin qu\'ils correspondent parfaitement à vos intérêts, vos besoins ou votre budget. Chaque modification peut transformer la proposition en une solution encore mieux adaptée pour vous. Mon objectif est que vous soyez 100 % satisfait(e), et je suis là pour vous accompagner tout au long du processus, autant de fois qu\'il le faudra.</p>
                
                <p><strong>☎️ Souhaitez-vous discuter avec nous?</strong> Nous mettons à votre disposition une fonctionnalité de prise de rendez-vous. Il vous suffit de cliquer sur ce lien, <a href="https://rendezvous.garages.expert" style="color: #D32F2F;">https://rendezvous.garages.expert</a>, et de sélectionner le type de rendez-vous qui vous convient : en personne, virtuel ou par téléphone.</p>
                
                <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center;">
                    <p style="font-weight: bold; margin: 0;">🌟 𝗡𝗲 𝗺𝗮𝗻𝗾𝘂𝗲𝘇 𝗽𝗮𝘀 notre Super promo! Rabais équivalent aux deux taxes!</p>
                </div>
                
                <p>Merci de m\'avoir accordé votre temps et attention. Si vous avez des interrogations, n\'hésitez pas à me solliciter.</p>
                
                <p>Cordialement,<br><strong>{conseiller}</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 14: Information manquante
        // =====================================================================
        'information_manquante' => [
            'nom' => 'Information manquante',
            'sujet' => 'Information manquante - Garage Expert',
            'categorie' => 'vente',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📋 Information requise</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>En réponse à votre demande de soumission, pour la finaliser, j\'ai besoin des informations suivantes :</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    {ajout_texte}
                </div>
                
                <p>Une fois que vous m\'auriez fourni les informations, je vous enverrai votre soumission.</p>
                
                <p>Merci de m\'avoir accordé votre temps et attention.</p>
                
                <p>Cordialement,<br><strong>{conseiller}</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 15: Rendez-vous modifié
        // =====================================================================
        'rdv_modifie' => [
            'nom' => 'Rendez-vous modifié',
            'sujet' => 'Votre rendez-vous a été modifié 📅',
            'categorie' => 'vente',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📅 Modification de rendez-vous</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous vous informons que votre rendez-vous a été modifié.</p>
                
                <div style="background-color: #ffebee; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h3 style="color: #c62828; margin: 0 0 10px 0;">Anciennes informations</h3>
                    <p style="margin: 0;">📅 {ancienne_date} à {ancienne_heure}</p>
                </div>
                
                <div style="background-color: #e8f5e9; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <h3 style="color: #2e7d32; margin: 0 0 10px 0;">Nouvelles informations</h3>
                    <p><strong>📅 Date:</strong> {nouvelle_date}</p>
                    <p><strong>🕐 Heure:</strong> {nouvelle_heure}</p>
                    <p><strong>📍 Type:</strong> {type_rdv}</p>
                    <p><strong>👤 Avec:</strong> {conseiller}</p>
                    {adresse_rdv}
                </div>
                
                <p>Merci de votre compréhension.</p>
                
                <p>Si vous avez des questions, n\'hésitez pas à nous contacter.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 16: Suivi soumission
        // =====================================================================
        'suivi_soumission' => [
            'nom' => 'Suivi soumission',
            'sujet' => 'Suivi de votre {type_batiment} {numero_soumission}',
            'categorie' => 'vente',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📋 Suivi de votre soumission</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Suite à la soumission que vous avez demandé pour votre projet dont le numéro de soumission est <strong>{numero_soumission}</strong> que nous vous avons transmise le <strong>{date_soumission}</strong>.</p>
                
                <p>Nous aimerions savoir si votre projet est toujours d\'actualité.</p>
                
                <p><strong>Afin de nous informer où vous en êtes, veuillez simplement cliquer sur l\'un des boutons suivants :</strong></p>
                
                <div style="margin: 25px 0; text-align: center;">
                    <a href="{lien_interesse}" style="display: inline-block; padding: 12px 25px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px; margin: 5px;">✅ Toujours intéressé</a>
                    <a href="{lien_pas_interesse}" style="display: inline-block; padding: 12px 25px; background-color: #f44336; color: white; text-decoration: none; border-radius: 5px; margin: 5px;">❌ Plus intéressé</a>
                </div>
                
                <p><strong>📝 N\'hésitez pas à me faire part de tout commentaire ou besoin de modification concernant cette soumission.</strong> Il est toujours possible d\'ajuster ou de modifier les éléments présentés afin qu\'ils correspondent parfaitement à vos intérêts, vos besoins ou votre budget.</p>
                
                <p><strong>Souhaitez-vous discuter avec nous?</strong> Nous mettons à votre disposition une fonctionnalité de prise de rendez-vous. Il vous suffit de cliquer sur ce lien, <a href="https://rendezvous.garages.expert" style="color: #D32F2F;">https://rendezvous.garages.expert</a>, et de sélectionner le type de rendez-vous qui vous convient.</p>
                
                <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center;">
                    <p style="font-weight: bold; margin: 0;">🌟 𝗡𝗲 𝗺𝗮𝗻𝗾𝘂𝗲𝘇 𝗽𝗮𝘀 notre super promo! Rabais équivalent aux deux taxes jusqu\'au 15 février.</p>
                </div>
                
                <p>Merci de m\'avoir accordé votre temps et attention.</p>
                
                <p>Cordialement,<br><strong>{conseiller}</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 17: Soumission renvoyée
        // =====================================================================
        'soumission_renvoie' => [
            'nom' => 'Soumission renvoyée',
            'sujet' => 'Votre soumission de Garage Expert {numero_soumission}',
            'categorie' => 'vente',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📋 Votre Soumission</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Par la présente, il me fait plaisir de vous <strong>renvoyer</strong> la soumission numéro <strong>{numero_soumission}</strong> en réponse à votre demande. Cette dernière englobe la nomenclature intégrale.</p>
                
                {ajout_texte}
                
                <div style="background-color: #e8f5e9; padding: 15px; border-radius: 5px; margin: 20px 0;">
                    <p><strong>❓ Saviez-vous que;</strong> nous nous chargerons de réaliser pour vous les plans et de faire la demande de permis auprès de votre mairie.</p>
                </div>
                
                <p><strong>📝 N\'hésitez pas à me faire part de tout commentaire ou besoin de modification</strong> concernant cette soumission. Il est toujours possible d\'ajuster ou de modifier les éléments présentés.</p>
                
                <p><strong>☎️ Souhaitez-vous discuter avec nous?</strong> Il vous suffit de cliquer sur ce lien, <a href="http://rendezvous.garages.expert/" style="color: #D32F2F;">http://rendezvous.garages.expert/</a>, et de sélectionner le type de rendez-vous qui vous convient.</p>
                
                <div style="background-color: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center;">
                    <p style="font-weight: bold; margin: 0;">🌟 𝗡𝗲 𝗺𝗮𝗻𝗾𝘂𝗲𝘇 𝗽𝗮𝘀 notre super promo! Rabais équivalent aux deux taxes jusqu\'au 15 février.</p>
                </div>
                
                <p>Merci de m\'avoir accordé votre temps et attention.</p>
                
                <p>Cordialement,<br><strong>{conseiller}</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 18: Nouveau chantier / Bienvenue
        // =====================================================================
        'bienvenue_chantier' => [
            'nom' => 'Nouveau chantier - Bienvenue',
            'sujet' => 'Bienvenue chez Garage Expert! 🎉',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🎉 Bienvenue chez Garage Expert!</h1>
                
                <p><strong>Cher/chère {nom_client},</strong></p>
                
                <p>Nous sommes enchantés de vous accueillir au sein de <strong><em>Garage Expert</em></strong>! Nous voudrions exprimer notre gratitude pour la confiance que vous accordez à notre entreprise et sommes impatients de collaborer avec vous.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Pour initier votre projet,</strong> nous avons besoin de recevoir de votre part, si ce n\'est pas déjà fait:</p>
                    <ul style="margin: 15px 0; padding-left: 20px;">
                        <li>Le contrat signé si ce n\'est pas déjà fait</li>
                        <li>La procuration signée nous autorisant à faire la demande de permis</li>
                        <li>Votre certificat de localisation</li>
                        <li>Le paiement de l\'acompte au montant de <strong>{montant_acompte}</strong></li>
                    </ul>
                </div>
                
                <div style="background-color: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Pour votre facilité,</strong> nous prenons en charge les modes de paiements suivants:</p>
                    
                    <p style="margin-top: 15px;"><strong>Interac en ligne:</strong></p>
                    <ul style="padding-left: 20px; margin: 5px 0;">
                        <li>Destinataire: Garage Expert</li>
                        <li>Par courriel: info@garageexpert.ca</li>
                        <li>Question: No de contrat</li>
                        <li>Réponse: {num_contrat}</li>
                    </ul>
                    
                    <p style="margin-top: 15px;"><strong>Virement bancaire:</strong></p>
                    <ul style="padding-left: 20px; margin: 5px 0;">
                        <li>Destinataire: Garage Expert</li>
                        <li>Institution: 815 (Desjardins)</li>
                        <li>Transit: 30514</li>
                        <li>Folio (no de compte): 290 883 8</li>
                    </ul>
                    
                    <p style="margin-top: 15px;"><strong>Chèque:</strong> Directement à nos bureaux ou par poste prioritaire</p>
                </div>
                
                <p>Toujours en <strong>quête d\'innovation</strong>, nous avons le plaisir de vous annoncer la mise en ligne de notre toute nouvelle plateforme numérique. Celle-ci vous permet de suivre en temps réel l\'avancement de votre projet.</p>
                
                <p><strong>Sur cette plateforme, vous trouverez:</strong></p>
                <ul style="margin: 15px 0; padding-left: 20px;">
                    <li>Statut de la réalisation des plans</li>
                    <li>Statut de la demande de permis si nous en sommes responsable</li>
                    <li>Date prévue de la construction de votre dalle de béton</li>
                    <li>Date prévue de la construction de votre Garage détaché</li>
                    <li>Date prévue de l\'installation de votre ou vos portes de garage</li>
                </ul>
                
                <p><em>S\'il n\'y a pas de date c\'est que le projet n\'est pas encore cédulé. <strong>À noter que ces dates sont susceptibles de changer.</strong></em></p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="{lien_mon_garage}" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Accéder à Mon Garage</a>
                </div>
                
                <p>N\'hésitez pas à nous contacter pour toute question!</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong><br>info@garageexpert.ca</p>
            '
        ],

        // =====================================================================
        // EMAIL 19: Confirmation prise en charge
        // =====================================================================
        'confirmation_prise_en_charge' => [
            'nom' => 'Confirmation prise en charge',
            'sujet' => 'Votre projet est maintenant pris en charge! ✅',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">✅ Projet pris en charge</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous avons le plaisir de vous confirmer que votre acompte a bien été reçu et que votre projet est désormais <strong>officiellement pris en charge</strong>.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Numéro de contrat:</strong> {num_contrat}</p>
                </div>
                
                <p>Un suivi rigoureux sera assuré à chaque étape de votre projet.</p>
                
                <h3 style="color: #D32F2F; margin-top: 25px;">Comment souhaitez-vous recevoir vos notifications?</h3>
                
                <p>Choisissez votre mode de communication préféré:</p>
                
                <div style="margin: 25px 0; text-align: center;">
                    <a href="{lien_preference_courriel}" style="display: inline-block; padding: 12px 25px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; margin: 10px;">📧 Recevoir par courriel</a>
                    <a href="{lien_preference_plateforme}" style="display: inline-block; padding: 12px 25px; background-color: #666; color: white; text-decoration: none; border-radius: 5px; margin: 10px;">🌐 Suivre sur Mon Garage uniquement</a>
                </div>
                
                <p>Merci de votre confiance,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 20: Début des travaux (jour J)
        // =====================================================================
        'debut_travaux' => [
            'nom' => 'Début des travaux',
            'sujet' => 'Confirmation début des travaux',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🏗️ Début des travaux</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous confirmons officiellement le <strong>début des travaux</strong> pour votre projet de construction de garage.</p>
                
                <div style="background-color: #e8f5e9; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <p style="font-size: 18px; font-weight: bold; color: #2e7d32; margin: 0;">Notre équipe sera sur place dès demain matin.</p>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 21: Documents manquants pour les plans
        // =====================================================================
        'documents_manquants_plans' => [
            'nom' => 'Documents manquants pour plans',
            'sujet' => 'Documents requis pour finaliser vos plans 📄',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📄 Documents requis</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Afin de poursuivre la réalisation de vos plans, nous avons besoin du (des) document(s) suivant(s):</p>
                
                <div style="background-color: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107;">
                    <p style="margin: 0;"><strong>{documents_manquants}</strong></p>
                </div>
                
                <p><strong>Contrat:</strong> {num_contrat}</p>
                
                <p>Merci de nous faire parvenir ces documents dès que possible.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 22: Planification dalle de béton (confirmation)
        // =====================================================================
        'dalle_confirmee' => [
            'nom' => 'Dalle de béton confirmée',
            'sujet' => 'Planification : Dalle de béton',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🏗️ Dalle de béton confirmée</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Bonne nouvelle! Le coulage de votre dalle de béton est <strong>confirmé</strong> pour le:</p>
                
                <div style="background-color: #e8f5e9; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #2e7d32; margin: 0;">📅 {date_dalle}</h2>
                </div>
                
                <p>Merci de dégager l\'accès au chantier pour cette date.</p>
                
                <p><strong>Notre équipe arrivera vers 8h00 le matin.</strong></p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 23: Confirmation approbation des plans
        // =====================================================================
        'plans_approuves' => [
            'nom' => 'Plans approuvés',
            'sujet' => 'Confirmation approbation des plans',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">✅ Plans approuvés</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Merci d\'avoir approuvé les plans de construction de votre garage.</p>
                
                <div style="background-color: #e8f5e9; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p style="margin: 0;"><strong>Nous lançons immédiatement la production des matériaux nécessaires.</strong></p>
                </div>
                
                <p>Vous serez informé(e) des prochaines étapes sous peu.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 24: Plans commandés (À commander)
        // =====================================================================
        'plans_commandes' => [
            'nom' => 'Plans commandés',
            'sujet' => 'Vos plans sont en cours de réalisation 📐',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📐 Plans commandés</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous vous informons que les plans de votre projet <strong>{type_projet}</strong> ont été commandés et sont actuellement en cours de réalisation.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                </div>
                
                <p>Nous vous tiendrons informé de l\'avancement.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 25: Plans en attente d'approbation
        // =====================================================================
        'plans_attente_approbation' => [
            'nom' => 'Plans en attente d\'approbation',
            'sujet' => 'Vos plans sont prêts pour approbation ✅',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">✅ Plans prêts pour approbation</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p><strong>Excellente nouvelle!</strong> Vos plans sont terminés et prêts pour votre validation.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                </div>
                
                <p>Vous avez deux options:</p>
                <ul style="margin: 15px 0; padding-left: 20px;">
                    <li><strong>Approuver les plans</strong> si tout vous convient</li>
                    <li><strong>Ajouter des commentaires</strong> si vous souhaitez des modifications</li>
                </ul>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="{lien_approbation}" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Consulter et approuver les plans</a>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 26: Plans en cours de modification
        // =====================================================================
        'plans_en_modification' => [
            'nom' => 'Plans en cours de modification',
            'sujet' => 'Vos plans sont en cours de modification 🔄',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🔄 Plans en modification</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous avons bien reçu vos commentaires et notre dessinatrice travaille actuellement sur les modifications demandées.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                </div>
                
                <p>Nous vous enverrons les plans modifiés dès qu\'ils seront prêts.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 27: Plans modifiés disponibles
        // =====================================================================
        'plans_modifies_envoyes' => [
            'nom' => 'Plans modifiés disponibles',
            'sujet' => 'Vos plans modifiés sont disponibles 📐',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📐 Plans modifiés disponibles</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Les modifications demandées ont été apportées à vos plans.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                </div>
                
                <p>Vous pouvez les consulter et les approuver en cliquant sur le lien ci-dessous.</p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="{lien_approbation}" style="display: inline-block; padding: 15px 40px; background-color: #D32F2F; color: white; text-decoration: none; border-radius: 5px; font-size: 16px; font-weight: bold;">Consulter les plans modifiés</a>
                </div>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAIL 28: Installation PG - Notification interne
        // =====================================================================
        'notif_installation_pg' => [
            'nom' => 'Installation PG - Notification interne',
            'sujet' => 'INSTALLATION PG À PLANIFIER',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🚪 Installation PG à planifier</h1>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Client:</strong> {nom_client} ({email_client})</p>
                    <p><strong>Date souhaitée:</strong> {date_installation}</p>
                    <p><strong>Téléphone:</strong> {telephone_client}</p>
                </div>
                
                <p>Merci de planifier l\'installation de la porte de garage.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // =====================================================================
        // EMAILS ADDITIONNELS POUR NOTIFICATIONS INTERNES
        // =====================================================================
        
        // Notification Mathias - Travaux confirmés
        'notif_mathias' => [
            'nom' => 'Notification Mathias - Travaux confirmés',
            'sujet' => 'Travaux confirmés - {num_contrat}',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">✅ Travaux confirmés</h1>
                
                <p>Bonjour Mathias,</p>
                
                <p>Les travaux ont été confirmés pour:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                    <p><strong>Client:</strong> {nom_client}</p>
                    <p><strong>Date début:</strong> {date_debut}</p>
                </div>
                
                <p><strong>Action requise:</strong> Demander le 2e paiement au client au moins 4 jours avant le début des travaux.</p>
                
                <p>Garage Expert</p>
            '
        ],

        // Notification plans approuvés (pour Naj)
        'notification_plans_approuves' => [
            'nom' => 'Notification plans approuvés - Interne',
            'sujet' => 'Plans approuvés - {num_contrat}',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">✅ Plans approuvés</h1>
                
                <p>Les plans ont été approuvés par le client:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                    <p><strong>Client:</strong> {nom_client}</p>
                </div>
                
                <p>Garage Expert</p>
            '
        ],

        // Notification projet terminé pas payé
        'notif_termine_pas_paye' => [
            'nom' => 'Notification projet terminé pas payé',
            'sujet' => 'Projet terminé mais impayé - {num_contrat}',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">⚠️ Projet terminé - Paiement en attente</h1>
                
                <p>Bonjour Mathias,</p>
                
                <p>Le projet suivant est terminé mais le paiement final n\'a pas encore été reçu:</p>
                
                <div style="background-color: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                    <p><strong>Client:</strong> {nom_client}</p>
                </div>
                
                <p><strong>Action requise:</strong> Effectuer le suivi du paiement final.</p>
                
                <p>Garage Expert</p>
            '
        ],

        // Notification 4 jours avant travaux
        'notif_4_jours_avant' => [
            'nom' => 'Notification 4 jours avant travaux',
            'sujet' => 'Rappel: Travaux dans 4 jours - {num_contrat}',
            'categorie' => 'notification',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">⏰ Rappel - 4 jours avant travaux</h1>
                
                <p>Bonjour,</p>
                
                <p>Les travaux pour le projet suivant commencent dans 4 jours:</p>
                
                <div style="background-color: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                    <p><strong>Client:</strong> {nom_client}</p>
                    <p><strong>Date début:</strong> {date_debut}</p>
                </div>
                
                <p><strong>Actions à vérifier:</strong></p>
                <ul style="padding-left: 20px;">
                    <li>Confirmer ou modifier la date avec le client</li>
                    <li>Vérifier que le 2e paiement a été reçu</li>
                </ul>
                
                <p>Garage Expert</p>
            '
        ],

        // Travaux confirmés (pour travaux restants / appels de service)
        'travaux_restants_confirmes' => [
            'nom' => 'Travaux restants confirmés',
            'sujet' => 'Travaux restants confirmés - Garage Expert',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">🔧 Travaux restants confirmés</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous vous informons que les travaux restants ou à finaliser sont prévus pour le:</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <h2 style="color: #D32F2F; margin: 0;">📅 {date_travaux_restants}</h2>
                </div>
                
                <p>Notre équipe vous contactera pour confirmer les détails.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ],

        // Projet 2027
        'projet_2027' => [
            'nom' => 'Projet reporté à 2027',
            'sujet' => 'Votre projet est planifié pour 2027 - Garage Expert',
            'categorie' => 'chantier',
            'corps' => '
                <h1 style="color: #D32F2F; font-size: 24px; margin-bottom: 20px;">📅 Projet planifié pour 2027</h1>
                
                <p>Bonjour <strong>{nom_client}</strong>,</p>
                
                <p>Nous vous informons que votre projet a été planifié pour l\'année <strong>2027</strong>.</p>
                
                <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;">
                    <p><strong>Contrat:</strong> {num_contrat}</p>
                </div>
                
                <p>Nous vous contacterons en temps voulu pour confirmer les dates précises de réalisation.</p>
                
                <p>Merci de votre compréhension et de votre patience.</p>
                
                <p>Cordialement,<br><strong>L\'équipe Garage Expert</strong></p>
            '
        ]
    ];
}

// ============================================================================
// FONCTION POUR RÉCUPÉRER UN EMAIL PAR CODE
// ============================================================================
function getEmailByCode($code) {
    $templates = getHardcodedEmailTemplates();
    return $templates[$code] ?? null;
}

// ============================================================================
// FONCTION POUR RÉCUPÉRER TOUS LES CODES DISPONIBLES
// ============================================================================
function getAllEmailCodes() {
    return array_keys(getHardcodedEmailTemplates());
}

// ============================================================================
// FONCTION POUR LISTER LES EMAILS PAR CATÉGORIE
// ============================================================================
function getEmailsByCategorie($categorie = null) {
    $templates = getHardcodedEmailTemplates();
    
    if ($categorie === null) {
        return $templates;
    }
    
    return array_filter($templates, function($template) use ($categorie) {
        return $template['categorie'] === $categorie;
    });
}
?>
