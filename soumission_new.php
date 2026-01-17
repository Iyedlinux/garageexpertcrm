<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soumission - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            background-color: #f0f2f5;
            font-family: 'Roboto', sans-serif;
            color: #333;
            line-height: 1.6;
            padding-bottom: 60px;
        }

        .header-banner {
            background: #D32F2F;
            color: white;
            text-align: center;
            padding: 30px 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header-banner h1 { font-size: 2.2em; font-weight: 700; margin-bottom: 5px; }
        .header-banner p { font-size: 1.1em; opacity: 0.9; }
        .logo-icon { font-size: 40px; margin-bottom: 10px; display: block; }

        .main-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .form-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 5px solid transparent;
            transition: transform 0.2s;
        }

        .form-section:hover {
            border-left: 5px solid #D32F2F;
        }

        .section-title {
            font-size: 1.3em;
            color: #D32F2F;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        .section-title i { margin-right: 10px; background: #ffebee; padding: 8px; border-radius: 50%; width: 40px; height: 40px; text-align: center; display: flex; align-items: center; justify-content: center; }

        .row { display: flex; gap: 20px; margin-bottom: 15px; flex-wrap: wrap; }
        .col { flex: 1; min-width: 280px; }
        .col-full { flex: 1; width: 100%; }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 0.95em;
            color: #444;
        }

        input[type="text"], input[type="email"], input[type="number"], input[type="tel"], select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            background: #fafafa;
            transition: border 0.3s, box-shadow 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #D32F2F;
            background: white;
            outline: none;
            box-shadow: 0 0 0 3px rgba(211, 47, 47, 0.1);
        }

        .btn-submit {
            background: #D32F2F;
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 1.2em;
            font-weight: bold;
            border-radius: 50px;
            cursor: pointer;
            width: 100%;
            display: block;
            transition: background 0.3s, transform 0.2s;
            box-shadow: 0 4px 15px rgba(211, 47, 47, 0.3);
        }
        .btn-submit:hover {
            background: #b71c1c;
            transform: translateY(-2px);
        }

        .hidden-field {
            display: none;
            background: #fdfbfb;
            padding: 15px;
            border-radius: 8px;
            border: 1px dashed #ddd;
            margin-top: 10px;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .checkbox-group label {
            font-weight: normal;
            display: flex;
            align-items: center;
            cursor: pointer;
            margin-bottom: 10px;
        }
        .checkbox-group input {
            width: 20px;
            height: 20px;
            margin-right: 10px;
            accent-color: #D32F2F;
        }

        small {
            color: #666;
            font-size: 0.85em;
        }
    </style>
</head>
<body>

    <header class="header-banner">
        <div class="main-container">
            <i class="fa-solid fa-warehouse logo-icon"></i>
            <h1>Garage Expert</h1>
            <p>Formulaire de soumission officiel</p>
        </div>
    </header>

    <div class="main-container">
        
        <form action="traitement_soumission.php" method="POST" enctype="multipart/form-data">

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-user"></i> 1. Identification</div>
                
                <div class="row">
                    <div class="col">
                        <label>Nom complet *</label>
                        <input type="text" name="nom_complet" placeholder="Prénom et Nom" required>
                    </div>
                    <div class="col">
                        <label>Téléphone</label>
                        <input type="tel" name="telephone" placeholder="(000) 000-0000">
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Courriel *</label>
                        <input type="email" name="email" placeholder="exemple@email.com" required>
                    </div>
                    <div class="col">
                        <label>Ville du projet *</label>
                        <input type="text" name="adresse_projet" placeholder="Ville d'installation" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>De quelle façon nous avez-vous connu ? *</label>
                        <select name="source_connaissance" required>
                            <option value="">-- Choisir --</option>
                            <option value="Facebook">Facebook</option>
                            <option value="Instagram">Instagram</option>
                            <option value="Google">Google</option>
                            <option value="Zone 911">Zone 911</option>
                            <option value="Dessins Drummond">Dessins Drummond</option>
                            <option value="Référence">Référence (Ami/Famille)</option>
                            <option value="Pub sur nos véhicules">Pub sur nos véhicules</option>
                            <option value="Tacu la légende">Tacu la légende</option>
                            <option value="Passant">Passant</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="col">
                        <label>Avez-vous déjà une soumission de nous ?</label>
                        <select name="soumission_existante">
                            <option value="Non">Non</option>
                            <option value="Oui">Oui</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-warehouse"></i> 2. Type de Projet</div>
                
                <div class="row">
                    <div class="col">
                        <label>Type de bâtiment ? *</label>
                        <select name="type_batiment" required>
                            <option value="">-- Choisir --</option>
                            <option value="Garage détaché">Garage détaché</option>
                            <option value="Garage attaché à la maison">Garage attaché à la maison</option>
                            <option value="Écurie">Écurie</option>
                            <option value="Bâtiment agricole">Bâtiment agricole</option>
                            <option value="Abris d'auto (carport)">Abris d'auto (carport)</option>
                            <option value="Mini maison">Mini maison</option>
                            <option value="Chenille">Chenille</option>
                            <option value="Autre spécifié">Autre spécifié</option>
                        </select>
                    </div>
                    <div class="col">
                        <label>Installation du bâtiment ? *</label>
                        <select name="installation_par" required>
                            <option value="Par les experts de Garage Expert">Par les experts de Garage Expert</option>
                            <option value="Par le client (Kit bricoleur)">Par le client (Kit bricoleur)</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Modèle *</label>
                        <select name="modele" id="modele" onchange="toggleFormLogic()" required>
                            <option value="">-- Sélectionner --</option>
                            <option value="Iberville modèle standard (2 versants)">Iberville modèle standard (2 versants)</option>
                            <option value="Logan modèle standard (2 versants)">Logan modèle standard (2 versants)</option>
                            <option value="Gosford $$ (2 versants)">Gosford $$ (2 versants)</option>
                            <option value="Royal $$ (2 versants)">Royal $$ (2 versants)</option>
                            <option value="Mégantic $$ (2 versants)">Mégantic $$ (2 versants)</option>
                            <option value="Chic Choc $$ (2 versants) Style grange">Chic Choc $$ (2 versants) Style grange</option>
                            <option value="Orford $$ (2 versants)">Orford $$ (2 versants)</option>
                            <option value="Cap-Trinité $$ (2 versants) Style grange">Cap-Trinité $$ (2 versants) Style grange</option>
                            <option value="Matawees (1 versant)">Matawees (1 versant)</option>
                            <option value="Valin $$ (1 versant)">Valin $$ (1 versant)</option>
                            <option value="Koroc $$ (4 versants)">Koroc $$ (4 versants)</option>
                            <option value="Collins $$ (4 versants)">Collins $$ (4 versants)</option>
                            <option value="Albert $$ (4 versants)">Albert $$ (4 versants)</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_autre_modele">
                            <label>Spécifiez le modèle :</label>
                            <input type="text" name="autre_modele" placeholder="Ex: Modèle personnalisé">
                        </div>
                    </div>
                    <div class="col">
                        <label>Dimensions *</label>
                        <input type="text" name="dimensions" placeholder="Ex: 24 x 28" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Hauteur des murs</label>
                        <select name="hauteur_mur" id="hauteur_mur" onchange="toggleFormLogic()">
                            <option value="8 pieds">8 pieds</option>
                            <option value="9 pieds">9 pieds</option>
                            <option value="10 pieds">10 pieds</option>
                            <option value="11 pieds">11 pieds</option>
                            <option value="12 pieds">12 pieds</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_hauteur_mur_autre">
                            <label>Spécifiez la hauteur :</label>
                            <input type="text" name="hauteur_mur_autre" placeholder="Ex: 14 pieds">
                        </div>
                    </div>
                    <div class="col">
                        <label>Pente de toit</label>
                        <select name="pente_toit" id="pente_toit">
                            <option value="3/12">3/12</option>
                            <option value="4/12">4/12 (Standard)</option>
                            <option value="5/12">5/12</option>
                            <option value="6/12">6/12</option>
                            <option value="8/12">8/12</option>
                            <option value="10/12">10/12</option>
                            <option value="12/12">12/12</option>
                            <option value="Monopente">Monopente</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Fermes de toit</label>
                        <select name="type_fermes" id="type_fermes" onchange="toggleFormLogic()">
                            <option value="Standard">Standard</option>
                            <option value="Habitable">Habitable (Rangement)</option>
                            <option value="Cathedrale">Cathédrale</option>
                        </select>
                        <div class="hidden-field" id="div_plancher_rangement">
                            <label>Plancher pour le rangement :</label>
                            <select name="plancher_rangement">
                                <option value="Sans">Sans</option>
                                <option value="Avec">Avec</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-layer-group"></i> 3. Dalle de béton</div>
                
                <div class="row">
                    <div class="col">
                        <label>Dalle de béton ?</label>
                        <select name="dalle_beton" id="dalle_beton" onchange="toggleFormLogic()">
                            <option value="Non">Non (par le client)</option>
                            <option value="Oui">Oui (Par Garage Expert)</option>
                        </select>
                        
                        <div class="hidden-field" id="div_isolation_dalle">
                            <label>Isolation sous la dalle :</label>
                            <select name="isolation_dalle" id="isolation_dalle" onchange="toggleFormLogic()">
                                <option value="Non">Non</option>
                                <option value="$ Air-Foil 2 couches">$ Air-Foil 2 couches</option>
                                <option value="$$ Styrofoam 2''">$$ Styrofoam 2"</option>
                                <option value="$$$ Hydrofoam Regular">$$$ Hydrofoam Regular</option>
                                <option value="$$$ Hydrofoam Plus">$$$ Hydrofoam Plus</option>
                                <option value="$$$ Hydrofoam Super">$$$ Hydrofoam Super</option>
                                <option value="Autre">Autre</option>
                            </select>
                            <div class="hidden-field" id="div_isolation_dalle_autre">
                                <label>Spécifiez l'isolation :</label>
                                <input type="text" name="isolation_dalle_autre" placeholder="Ex: Type d'isolation personnalisé">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-temperature-half"></i> 4. Isolation & Finition</div>

                <div class="row">
                    <div class="col">
                        <label>Le bâtiment sera-t-il isolé ?</label>
                        <select name="isolation_batiment" id="isolation_batiment" onchange="toggleFormLogic()">
                            <option value="Non">Non (Structure froide)</option>
                            <option value="Oui">Oui (Murs et Toit isolés)</option>
                        </select>

                        <div class="hidden-field" id="div_finition_int">
                            <label>Finition intérieure désirée :</label>
                            <select name="finition_interieure" id="finition_interieure" onchange="toggleFormLogic()">
                                <option value="Sans">Sans finition</option>
                                <option value="Aspenite">Aspenite</option>
                                <option value="Autre">Autre</option>
                            </select>
                            <div class="hidden-field" id="div_finition_autre">
                                <label>Spécifiez la finition :</label>
                                <input type="text" name="finition_autre" placeholder="Ex: PVC, Tôle, etc.">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-brush"></i> 5. Extérieur</div>

                <div class="row">
                    <div class="col">
                        <label>Revêtement des murs</label>
                        <select name="revetement_mur" id="revetement_mur" onchange="toggleFormLogic()">
                            <option value="Vinyle">Vinyle (Standard)</option>
                            <option value="Fibrociment">Fibrociment</option>
                            <option value="Bois">Fibre de bois (Canexel)</option>
                            <option value="Tole">Tôle d'acier</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_revetement_mur_autre">
                            <label>Spécifiez le revêtement :</label>
                            <input type="text" name="revetement_mur_autre" placeholder="Ex: Type de revêtement">
                        </div>
                    </div>
                    <div class="col">
                        <label>Couleur du vinyle</label>
                        <input type="text" name="vinyle_couleur" placeholder="Ex: Blanc, Beige, Gris">
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Revêtement de toiture</label>
                        <select name="revetement_toit" id="revetement_toit" onchange="toggleFormLogic()">
                            <option value="Bardeaux">Bardeaux d'asphalte</option>
                            <option value="Tole">Tôle d'acier</option>
                            <option value="Membrane élastomère">Membrane élastomère (toit plat)</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_revetement_toit_autre">
                            <label>Spécifiez le revêtement :</label>
                            <input type="text" name="revetement_toit_autre" placeholder="Ex: Type de revêtement">
                        </div>
                    </div>
                    <div class="col">
                        <label>Couleur des bardeaux</label>
                        <input type="text" name="bardeau_couleur" placeholder="Ex: Noir, Brun, Gris">
                    </div>
                </div>

                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="membrane_toit" value="Oui"> 
                        Ajouter une membrane sous la toiture (Recommandé)
                    </label>
                    <label>
                        <input type="checkbox" name="ventilateur_maximum" value="Oui"> 
                        Ajouter un ventilateur de toiture (Maximum)
                    </label>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Gouttières</label>
                        <select name="gouttiere" id="gouttiere" onchange="toggleFormLogic()">
                            <option value="Non">Non</option>
                            <option value="Oui">Oui</option>
                        </select>
                        <div class="hidden-field" id="div_gouttiere">
                            <label>Détails gouttières :</label>
                            <textarea name="gouttiere_detail" rows="2" placeholder="Ex: 4 côtés, couleur, etc."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-door-open"></i> 6. Portes & Fenêtres</div>

                <div class="row">
                    <div class="col">
                        <label><i class="fa-regular fa-window-maximize"></i> Fenêtres (Qté)</label>
                        <input type="number" name="fenetres_qte" placeholder="0" min="0">
                    </div>
                    <div class="col">
                        <label>Type de fenêtres</label>
                        <select name="fenetres_type" id="fenetres_type" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="À Auvent">À Auvent</option>
                            <option value="À battant(s) (manivelle)">À battant(s) (manivelle)</option>
                            <option value="Coulissante(s) (standard)">Coulissante(s) (standard)</option>
                            <option value="Fixe(s)">Fixe(s)</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_fenetres_type_autre">
                            <label>Spécifiez le type :</label>
                            <input type="text" name="fenetres_type_autre" placeholder="Ex: Type personnalisé">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Couleur des fenêtres</label>
                        <select name="fenetres_couleur" id="fenetres_couleur" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="$$ Blanc">$$ Blanc</option>
                            <option value="$ Chocolat">$ Chocolat</option>
                            <option value="$ Graphite">$ Graphite</option>
                            <option value="$ Granite rustique">$ Granite rustique</option>
                            <option value="$ Ivoire">$ Ivoire</option>
                            <option value="$ Kaki">$ Kaki</option>
                            <option value="$ Moka">$ Moka</option>
                            <option value="$ Noir">$ Noir</option>
                            <option value="$ Sablon">$ Sablon</option>
                            <option value="Sans">Sans</option>
                            <option value="$ Brun Commercial">$ Brun Commercial</option>
                            <option value="$ Charbon">$ Charbon</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_fenetres_couleur_autre">
                            <label>Spécifiez la couleur :</label>
                            <input type="text" name="fenetres_couleur_autre" placeholder="Ex: Couleur personnalisée">
                        </div>
                    </div>
                    <div class="col">
                        <label>Dimensions fenêtres</label>
                        <input type="text" name="fenetres_details" placeholder="Ex: 36x36">
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label><i class="fa-solid fa-person-walking"></i> Portes Piétonnes (Qté)</label>
                        <input type="number" name="portes_pieton_qte" placeholder="0" min="0">
                    </div>
                    <div class="col">
                        <label>Modèle de porte piétonne</label>
                        <select name="portes_pieton_modele" id="portes_pieton_modele" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="6 embossés Pleine (Standard)">6 embossés Pleine (Standard)</option>
                            <option value="Guillotine 22'' X 36''">Guillotine 22'' X 36''</option>
                            <option value="Guillotine 22'' X 48''">Guillotine 22'' X 48''</option>
                            <option value="Fixe 22'' X 36''">Fixe 22'' X 36''</option>
                            <option value="Fixe 22'' X 48">Fixe 22'' X 48</option>
                            <option value="Fixe 20''X64">Fixe 20''X64</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_portes_pieton_modele_autre">
                            <label>Spécifiez le modèle :</label>
                            <input type="text" name="portes_pieton_modele_autre" placeholder="Ex: Modèle personnalisé">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Détails porte piétonne</label>
                        <input type="text" name="portes_pieton_type" placeholder="Ex: Couleur, finition">
                    </div>
                </div>

                <div class="row">
                    <div class="col-full">
                        <label><i class="fa-solid fa-warehouse"></i> Portes de Garage (Détails complets)</label>
                        <textarea name="portes_garage_qte_dim" rows="3" placeholder="Ex: 1 porte 9x7 avec moteur LiftMaster, 1 porte 8x7 sans moteur..."></textarea>
                        <small>Indiquez la quantité, dimensions et si vous désirez un ouvre-porte motorisé</small>
                    </div>
                </div>

                <div class="row">
                    <div class="col">
                        <label>Fenêtre de porte de garage</label>
                        <select name="fenetre_porte_garage">
                            <option value="Sans">Sans</option>
                            <option value="Oui">Oui</option>
                        </select>
                    </div>
                    <div class="col">
                        <label>Couleur Porte de garage</label>
                        <select name="portes_garage_couleur" id="portes_garage_couleur" onchange="toggleFormLogic()">
                            <option value="">-- Choisir --</option>
                            <option value="Blanc (NC)">Blanc (NC)</option>
                            <option value="Brun commerciale (NC)">Brun commerciale (NC)</option>
                            <option value="Charbon (NC)">Charbon (NC)</option>
                            <option value="Chêne foncé (NC)">Chêne foncé (NC)</option>
                            <option value="Kaki (NC)">Kaki (NC)</option>
                            <option value="Noir (NC)">Noir (NC)</option>
                            <option value="Sablon (NC)">Sablon (NC)</option>
                            <option value="Autre">Autre</option>
                        </select>
                        <div class="hidden-field" id="div_portes_garage_couleur_autre">
                            <label>Spécifiez la couleur :</label>
                            <input type="text" name="portes_garage_couleur_autre" placeholder="Ex: Couleur personnalisée">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div class="section-title"><i class="fa-solid fa-check-circle"></i> 7. Informations Supplémentaires</div>
                
                <label>Si vous avez d'autres requêtes, informez-nous ici</label>
                <textarea name="commentaires" rows="5" placeholder="Avez-vous d'autres détails à nous communiquer ? Besoins spécifiques ? Questions ?"></textarea>

                <div style="margin-top: 20px;">
                    <label>Joindre un fichier (Plan, croquis, photo)</label>
                    <input type="file" name="fichiers_joints" style="background:white; border:none; padding-left:0;">
                    <small>Formats acceptés: PDF, JPG, PNG, DWG (Max 10 MB)</small>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                ENVOYER LA DEMANDE <i class="fa-solid fa-paper-plane"></i>
            </button>

        </form>
    </div>

    <script>
    function toggleFormLogic() {
        // 1. Modèle Autre
        var modele = document.getElementById('modele').value;
        document.getElementById('div_autre_modele').style.display = (modele === 'Autre') ? 'block' : 'none';

        // Ajuster la pente de toit selon le modèle
        var penteSelect = document.getElementById('pente_toit');
        penteSelect.innerHTML = '';
        
        if (modele === 'Matawees (1 versant)' || modele === 'Valin $$ (1 versant)') {
            // Pour Matawees et Valin: 0/12 à 4/12
            penteSelect.innerHTML = `
                <option value="0/12">0/12</option>
                <option value="1/12">1/12</option>
                <option value="2/12">2/12</option>
                <option value="3/12">3/12</option>
                <option value="4/12">4/12</option>
            `;
        } else {
            // Pour les autres: 3/12 à 12/12
            penteSelect.innerHTML = `
                <option value="3/12">3/12</option>
                <option value="4/12">4/12 (Standard)</option>
                <option value="5/12">5/12</option>
                <option value="6/12">6/12</option>
                <option value="8/12">8/12</option>
                <option value="10/12">10/12</option>
                <option value="12/12">12/12</option>
                <option value="Monopente">Monopente</option>
                <option value="Autre">Autre</option>
            `;
        }

        // 2. Hauteur mur Autre
        var hauteurMur = document.getElementById('hauteur_mur').value;
        if (document.getElementById('div_hauteur_mur_autre')) {
            document.getElementById('div_hauteur_mur_autre').style.display = (hauteurMur === 'Autre') ? 'block' : 'none';
        }

        // 3. Plancher Rangement
        var fermes = document.getElementById('type_fermes').value;
        document.getElementById('div_plancher_rangement').style.display = (fermes.includes('Habitable')) ? 'block' : 'none';

        // 4. Dalle
        var dalle = document.getElementById('dalle_beton').value;
        document.getElementById('div_isolation_dalle').style.display = (dalle === 'Oui') ? 'block' : 'none';

        // 5. Isolation dalle Autre
        var isolationDalle = document.getElementById('isolation_dalle') ? document.getElementById('isolation_dalle').value : '';
        if (document.getElementById('div_isolation_dalle_autre')) {
            document.getElementById('div_isolation_dalle_autre').style.display = (isolationDalle === 'Autre') ? 'block' : 'none';
        }

        // 6. Isolation
        var iso = document.getElementById('isolation_batiment').value;
        document.getElementById('div_finition_int').style.display = (iso === 'Oui') ? 'block' : 'none';

        // 7. Finition Autre
        var finition = document.getElementById('finition_interieure') ? document.getElementById('finition_interieure').value : '';
        if (document.getElementById('div_finition_autre')) {
            document.getElementById('div_finition_autre').style.display = (finition === 'Autre') ? 'block' : 'none';
        }

        // 8. Revêtement mur Autre
        var revMur = document.getElementById('revetement_mur').value;
        document.getElementById('div_revetement_mur_autre').style.display = (revMur === 'Autre') ? 'block' : 'none';

        // 9. Revêtement toit Autre
        var revToit = document.getElementById('revetement_toit').value;
        document.getElementById('div_revetement_toit_autre').style.display = (revToit === 'Autre') ? 'block' : 'none';

        // 10. Gouttières
        var gouttiere = document.getElementById('gouttiere').value;
        document.getElementById('div_gouttiere').style.display = (gouttiere === 'Oui') ? 'block' : 'none';

        // 11. Type fenêtres Autre
        var typeFen = document.getElementById('fenetres_type') ? document.getElementById('fenetres_type').value : '';
        if (document.getElementById('div_fenetres_type_autre')) {
            document.getElementById('div_fenetres_type_autre').style.display = (typeFen === 'Autre') ? 'block' : 'none';
        }

        // 12. Couleur fenêtres Autre
        var couleurFen = document.getElementById('fenetres_couleur').value;
        document.getElementById('div_fenetres_couleur_autre').style.display = (couleurFen === 'Autre') ? 'block' : 'none';

        // 13. Modèle porte piétonne Autre
        var modelePieton = document.getElementById('portes_pieton_modele') ? document.getElementById('portes_pieton_modele').value : '';
        if (document.getElementById('div_portes_pieton_modele_autre')) {
            document.getElementById('div_portes_pieton_modele_autre').style.display = (modelePieton === 'Autre') ? 'block' : 'none';
        }

        // 14. Couleur porte garage Autre
        var couleurPorteGarage = document.getElementById('portes_garage_couleur').value;
        document.getElementById('div_portes_garage_couleur_autre').style.display = (couleurPorteGarage === 'Autre') ? 'block' : 'none';
    }

    // Lancer au démarrage
    window.addEventListener('DOMContentLoaded', toggleFormLogic);
    </script>

</body>
</html>
