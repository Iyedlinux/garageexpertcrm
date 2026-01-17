<?php
// get_promo_default.php - Récupère le texte promo par défaut
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['texte' => '']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT valeur FROM config WHERE cle = 'texte_promo_soumission'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && !empty($result['valeur'])) {
        echo json_encode(['texte' => $result['valeur']]);
    } else {
        echo json_encode(['texte' => '']);
    }
} catch (Exception $e) {
    echo json_encode(['texte' => '']);
}
?>