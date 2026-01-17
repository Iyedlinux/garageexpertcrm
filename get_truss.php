<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_email'])) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM soumissions_truss WHERE id = ?");
    $stmt->execute([$id]);
    $soumission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($soumission) {
        echo json_encode($soumission);
    } else {
        echo json_encode(['error' => 'Soumission non trouvée']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
