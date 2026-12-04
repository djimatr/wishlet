<?php
// index.php — front controller. All routes live in app/routes.php.

require_once __DIR__ . '/db.php';

// Cookie flags must be set before the session starts, or PHP sends a bare cookie
// and the browser picks the security level for us. HttpOnly keeps XSS from reading
// the session; Lax stops cross-site POSTs from carrying it; Secure only when the
// request is already HTTPS so local HTTP dev still works.
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();
require_once __DIR__ . '/app/middleware.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/mailer.php';
require_once __DIR__ . '/app/share.php';
require_once __DIR__ . '/app/family.php';
require_once __DIR__ . '/app/santa.php';

// 1. Subdirectory installs (e.g. /wishlet/) and request path
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
if ($scriptDir === '/' || $scriptDir === '.') {
    $scriptDir = '';
}

if ($scriptDir !== '' && strpos($requestUri, $scriptDir) === 0) {
    $requestUri = substr($requestUri, strlen($scriptDir));
}

$path = rtrim($requestUri, '/');
if ($path === '') {
    $path = '/';
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 2. First pattern match in the registry wins
$allowedMethods = [];
$matched        = null;

foreach (routes() as $name => [$methods, $pattern, $handler, $auth]) {
    // Compile: {id} → (?P<id>\d+), {slug:regex} → (?P<slug>regex)
    $regex = preg_replace('#\{([a-zA-Z_]+):([^}]+)\}#', '(?P<$1>$2)', $pattern);
    $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>\d+)', $regex) . '$#';

    if (!preg_match($regex, $path, $m)) {
        continue;
    }
    if (!in_array($method, explode('|', $methods), true)) {
        array_push($allowedMethods, ...explode('|', $methods));
        continue;
    }
    $matched = [$name, $handler, $auth, $m];
    break;
}

// 3. 405 / 404
if ($matched === null) {
    if ($allowedMethods) {
        http_response_code(405);
        header('Allow: ' . implode(', ', array_unique($allowedMethods)));
        exit;
    }
    http_response_code(404);
    require __DIR__ . '/views/404.php';
    exit;
}

// 4. Middleware, route params, hand off
[$routeName, $handler, $auth, $m] = $matched;

if ($auth === 'user') {
    requireAuth();
} elseif ($auth === 'guest') {
    requireGuest();
}

$routeParams = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

require __DIR__ . '/' . $handler;