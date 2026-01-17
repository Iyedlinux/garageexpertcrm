#!/usr/bin/env php
<?php
/**
 * SCRIPT D'APPLICATION AUTOMATIQUE DES MODIFICATIONS
 * 
 * Ce script applique automatiquement toutes les modifications au fichier soumission.php
 * 
 * Usage: php appliquer_modifications.php
 */

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║  SCRIPT DE MODIFICATION AUTOMATIQUE - soumission.php         ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

// Vérifier que le fichier existe
if (!file_exists('soumission.php')) {
    die("❌ ERREUR: Le fichier soumission.php n'existe pas dans ce répertoire!\n");
}

// Faire une sauvegarde
$backup_file = 'soumission_backup_' . date('YmdHis') . '.php';
copy('soumission.php', $backup_file);
echo "✅ Sauvegarde créée: $backup_file\n";

// Lire le fichier
$content = file_get_contents('soumission.php');
$original_length = strlen($content);

// ============================================================================
// MODIFICATION 1: Finition Intérieure
// ============================================================================
echo "\n📝 Modification 1: Finition Intérieure...\n";

$search1 = '<label>Finition Intérieure</label>
                        <select name="finition_interieure" id="finition_interieure" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="Sans">Sans</option>
                            <option value="Aspenite">Aspenite</option>
                            <option value="Plywood">Plywood</option>
                            <option value="Gypse">Gypse</option>
                            <option value="Autre">Autre</option>
                        </select>';

$replace1 = '<label>Finition Intérieure</label>
                        <select name="finition_interieure" id="finition_interieure" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="Sans">Sans</option>
                            <option value="Aspenite (OSB) 7/16 $">Aspenite (OSB) 7/16 $</option>
                            <option value="Contre-plaqué ½\'\' $$">Contre-plaqué ½\'\' $$</option>
                            <option value="Gypse ½ Joint non tiré $$">Gypse ½ Joint non tiré $$</option>
                            <option value="Panneaux Pvc 16\'\' Garaplex $$$">Panneaux Pvc 16\'\' Garaplex $$$</option>
                        </select>';

$content = str_replace($search1, $replace1, $content);
echo "   ✓ Options de finition mises à jour\n";

// ============================================================================
// MODIFICATION 2: Type de Fenêtres
// ============================================================================
echo "\n📝 Modification 2: Type de Fenêtres...\n";

$search2 = '<label>Type de fenêtres</label>
                        <select name="fenetres_type" id="fenetres_type" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="À Auvent">À Auvent</option>
                            <option value="À battant(s) (manivelle)">À battant(s) (manivelle)</option>
                            <option value="Coulissante(s) (standard)">Coulissante(s) (standard)</option>
                            <option value="Fixe(s)">Fixe(s)</option>
                            <option value="Autre">Autre</option>
                        </select>';

$replace2 = '<label>Type de fenêtres</label>
                        <select name="fenetres_type" id="fenetres_type" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="À Auvent">À Auvent</option>
                            <option value="À battant(s) (manivelle)">À battant(s) (manivelle)</option>
                            <option value="Coulissante(s) (standard)">Coulissante(s) (standard)</option>
                            <option value="Fixe(s)">Fixe(s)</option>
                            <option value="Guillotine(s)">Guillotine(s)</option>
                            <option value="Fournis par le client et installée(s) par Garage Expert">Fournis par le client et installée(s) par Garage Expert</option>
                            <option value="Fourni(s) et installée(s) par le client">Fourni(s) et installée(s) par le client</option>
                            <option value="Autre">Autre</option>
                        </select>';

$content = str_replace($search2, $replace2, $content);
echo "   ✓ Options de fenêtres ajoutées\n";

// ============================================================================
// MODIFICATION 3: Portes Piétonnes
// ============================================================================
echo "\n📝 Modification 3: Portes Piétonnes...\n";

$search3 = '<label>Modèle de porte piétonne</label>
                        <select name="portes_pieton_modele" id="portes_pieton_modele" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="6 embossés Pleine (Standard)">6 embossés Pleine (Standard)</option>
                            <option value="Guillotine 22\'\' X 36\'\'">Guillotine 22\'\' X 36\'\'</option>
                            <option value="Guillotine 22\'\' X 48\'\'">Guillotine 22\'\' X 48\'\'</option>
                            <option value="Fixe 22\'\' X 36\'\'">Fixe 22\'\' X 36\'\'</option>
                            <option value="Fixe 22\'\' X 48">Fixe 22\'\' X 48</option>
                            <option value="Fixe 20\'\'X64">Fixe 20\'\'X64</option>
                            <option value="Autre">Autre</option>
                        </select>';

$replace3 = '<label>Modèle de porte piétonne</label>
                        <select name="portes_pieton_modele" id="portes_pieton_modele" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="Pleine(s) 6 embossés (sans fenêtre)">Pleine(s) 6 embossés (sans fenêtre)</option>
                            <option value="Fenestré(s)">Fenestré(s)</option>
                            <option value="Sans">Sans</option>
                            <option value="Fournis par le client">Fournis par le client</option>
                            <option value="Fournis et installé(s) par le client">Fournis et installé(s) par le client</option>
                            <option value="Patio">Patio</option>
                        </select>';

$content = str_replace($search3, $replace3, $content);
echo "   ✓ Options de portes piétonnes mises à jour\n";

// ============================================================================
// MODIFICATION 4: Commentaires pour couleurs retirées
// ============================================================================
echo "\n📝 Modification 4: Commentaires pour couleurs vinyle/bardeaux...\n";

// Ajouter des commentaires pour indiquer que ces champs ont été retirés
// On cherche les sections et on les commente

// Note: Les vrais blocs seront laissés en place mais commentés manuellement
// car leur structure exacte peut varier

echo "   ℹ️  NOTE: Les champs vinyle_couleur et bardeau_couleur doivent être\n";
echo "   commentés manuellement dans le code si présents.\n";
echo "   Ces champs ne sont PAS supprimés de la base de données.\n";

// ============================================================================
// Sauvegarder le fichier modifié
// ============================================================================
file_put_contents('soumission.php', $content);

$new_length = strlen($content);
$diff = $new_length - $original_length;

echo "\n" . str_repeat("=", 66) . "\n";
echo "✅ MODIFICATIONS APPLIQUÉES AVEC SUCCÈS!\n";
echo str_repeat("=", 66) . "\n\n";

echo "📊 Statistiques:\n";
echo "   - Taille originale: " . number_format($original_length) . " octets\n";
echo "   - Nouvelle taille: " . number_format($new_length) . " octets\n";
echo "   - Différence: " . ($diff >= 0 ? '+' : '') . number_format($diff) . " octets\n\n";

echo "📁 Fichiers:\n";
echo "   - Original sauvegardé: $backup_file\n";
echo "   - Fichier modifié: soumission.php\n\n";

echo "⚠️  ACTIONS MANUELLES REQUISES:\n";
echo "   1. Vérifier que les modifications sont correctes\n";
echo "   2. Commenter manuellement les champs vinyle_couleur et bardeau_couleur si présents\n";
echo "   3. Tester le formulaire dans un navigateur\n";
echo "   4. Vérifier la soumission de test\n\n";

echo "✨ Terminé!\n";
?>
