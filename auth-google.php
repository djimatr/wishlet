<?php

declare(strict_types=1);

require __DIR__ . '/google-provider.php';

$provider = getGoogleProvider();

$authUrl = $provider->getAuthorizationUrl([
    'scope' => ['openid', 'email', 'profile'],
]);

$_SESSION['oauth2_google_state'] = $provider->getState();
error_log('Start session_id: ' . session_id() . ' | state: ' . ($_SESSION['oauth2_google_state'] ?? ''));

header('Location: ' . $authUrl, true, 302);
exit;