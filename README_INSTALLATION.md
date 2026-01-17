# 📋 GUIDE D'INSTALLATION - NOUVEAUX FICHIERS GARAGE EXPERT

## 🎯 Résumé des modifications

Cette mise à jour ajoute :
1. ✅ Formulaire de soumission corrigé avec TOUS les champs requis
2. ✅ Page de gestion des automatisations
3. ✅ Configuration SMTP avec test d'envoi d'emails
4. ✅ Base de données mise à jour avec nouvelles tables

---

## 📦 FICHIERS FOURNIS

### 1. Fichiers de base de données
- `update_database.sql` - Script SQL à exécuter en premier

### 2. Fichiers PHP principaux
- `soumission_new.php` - Nouveau formulaire de soumission corrigé
- `automatisations.php` - Page de gestion des automatisations
- `action_automatisation.php` - Traitement des automatisations
- `config_smtp.php` - Configuration SMTP
- `action_smtp.php` - Traitement SMTP et test d'envoi

---

## 🚀 INSTALLATION ÉTAPE PAR ÉTAPE

### ÉTAPE 1 : Mise à jour de la base de données

```bash
# Se connecter à MySQL
mysql -u votre_utilisateur -p votre_base_de_donnees < update_database.sql
```

Ou via phpMyAdmin :
1. Ouvrir phpMyAdmin
2. Sélectionner votre base de données
3. Aller dans l'onglet "SQL"
4. Copier-coller le contenu de `update_database.sql`
5. Cliquer sur "Exécuter"

**✓ Tables créées :**
- `config_smtp` - Configuration email
- `automatisations` - Règles d'automatisation
- `email_templates` - Templates d'emails
- `automatisation_logs` - Historique d'exécution

### ÉTAPE 2 : Remplacer le formulaire de soumission

```bash
# Faire une sauvegarde de l'ancien formulaire
cp soumission.php soumission_old.php

# Remplacer par le nouveau
cp soumission_new.php soumission.php
```

**✓ Nouveaux champs ajoutés :**
- Source de connaissance (Comment nous avez-vous connu)
- Soumission existante (Oui/Non)
- Type de bâtiment
- Installation par (Expert ou Client)
- Couleur des bardeaux
- Couleur du vinyle
- Gouttières (avec détails conditionnels)

### ÉTAPE 3 : Installer les pages d'administration

```bash
# Copier les nouveaux fichiers dans votre dossier web
cp automatisations.php /votre/dossier/web/
cp action_automatisation.php /votre/dossier/web/
cp config_smtp.php /votre/dossier/web/
cp action_smtp.php /votre/dossier/web/
```

### ÉTAPE 4 : Mettre à jour la navigation du dashboard

Ajouter ces liens dans votre fichier `dashboard.php` dans la section `<nav class="nav-links">` :

```html
<a href="automatisations.php" class="nav-btn">
    <i class="fa-solid fa-robot"></i> Automatisations
</a>
<a href="config_smtp.php" class="nav-btn">
    <i class="fa-solid fa-envelope"></i> Config SMTP
</a>
```

### ÉTAPE 5 : Installer PHPMailer (si pas déjà installé)

```bash
# Via Composer
composer require phpmailer/phpmailer

# Ou téléchargement manuel depuis https://github.com/PHPMailer/PHPMailer
```

---

## ⚙️ CONFIGURATION SMTP

### Configuration Gmail (Recommandée)

1. **Activer la validation en deux étapes :**
   - Aller sur https://myaccount.google.com/security
   - Activer "Validation en deux étapes"

2. **Créer un mot de passe d'application :**
   - Rechercher "Mots de passe des applications"
   - Créer un nouveau mot de passe
   - Copier le mot de passe (16 caractères, format: xxxx xxxx xxxx xxxx)

3. **Configuration dans l'interface :**
   - Serveur : `smtp.gmail.com`
   - Port : `587`
   - Utilisateur : `votre-email@gmail.com`
   - Mot de passe : Le mot de passe d'application de 16 caractères
   - Chiffrement : `TLS`

4. **Tester la configuration :**
   - Cliquer sur "Tester la Connexion"
   - Un email de test sera envoyé

### Configuration avec un autre serveur SMTP

- **Office 365 :**
  - Serveur : `smtp.office365.com`
  - Port : `587`
  - Chiffrement : `TLS`

- **Outlook.com :**
  - Serveur : `smtp-mail.outlook.com`
  - Port : `587`
  - Chiffrement : `TLS`

---

## 🤖 UTILISATION DES AUTOMATISATIONS

### Automatisations pré-configurées

Le système vient avec 4 automatisations par défaut :

1. **Email nouvelle soumission** - Notifie l'admin
2. **Confirmation client** - Email automatique au client
3. **Email plan approuvé** - Quand les plans sont validés
4. **Email dalle cédulée** - Quand la dalle est programmée

### Créer une nouvelle automatisation

1. Aller dans **Automatisations**
2. Cliquer sur **"Nouvelle Automatisation"**
3. Remplir les champs :
   - **Nom** : Nom descriptif
   - **Type** : Soumission, Chantier, Email, Notification
   - **Déclencheur** : Quand l'action se déclenche
   - **Condition** : (Optionnel) Condition spécifique
   - **Action** : Ce qui doit se passer
   - **Template Email** : Choisir un template si envoi d'email

4. **Activer** l'automatisation
5. Cliquer sur **Enregistrer**

### Templates d'emails

Les templates utilisent des variables dynamiques :

```
{{nom_complet}} - Nom du client
{{email}} - Email du client
{{telephone}} - Téléphone
{{modele}} - Modèle de garage
{{dimensions}} - Dimensions
{{adresse_projet}} - Ville du projet
```

Exemple :
```
Bonjour {{nom_complet}},

Nous avons bien reçu votre demande pour un garage {{modele}} 
de dimensions {{dimensions}} à {{adresse_projet}}.

Cordialement,
Garage Expert
```

---

## 📊 NOUVEAUX CHAMPS DE FORMULAIRE

### Ajouts principaux :

**Section Identification :**
- ✅ Source de connaissance (obligatoire)
- ✅ Soumission existante

**Section Type de Projet :**
- ✅ Type de bâtiment (obligatoire)
- ✅ Installation par (obligatoire)

**Section Extérieur :**
- ✅ Couleur du vinyle
- ✅ Couleur des bardeaux
- ✅ Gouttières (Oui/Non avec détails conditionnels)

---

## 🔧 DÉPANNAGE

### Problème : Les emails ne s'envoient pas

**Solution :**
1. Vérifier la configuration SMTP dans l'interface
2. Cliquer sur "Tester la Connexion"
3. Vérifier les logs d'erreur dans la section "Logs d'Exécution"
4. Pour Gmail, vérifier que vous utilisez un mot de passe d'application

### Problème : Automatisations ne se déclenchent pas

**Solution :**
1. Vérifier que l'automatisation est **activée** (toggle vert)
2. Vérifier les conditions dans la configuration
3. Consulter les logs d'automatisation
4. Vérifier que le SMTP est configuré pour les emails

### Problème : Erreur SQL lors de l'installation

**Solution :**
1. Vérifier que toutes les tables sont bien créées
2. Exécuter les requêtes SQL une par une si nécessaire
3. Vérifier les droits de l'utilisateur MySQL

---

## 📞 SUPPORT

Pour toute question ou problème :
1. Consulter les logs dans la section "Logs d'Exécution"
2. Vérifier la configuration SMTP
3. Tester la connexion email

---

## ✅ CHECKLIST DE VÉRIFICATION

Après installation, vérifier que :

- [ ] Toutes les tables SQL sont créées
- [ ] Le nouveau formulaire est accessible
- [ ] Tous les champs du formulaire s'affichent correctement
- [ ] La page Automatisations est accessible
- [ ] La page Config SMTP est accessible
- [ ] Le test SMTP fonctionne
- [ ] Les automatisations par défaut sont listées
- [ ] Les nouveaux liens apparaissent dans la navigation

---

## 🎉 FÉLICITATIONS !

Votre système Garage Expert est maintenant équipé de :
- ✅ Formulaire complet avec tous les champs requis
- ✅ Système d'automatisation puissant
- ✅ Envoi d'emails automatisés
- ✅ Templates d'emails personnalisables
- ✅ Logs et historique d'exécution

**Date de mise à jour :** 2024
**Version :** 2.0
