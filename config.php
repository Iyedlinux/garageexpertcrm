<?php
// config.php
return [
    'clientId'                => '3df737f9-716f-4623-8ccc-c4fa68cf2e9b',    
    'clientSecret'            => 'j-S8Q~dSzDjaN6a4ix5OPPvBgrdUPbgroLINOb~M',
    'redirectUri'             => 'https://crm.garages.expert/callback.php', // Adapte selon ton serveur
    'tenant'                  => 'common', // Ou ton Tenant ID spécifique
    'urlAuthorize'            => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
    'urlAccessToken'          => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
    'urlResourceOwnerDetails' => 'https://graph.microsoft.com/v1.0/me'
];
?>