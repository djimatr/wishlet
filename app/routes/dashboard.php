<?php
// app/routes/dashboard.php — GET /

$userId   = (int) $_SESSION['user_id'];
$userName = $_SESSION['first_name'] ?? 'Friend';

// Bookmarklet prefill data (if the dashboard was opened via a save link)
$incomingUrl  = $_GET['url'] ?? '';
$rawTitle     = $_GET['title'] ?? '';
$incomingName = '';
if (!empty($rawTitle)) {
    $clean = preg_replace('/^Amazon\.[a-z\.]+:\s*/i', '', html_entity_decode($rawTitle));
    $incomingName = trim(explode(':', $clean)[0]);
}

// Default to Unassigned Items on initial page load
$selectedWishletId  = null;
$isUnassignedFilter = true;
$showUnassignedCard = true;

$stmtItems = $pdo->prepare(
    'SELECT id, user_id, wishlet_id, item_name, product_url
     FROM wishlist_items
     WHERE user_id = ? AND wishlet_id IS NULL AND deleted_at IS NULL
     ORDER BY id DESC'
);
$stmtItems->execute([$userId]);
$wishlistItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
$wishlistCount = count($wishlistItems);

// User's wishlet groups (group cards + inline assign dropdown)
$stmtWishlets = $pdo->prepare(
    'SELECT id, name, event_type, event_date
     FROM wishlets
     WHERE user_id = ? AND deleted_at IS NULL
     ORDER BY id DESC'
);
$stmtWishlets->execute([$userId]);
$userWishlets = $stmtWishlets->fetchAll(PDO::FETCH_ASSOC);

// Event types for the New Wishlet Group dropdown (General pinned first)
$stmtEventTypes = $pdo->prepare(
    'SELECT id, slug, label
     FROM event_types
     ORDER BY (slug = "general") DESC, id ASC'
);
$stmtEventTypes->execute();
$eventTypes = $stmtEventTypes->fetchAll(PDO::FETCH_ASSOC);

// Catalog products
$stmtProducts = $pdo->prepare("
    SELECT p.id, p.name, p.description, p.price,
           (SELECT 1 FROM wishlist w WHERE w.product_id = p.id AND w.user_id = ?) AS is_in_wishlist
    FROM products p
");
$stmtProducts->execute([$userId]);
$products = $stmtProducts->fetchAll();

// Target URL for the bookmarklet
$baseUrl   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . "://$_SERVER[HTTP_HOST]";
$targetUrl = $baseUrl . $scriptDir . '/index';

// Gifts this user has reserved on other people's lists (Elfster-style "your picks")
$stmtReservations = $pdo->prepare(
    'SELECT wi.id, wi.item_name, wi.price, wi.image_url, wi.claimed_at,
            w.id AS wishlet_id, w.name AS wishlet_name, w.event_date,
            (SELECT token FROM wishlet_invites i
              WHERE i.wishlet_id = w.id AND i.email IS NULL AND i.status <> ?)
              AS share_token
     FROM wishlist_items wi
     INNER JOIN wishlets w ON w.id = wi.wishlet_id
     WHERE wi.claimed_by = ?
       AND wi.deleted_at IS NULL
       AND w.deleted_at IS NULL
     ORDER BY wi.claimed_at DESC'
);
$stmtReservations->execute(['revoked', $userId]);
$reservations = $stmtReservations->fetchAll(PDO::FETCH_ASSOC);

require view('home.php');