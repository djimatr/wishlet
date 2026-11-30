<?php
// index.php (Front Controller)
require_once 'db.php';
session_start();
require_once 'app/middleware.php';

// 1. Automatically handle subdirectory paths (e.g., /wishlet/)
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') ? '' : rtrim($scriptDir, '/');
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

// 1. Handle dynamic /wishlist-items/{id} BEFORE switch ($path)
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (preg_match('#^/wishlist-items/(\d+)$#', $path, $matches)) {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit;
    }

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        exit;
    }

    $itemId = (int) $matches[1];
    $userId = (int) $_SESSION['user_id'];

    $delStmt = $pdo->prepare('DELETE FROM wishlist_items WHERE id = ? AND user_id = ?');
    $delStmt->execute([$itemId, $userId]);

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
    $countStmt->execute([$userId]);
    $wishlistCount = (int) $countStmt->fetchColumn();

    if ($wishlistCount === 0) {
        echo '<ul id="wishlist-items" hx-swap-oob="true" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">'
           . '<li id="wishlist-empty-state" class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">No custom items added yet. Use the form or bookmarklet above!</li>'
           . '</ul>';
    }

    echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">' . $wishlistCount . '</span>';
    exit;
}

// 2. Route the request
switch ($path) {
    case '/':
    case '/index':
    case '/dashboard':
        requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $userName = $_SESSION['first_name'] ?? 'Friend';

        // Bookmarklet data
        $incomingUrl = $_GET['url'] ?? '';
        $rawTitle = $_GET['title'] ?? '';
        $incomingName = '';
        if (!empty($rawTitle)) {
            $clean = preg_replace('/^Amazon\.[a-z\.]+:\s*/i', '', html_entity_decode($rawTitle));
            $incomingName = trim(explode(':', $clean)[0]);
        }

        // Default to Unassigned Items on initial page load
        $selectedWishletId = null;
        $isUnassignedFilter = true;
        $showUnassignedCard = true;

        $stmtItems = $pdo->prepare(
            'SELECT id, user_id, wishlet_id, item_name, product_url
             FROM wishlist_items
             WHERE user_id = ? AND wishlet_id IS NULL
             ORDER BY id DESC'
        );
        $stmtItems->execute([$userId]);
        $wishlistItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        $wishlistCount = count($wishlistItems);

        // Fetch user's wishlet groups for the inline assign dropdown (and group cards)
        $stmtWishlets = $pdo->prepare(
            'SELECT id, name, event_type, event_date
             FROM wishlets
             WHERE user_id = ?
             ORDER BY id DESC'
        );
        $stmtWishlets->execute([$userId]);
        $userWishlets = $stmtWishlets->fetchAll(PDO::FETCH_ASSOC);

        // Fetch event types for the New Wishlet Group dropdown
        $stmtEventTypes = $pdo->prepare(
            'SELECT id, slug, label
            FROM event_types
            ORDER BY (slug = "general") DESC, id ASC'
        );
        $stmtEventTypes->execute();
        $eventTypes = $stmtEventTypes->fetchAll(PDO::FETCH_ASSOC);

        // Fetch products
        $stmtProducts = $pdo->prepare("
            SELECT p.id, p.name, p.description, p.price, 
                   (SELECT 1 FROM wishlist w WHERE w.product_id = p.id AND w.user_id = ?) AS is_in_wishlist
            FROM products p
        ");
        $stmtProducts->execute([$userId]);
        $products = $stmtProducts->fetchAll();

        // Target URL for bookmarklet
        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
        $targetUrl = $baseUrl . $scriptDir . '/index';

        require 'views/home.php';
        break;

    
        $userName = $_SESSION['first_name'] ?? 'Friend';
        $wishlistCount = 0;
        if (isset($_SESSION['user_id'], $pdo)) {
            $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
            $stmtCount->execute([(int) $_SESSION['user_id']]);
            $wishlistCount = (int) $stmtCount->fetchColumn();
        }
        require 'views/test-nav.php';
        exit;

    case '/wishlist-items/{id}':
        if (preg_match('#^/wishlist-items/(\d+)$#', $route, $matches)) {
            if ($method !== 'DELETE') {
                http_response_code(405);
                header('Allow: DELETE');
                exit;
            }

            if (empty($_SESSION['user_id'])) {
                http_response_code(401);
                exit;
            }

            $itemId = (int) $matches[1];
            $userId = (int) $_SESSION['user_id'];

            $delStmt = $pdo->prepare('DELETE FROM wishlist_items WHERE id = ? AND user_id = ?');
            $delStmt->execute([$itemId, $userId]);

            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
            $countStmt->execute([$userId]);
            $wishlistCount = (int) $countStmt->fetchColumn();

            if ($wishlistCount === 0) {
                echo '<ul id="wishlist-items" hx-swap-oob="true" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">'
                   . '<li id="wishlist-empty-state" class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">No custom items added yet. Use the form or bookmarklet above!</li>'
                   . '</ul>';
            }

            echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">' . $wishlistCount . '</span>';
            exit;
        }
        break;

    case '/wishlist-items-partial':
        if ($method !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            exit;
        }

        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            exit;
        }

        $userId = (int) $_SESSION['user_id'];
        $rawWishletId = trim((string) ($_GET['wishlet_id'] ?? ''));
        $selectedWishletId = null;
        $isUnassignedFilter = false;
        $wishlistItems = [];

        if ($rawWishletId === '' || strtolower($rawWishletId) === 'unassigned') {
            $isUnassignedFilter = true;
            $stmt = $pdo->prepare(
                'SELECT id, item_name, product_url
                 FROM wishlist_items
                 WHERE user_id = ? AND wishlet_id IS NULL
                 ORDER BY id DESC'
            );
            $stmt->execute([$userId]);
            $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif (ctype_digit($rawWishletId) && (int) $rawWishletId > 0) {
            $candidateId = (int) $rawWishletId;
            $checkStmt = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
            $checkStmt->execute([$candidateId, $userId]);
            $ownedId = $checkStmt->fetchColumn();
            if ($ownedId !== false) {
                $selectedWishletId = (int) $ownedId;
                $stmt = $pdo->prepare(
                    'SELECT wi.id, wi.item_name, wi.product_url
                     FROM wishlist_items wi
                     INNER JOIN wishlets w ON w.id = wi.wishlet_id
                     WHERE wi.user_id = ? AND w.user_id = ? AND wi.wishlet_id = ?
                     ORDER BY wi.id DESC'
                );
                $stmt->execute([$userId, $userId, $selectedWishletId]);
                $wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        $wishlistCount = count($wishlistItems);

        echo '<ul id="wishlist-items" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">';
        require __DIR__ . '/views/partials/home_wishlist_items.php';
        echo '</ul>';
        echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">' . (int) $wishlistCount . '</span>';
        exit;

    case '/wishlist':
        requireAuth();
        $userId = $_SESSION['user_id'];
        $userName = $_SESSION['first_name'] ?? 'Friend';

        // 1. Fetch total count for navbar badge
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?");
        $stmtCount->execute([$userId]);
        $wishlistCount = $stmtCount->fetchColumn();

        // 2. Fetch custom user wishlist items
        $stmtCustom = $pdo->prepare("SELECT * FROM wishlist_items WHERE user_id = ? ORDER BY created_at DESC");
        $stmtCustom->execute([$userId]);
        $customItems = $stmtCustom->fetchAll();

        // 3. Fetch catalog products that are currently in this user's wishlist
        $stmtCatalog = $pdo->prepare("
            SELECT p.* FROM products p
            JOIN wishlist w ON w.product_id = p.id
            WHERE w.user_id = ?
        ");
        $stmtCatalog->execute([$userId]);
        $catalogItems = $stmtCatalog->fetchAll();

        require 'views/wishlist.php';
        break;
    
    
        case '/wishlets':
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }

        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            echo '<p class="text-sm text-red-600">Not logged in.</p>';
            exit;
        }

        if (!isset($pdo)) {
            // Load whatever file creates $pdo in your app if it isn't already in scope
            require_once __DIR__ . '/config/db.php';
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $userId = (int) $_SESSION['user_id'];
        $name = trim((string) ($_POST['name'] ?? ''));
        $eventType = trim((string) ($_POST['event_type'] ?? 'general'));
        $eventDateRaw = trim((string) ($_POST['event_date'] ?? ''));

        $allowedTypes = ['general', 'birthday', 'christmas', 'wedding', 'secret_santa'];
        if (!in_array($eventType, $allowedTypes, true)) {
            $eventType = 'general';
        }

        if ($name === '') {
            http_response_code(422);
            echo '<p class="text-sm text-red-600">Please enter a wishlet name.</p>';
            exit;
        }

        $eventDate = null;
        if ($eventDateRaw !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $eventDateRaw);
            if ($dt && $dt->format('Y-m-d') === $eventDateRaw) {
                $eventDate = $eventDateRaw;
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO wishlets (user_id, name, event_type, event_date) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, mb_substr($name, 0, 120), $eventType, $eventDate]);


       $wishletsStmt = $pdo->prepare(
            'SELECT
                w.id,
                w.name,
                w.event_type_id,
                w.event_date,
                et.slug AS event_type_slug,
                et.label AS event_type_label
             FROM wishlets w
             LEFT JOIN event_types et ON et.id = w.event_type_id
             WHERE w.user_id = ?
             ORDER BY w.name ASC, w.id DESC'
        );
        $wishletsStmt->execute([$userId]);
        $userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($_SERVER['HTTP_HX_REQUEST'])) {
            require __DIR__ . '/views/partials/wishlet_list.php';
            exit;
        }

        header('Location: ' . (function_exists('appBasePath') ? appBasePath() : '') . '/wishlist');
        exit;

    //wishlist/{gid}    
    case (bool) preg_match('#^/wishlist/(\d+)$#', $path, $matches):
        requireAuth();

        $wishletId = (int) $matches[1];
        $userId    = (int) $_SESSION['user_id'];
        $base      = $scriptDir ?? (function_exists('appBasePath') ? appBasePath() : '');

        // Fetch the group — ownership enforced by the WHERE clause
        $stmtWishlet = $pdo->prepare(
            'SELECT w.id, w.name, w.event_type, w.event_date, w.created_at,
                    et.label AS event_type_label
            FROM wishlets w
            LEFT JOIN event_types et ON et.slug = w.event_type
            WHERE w.id = ? AND w.user_id = ?
            LIMIT 1'
        );
        $stmtWishlet->execute([$wishletId, $userId]);
        $wishlet = $stmtWishlet->fetch(PDO::FETCH_ASSOC);

        if (!$wishlet) {
            http_response_code(404);
            require 'views/404.php';
            break;
        }

        // All items in this group, newest first
        $stmtItems = $pdo->prepare(
            'SELECT id, item_name, product_url, image_url, price, created_at
            FROM wishlist_items
            WHERE user_id = ? AND wishlet_id = ?
            ORDER BY id DESC'
        );
        $stmtItems->execute([$userId, $wishletId]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        // All the caller's groups — needed by the assign dropdown in the edit form
        $wishletsStmt = $pdo->prepare('SELECT id, name FROM wishlets WHERE user_id = ? ORDER BY name ASC');
        $wishletsStmt->execute([$userId]);
        $wishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Nav badge
        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
        $stmtCount->execute([$userId]);
        $wishlistCount = (int) $stmtCount->fetchColumn();
        $userName      = $_SESSION['first_name'] ?? 'Friend';

        require __DIR__ . '/views/wishlet_view.php';
    break;

    //wishlist-items/{id}/update
    case (bool) preg_match('#^/wishlist-items/(\d+)/update$#', $path, $matches):
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            exit;
        }

        $itemId = (int) $matches[1];
        $userId = (int) $_SESSION['user_id'];
        $base   = $scriptDir ?? (function_exists('appBasePath') ? appBasePath() : '');

        $name   = trim((string) ($_POST['item_name'] ?? ''));
        $price  = trim((string) ($_POST['price'] ?? ''));
        $rawGid = trim((string) ($_POST['wishlet_id'] ?? ''));
        $newGid = null;   // NULL = back to the Unassigned inbox

        if ($name === '') {
            http_response_code(422);
            exit('Item name cannot be empty.');
        }

        // Item must exist and belong to the caller
        $check = $pdo->prepare('SELECT wishlet_id FROM wishlist_items WHERE id = ? AND user_id = ? LIMIT 1');
        $check->execute([$itemId, $userId]);
        if ($check->fetchColumn() === false) {
            http_response_code(404);
            require 'views/404.php';
            break;
        }

        // Target group (if given) must belong to the caller too
        if ($rawGid !== '' && ctype_digit($rawGid) && (int) $rawGid > 0) {
            $own = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
            $own->execute([(int) $rawGid, $userId]);
            if ($own->fetchColumn() === false) {
                http_response_code(403);
                exit;
            }
            $newGid = (int) $rawGid;
        }

        $upd = $pdo->prepare(
            'UPDATE wishlist_items SET item_name = ?, price = ?, wishlet_id = ? WHERE id = ? AND user_id = ?'
        );
        $upd->execute([
            mb_substr($name, 0, 200),
            $price !== '' ? $price : null,
            $newGid,
            $itemId,
            $userId,
        ]);

        // Return to the group page they came from (fallback: dashboard)
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if (preg_match('#/wishlist/(\d+)(?:[?#]|$)#', $referer, $m)) {
            header('Location: ' . $base . '/wishlist/' . $m[1]);
        } else {
            header('Location: ' . $base . '/');
        }
        exit;
    
    case '/quick-save':
        requireAuth();
        require 'app/quick_save.php';
        break;

    case '/unassigned':
        if ($method !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            exit;
        }

        requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $userName = $_SESSION['first_name'] ?? 'Friend';
        $base = $scriptDir ?? (function_exists('appBasePath') ? appBasePath() : '');

        $itemsStmt = $pdo->prepare(
            'SELECT id, item_name, product_url
             FROM wishlist_items
             WHERE user_id = ? AND (wishlet_id IS NULL OR wishlet_id = 0)
             ORDER BY id DESC'
        );
        $itemsStmt->execute([$userId]);
        $wishlistItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $wishletsStmt = $pdo->prepare(
            'SELECT id, name, event_type, event_date
             FROM wishlets
             WHERE user_id = ?
             ORDER BY name ASC'
        );
        $wishletsStmt->execute([$userId]);
        $userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

        require 'views/unassigned.php';
        break;

    case (bool) preg_match('#^/wishlist/(\d+)$#', $path, $matches):
        requireAuth();

        $wishletId = (int) $matches[1];
        $userId    = (int) $_SESSION['user_id'];
        $base      = $scriptDir ?? (function_exists('appBasePath') ? appBasePath() : '');

        // Fetch the group — ownership is enforced by the WHERE clause
        $stmtWishlet = $pdo->prepare(
            'SELECT w.id, w.name, w.event_type, w.event_date, w.created_at,
                    et.label AS event_type_label
            FROM wishlets w
            LEFT JOIN event_types et ON et.slug = w.event_type
            WHERE w.id = ? AND w.user_id = ?
            LIMIT 1'
        );
        $stmtWishlet->execute([$wishletId, $userId]);
        $wishlet = $stmtWishlet->fetch(PDO::FETCH_ASSOC);

        if (!$wishlet) {
            http_response_code(404);
            require 'views/404.php';
            break;
        }

        // All items in this group, newest first
        $stmtItems = $pdo->prepare(
            'SELECT id, item_name, product_url, image_url, price, created_at
            FROM wishlist_items
            WHERE user_id = ? AND wishlet_id = ?
            ORDER BY id DESC'
        );
        $stmtItems->execute([$userId, $wishletId]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        // Nav badge count
        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
        $stmtCount->execute([$userId]);
        $wishlistCount = (int) $stmtCount->fetchColumn();
        $userName      = $_SESSION['first_name'] ?? 'Friend';

        require __DIR__ . '/views/wishlet_view.php';
        break;

        case (bool) preg_match('#^/wishlist-items/(\d+)/update$#', $path, $matches):
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            exit;
        }

        $itemId = (int) $matches[1];
        $userId = (int) $_SESSION['user_id'];
        $base   = $scriptDir ?? (function_exists('appBasePath') ? appBasePath() : '');

        $name   = trim((string) ($_POST['item_name'] ?? ''));
        $price  = trim((string) ($_POST['price'] ?? ''));
        $rawGid = trim((string) ($_POST['wishlet_id'] ?? ''));
        $newGid = null;   // NULL = Unassigned inbox

        if ($name === '') {
            http_response_code(422);
            exit('Item name cannot be empty.');
        }

        // Item must exist and belong to the caller
        $check = $pdo->prepare('SELECT wishlet_id FROM wishlist_items WHERE id = ? AND user_id = ? LIMIT 1');
        $check->execute([$itemId, $userId]);
        if ($check->fetchColumn() === false) {
            http_response_code(404);
            require 'views/404.php';
            break;
        }

        // Target group (if provided) must belong to the caller
        if ($rawGid !== '' && ctype_digit($rawGid) && (int) $rawGid > 0) {
            $own = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
            $own->execute([(int) $rawGid, $userId]);
            if ($own->fetchColumn() === false) {
                http_response_code(403);
                exit;
            }
            $newGid = (int) $rawGid;
        }

        $upd = $pdo->prepare(
            'UPDATE wishlist_items SET item_name = ?, price = ?, wishlet_id = ? WHERE id = ? AND user_id = ?'
        );
        $upd->execute([
            mb_substr($name, 0, 200),
            $price !== '' ? $price : null,
            $newGid,
            $itemId,
            $userId,
        ]);

        // Return to the group page they came from (fallback: dashboard)
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if (preg_match('#/wishlist/(\d+)(?:[?#]|$)#', $referer, $m)) {
            header('Location: ' . $base . '/wishlist/' . $m[1]);
        } else {
            header('Location: ' . $base . '/');
        }
    exit;

    case (bool) preg_match('#^/wishlist-items/(\d+)/assign$#', $path, $matches):
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }

        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            exit;
        }

        $userId = (int) $_SESSION['user_id'];
        $itemId = (int) $matches[1];
        $rawTargetWishletId = trim((string) ($_POST['wishlet_id'] ?? ''));
        $base = $scriptDir ?? (function_exists('appBasePath') ? appBasePath() : '');

        if ($rawTargetWishletId !== '' && ctype_digit($rawTargetWishletId) && (int) $rawTargetWishletId > 0) {
            $targetWishletId = (int) $rawTargetWishletId;

            $wishletCheck = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
            $wishletCheck->execute([$targetWishletId, $userId]);

            if ($wishletCheck->fetchColumn() !== false) {
                $updateStmt = $pdo->prepare(
                    'UPDATE wishlist_items SET wishlet_id = ? WHERE id = ? AND user_id = ?'
                );
                $updateStmt->execute([$targetWishletId, $itemId, $userId]);
            }
        }

        // If triggered from /unassigned, redirect back to /unassigned
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if (strpos($referer, '/unassigned') !== false) {
            header('Location: ' . $base . '/unassigned');
            exit;
        }

        // Otherwise return updated #wishlist-items partial for the home dashboard
        $isUnassignedFilter = true;
        $selectedWishletId = null;

        $itemsStmt = $pdo->prepare(
            'SELECT id, item_name, product_url
             FROM wishlist_items
             WHERE user_id = ? AND (wishlet_id IS NULL OR wishlet_id = 0)
             ORDER BY id DESC'
        );
        $itemsStmt->execute([$userId]);
        $wishlistItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        $wishlistCount = count($wishlistItems);

        $wishletsStmt = $pdo->prepare('SELECT id, name FROM wishlets WHERE user_id = ? ORDER BY name ASC');
        $wishletsStmt->execute([$userId]);
        $userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

        echo '<ul id="wishlist-items" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">';
        require __DIR__ . '/views/partials/home_wishlist_items.php';
        echo '</ul>';
        echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">' . (int) $wishlistCount . '</span>';
        exit;

    
    case '/add-item':
        requireAuth();
        require 'app/add-item.php';
        break;

    case '/login':
        requireGuest();
        require 'views/login.php';
        break;

    case '/register':
        requireGuest();
        require 'views/register.php';
        break;

    case '/logout':
        session_destroy();
        header('Location: ' . $scriptDir . '/login');
        exit;

    //adding a new case for assigning wishlist items to wishlets
    case (bool) preg_match('#^/wishlist-items/(\d+)/assign$#', $path, $matches):
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }

        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            exit;
        }

        $userId = (int) $_SESSION['user_id'];
        $itemId = (int) $matches[1];
        $rawTargetWishletId = trim((string) ($_POST['wishlet_id'] ?? ''));

        if ($rawTargetWishletId === '' || !ctype_digit($rawTargetWishletId) || (int) $rawTargetWishletId <= 0) {
            http_response_code(422);
            exit;
        }

        $targetWishletId = (int) $rawTargetWishletId;

        // Verify the target wishlet belongs to the logged-in user
        $wishletCheck = $pdo->prepare('SELECT id FROM wishlets WHERE id = ? AND user_id = ? LIMIT 1');
        $wishletCheck->execute([$targetWishletId, $userId]);
        if ($wishletCheck->fetchColumn() === false) {
            http_response_code(403);
            exit;
        }

        // Update the item only if owned by the logged-in user
        $updateStmt = $pdo->prepare(
            'UPDATE wishlist_items SET wishlet_id = ? WHERE id = ? AND user_id = ?'
        );
        $updateStmt->execute([$targetWishletId, $itemId, $userId]);

        // Re-fetch remaining unassigned items and user wishlets for the refreshed inbox view
        $isUnassignedFilter = true;
        $selectedWishletId = null;

        $itemsStmt = $pdo->prepare(
            'SELECT id, item_name, product_url
             FROM wishlist_items
             WHERE user_id = ? AND (wishlet_id IS NULL OR wishlet_id = 0)
             ORDER BY id DESC'
        );
        $itemsStmt->execute([$userId]);
        $wishlistItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        $wishlistCount = count($wishlistItems);

        $wishletsStmt = $pdo->prepare('SELECT id, name FROM wishlets WHERE user_id = ? ORDER BY name ASC');
        $wishletsStmt->execute([$userId]);
        $userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

        echo '<ul id="wishlist-items" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">';
        require __DIR__ . '/views/partials/home_wishlist_items.php';
        echo '</ul>';
        echo '<span id="wishlist-count" hx-swap-oob="true" class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">' . (int) $wishlistCount . '</span>';
        exit;
    
    case '/test-nav':
        $userName = $_SESSION['first_name'] ?? 'Friend';
        $wishlistCount = 0;
        if (isset($_SESSION['user_id'], $pdo)) {
            $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM wishlist_items WHERE user_id = ?');
            $stmtCount->execute([(int) $_SESSION['user_id']]);
            $wishlistCount = (int) $stmtCount->fetchColumn();
        }
        require 'views/test-nav.php';
        exit;
    
    default:
        http_response_code(404);
        require 'views/404.php';
        break;
}