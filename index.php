<?php
session_start();
require 'vendor/autoload.php'; // Charge la librairie installée via Composer

// Si déjà connecté, on envoie au dashboard
if (isset($_SESSION['user_email'])) {
    header('Location: dashboard.php');
    exit;
}

$config = require('config.php');

// Initialisation du provider OAuth
$provider = new TheNetworg\OAuth2\Client\Provider\Azure([
    'clientId'          => $config['clientId'],
    'clientSecret'      => $config['clientSecret'],
    'redirectUri'       => $config['redirectUri'],
    'tenant'            => 'common',
    'defaultEndPointVersion' => '2.0'
]);

// Génération de l'URL de connexion
$authUrl = $provider->getAuthorizationUrl(['scope' => ['openid', 'profile', 'email', 'User.Read']]);
$_SESSION['oauth2state'] = $provider->getState();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garage Expert - Connexion</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="logo-area">
            <i class="fa-solid fa-wrench"></i>
        </div>
        <h1>Garage Expert</h1>
        <p class="subtitle">Portail de gestion interne</p>
        
        <a href="<?php echo $authUrl; ?>" class="btn-microsoft">
            <i class="fab fa-microsoft" style="margin-right: 10px;"></i> Connexion Office 365
        </a>
    </div>
</body>
</html>