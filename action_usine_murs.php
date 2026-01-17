<?php
session_start();
require 'db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_email'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}
try {
    $action = $_POST['action'] ?? 'save';
    if ($action === 'delete') {
        $id = $_POST['id'] ?? null;
        if (!$id) throw new Exception('ID manquant');
        $stmt = $pdo->prepare("DELETE FROM usine_murs WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true]);
    } else {
        $id = $_POST['id'] ?? null;
        $nom = $_POST['nom_projet'] ?? '';
        $client = $_POST['client_nom'] ?? null;
        $status = $_POST['status'] ?? 'Pas traité';
        $contrat = $_POST['contrat'] ?? 'En attente';
        $plans = $_POST['plans'] ?? 'En attente';
        $permis = $_POST['permis'] ?? 'En attente';
        $hold = isset($_POST['hold']) ? 1 : 0;
        $prevu = $_POST['prevu_le'] ?: null;
        $termine = $_POST['termine_le'] ?: null;
        $notes = $_POST['notes'] ?? null;
        $priorite = $_POST['priorite'] ?? 'Normale';
        $cout_estime = $_POST['cout_estime'] ?: null;
        
        if (empty($nom)) throw new Exception('Nom requis');
        
        if ($id) {
            $stmt = $pdo->prepare("UPDATE usine_murs SET nom_projet=?, client_nom=?, status=?, contrat=?, plans=?, permis=?, hold=?, prevu_le=?, termine_le=?, notes=?, priorite=?, cout_estime=? WHERE id=?");
            $stmt->execute([$nom, $client, $status, $contrat, $plans, $permis, $hold, $prevu, $termine, $notes, $priorite, $cout_estime, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO usine_murs (nom_projet, client_nom, status, contrat, plans, permis, hold, prevu_le, termine_le, notes, priorite, cout_estime) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$nom, $client, $status, $contrat, $plans, $permis, $hold, $prevu, $termine, $notes, $priorite, $cout_estime]);
        }
        echo json_encode(['success' => true]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
