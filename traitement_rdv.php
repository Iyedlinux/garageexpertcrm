<?php
// traitement_rdv.php
require 'db.php';
require 'mailer_engine.php'; // Charge le moteur d'envoi d'emails

header('Content-Type: application/json');

try {
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception("Méthode non autorisée");
    }

    // 1. Récupération des données
    $nom = $_POST['nom_client'] ?? '';
    $email = $_POST['email'] ?? '';
    $tel = $_POST['telephone'] ?? '';
    $date = $_POST['date_rencontre'] ?? '';
    $heure = $_POST['heure_rencontre'] ?? '';
    $type = $_POST['type_rencontre'] ?? '';
    $conseiller = $_POST['rdv_avec'] ?? '';
    $adresse = $_POST['adresse'] ?? '';
    $no_soum = $_POST['no_soumission'] ?? '';

    // Validation de base
    if (empty($nom) || empty($email) || empty($date) || empty($heure)) {
        throw new Exception("Veuillez remplir tous les champs obligatoires.");
    }

    // 2. Définition des liens de rencontre virtuels
    $liens_rdv = [
        'Yves Laprise' => 'https://bit.ly/RDV-Yves',
        'Emanuelle Lambert' => 'https://bit.ly/RDV-Emanuelle',
        'Katherine Descarreaux' => 'https://bit.ly/RDV-Katherine'
    ];
    $lien_meet = isset($liens_rdv[$conseiller]) ? $liens_rdv[$conseiller] : '';

    // 3. Insertion dans la base de données
    $stmt = $pdo->prepare("
        INSERT INTO rendez_vous (
            nom_client, email, telephone, date_rencontre, heure_rencontre, 
            type_rencontre, rdv_avec, adresse, no_soumission, lien_rdv, statut
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'À faire')
    ");

    $stmt->execute([
        $nom, $email, $tel, $date, $heure, 
        $type, $conseiller, $adresse, $no_soum, $lien_meet
    ]);

    $id = $pdo->lastInsertId();

    // 4. Envoi de l'email au CLIENT
    $sujetClient = "Confirmation de rendez-vous - Garage Expert";
    $msgClient = "
    <div style='font-family: Arial, sans-serif; color: #333;'>
        <h2 style='color: #D32F2F;'>Rendez-vous Confirmé</h2>
        <p>Bonjour <strong>$nom</strong>,</p>
        <p>Votre rendez-vous avec l'équipe Garage Expert est bien confirmé.</p>
        <hr>
        <p><strong>Détails :</strong></p>
        <ul>
            <li><strong>Date :</strong> $date</li>
            <li><strong>Heure :</strong> $heure</li>
            <li><strong>Avec :</strong> $conseiller</li>
            <li><strong>Type :</strong> $type</li>
        </ul>
        " . ($type == 'virtuel' ? "<p style='background:#f4f4f4; padding:10px; border-left:4px solid #D32F2F;'><strong>Lien pour se connecter :</strong> <a href='$lien_meet'>$lien_meet</a></p>" : "") . "
        <p>Merci et à bientôt !</p>
    </div>";

    // Envoi de l'email à l'ADMIN
    $sujetAdmin = "NOUVEAU RDV : $nom ($date)";
    $msgAdmin = "
    <h3>Nouveau Rendez-vous Client</h3>
    <ul>
        <li>Client : $nom</li>
        <li>Tel : $tel</li>
        <li>Date : $date à $heure</li>
        <li>Conseiller : $conseiller</li>
    </ul>";

    // Utilisation de la fonction sendMailSMTP de mailer_engine.php
    if (function_exists('sendMailSMTP')) {
        sendMailSMTP($email, $sujetClient, $msgClient); // Client
        sendMailSMTP('info@garageexpert.ca', $sujetAdmin, $msgAdmin); // Admin (mettre votre email)
    }

    // 5. Retour succès
    echo json_encode(['success' => true, 'rdv_id' => $id]);

} catch (Exception $e) {
    // Retour erreur
    http_response_code(500); // Erreur serveur
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>