<?php
// get_disponibilites.php - Renvoie les heures disponibles pour prise_rdv.php
require 'db.php';

header('Content-Type: application/json');

$date = $_GET['date'] ?? '';
$conseiller = $_GET['conseiller'] ?? '';

if (!$date || !$conseiller) {
    echo json_encode([]);
    exit;
}

// 1. Définir les heures de travail (8h à 17h)
$all_slots = [
    '08:00', '09:00', '10:00', '11:00', 
    '13:00', '14:00', '15:00', '16:00'
];

try {
    // 2. Récupérer les rendez-vous existants pour cette date et ce conseiller
    // Note: On ne prend que les statuts actifs (pas les annulés)
    $stmt = $pdo->prepare("
        SELECT heure_rencontre 
        FROM rendez_vous 
        WHERE date_rencontre = ? 
        AND rdv_avec = ? 
        AND statut != 'Annulé par le client'
    ");
    $stmt->execute([$date, $conseiller]);
    $booked_slots = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Formater les heures récupérées (ex: 09:00:00 -> 09:00)
    $booked_slots = array_map(function($time) {
        return substr($time, 0, 5);
    }, $booked_slots);

    // 3. Construire la liste finale
    $final_slots = [];
    foreach ($all_slots as $slot) {
        $disabled = in_array($slot, $booked_slots);
        $final_slots[] = [
            'time' => $slot,
            'disabled' => $disabled
        ];
    }

    echo json_encode($final_slots);

} catch (Exception $e) {
    // En cas d'erreur SQL, on renvoie tableau vide
    echo json_encode([]);
}
?>