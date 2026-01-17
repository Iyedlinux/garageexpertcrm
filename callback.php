<?php
// -------------------------------------------------------------------
// MODE DÉBOGAGE
// -------------------------------------------------------------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// 1. Vérifications de base
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    die("Erreur: Dossier vendor introuvable. Lancez 'composer install'.");
}
require __DIR__ . '/vendor/autoload.php';
$config = require(__DIR__ . '/config.php');

// 2. Initialisation Azure
try {
    $provider = new TheNetworg\OAuth2\Client\Provider\Azure([
        'clientId'          => $config['clientId'],
        'clientSecret'      => $config['clientSecret'],
        'redirectUri'       => $config['redirectUri'],
        'tenant'            => $config['tenant'],
        'defaultEndPointVersion' => '2.0'
    ]);
} catch (Exception $e) {
    die("Erreur config: " . $e->getMessage());
}

// 3. Traitement du retour
if (isset($_GET['code'])) {

    // Vérification State (Anti-CSRF)
    if (empty($_GET['state']) || (isset($_SESSION['oauth2state']) && $_GET['state'] !== $_SESSION['oauth2state'])) {
        if (isset($_SESSION['oauth2state'])) unset($_SESSION['oauth2state']);
        die("Erreur de session (State). Réessayez.");
    }

    try {
        // Échange code -> token
        $token = $provider->getAccessToken('authorization_code', [
            'code' => $_GET['code'],
            'scope' => ['openid', 'profile', 'email', 'User.Read']
        ]);

        // Récupération user
        $user = $provider->getResourceOwner($token);
        
        // --- CORRECTION ICI (On utilise toArray au lieu de getClaim) ---
        $userData = $user->toArray();

        // On cherche l'email dans plusieurs champs possibles (email, mail, ou upn)
        $email = null;
        if (isset($userData['email'])) {
            $email = $userData['email'];
        } elseif (isset($userData['mail'])) {
            $email = $userData['mail'];
        } elseif (isset($userData['upn'])) {
            $email = $userData['upn'];
        }
        
        // On récupère le nom
        $name = isset($userData['name']) ? $userData['name'] : (isset($userData['displayName']) ? $userData['displayName'] : 'Utilisateur');

        // Normalisation
        $email = strtolower($email);

        // --- VERIFICATION ---
        // Si l'email est vide, c'est qu'il y a un problème de droit Azure
        if (!$email) {
            die("Erreur: Impossible de récupérer l'email depuis Microsoft. Vérifiez les permissions de l'App (email, profile). <pre>" . print_r($userData, true) . "</pre>");
        }

        // --- ACCÈS AUTORISÉ ---
        // Pour l'instant on accepte tout le monde pour tester.
        // Plus tard, tu mettras : if ($email === 'info@garageexpert.ca') { ... }
        
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $name;

        // Redirection vers le tableau de bord
        header('Location: dashboard.php');
        exit;

    } catch (Exception $e) {
        die("Erreur système : " . $e->getMessage());
    }

} elseif (isset($_GET['error'])) {
    die("Erreur Microsoft : " . htmlspecialchars($_GET['error_description']));
} else {
    header('Location: index.php');
    exit;
}