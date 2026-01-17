<?php
// db.php - Connexion à la base de données

// Remplacer les valeurs ci-dessous par tes vraies infos Hostinger
$host = 'localhost';
$dbname = 'u122457289_crmofficiel';  // Ex: u122457289_garage_db
$username = 'u122457289_crmofficiel';      // Ex: u122457289_admin
$password = 'Horloge2024$';     // Le mot de passe que tu as créé pour cet utilisateur MySQL

try {
    // Création de la connexion PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Configuration des erreurs pour qu'elles s'affichent si problème
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // En cas d'erreur, on arrête tout et on affiche le message
    die("Erreur critique de connexion à la base de données : " . $e->getMessage());
}
?>