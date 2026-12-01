<?php
// app/routes/shared_view.php — GET /w/{token} (PUBLIC)

$token = (string) ($routeParams['token'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
    http_response_code(404);
    require view('404.php');
    return;
}

$stmt = $pdo->prepare(
    'SELECT w.id, w.user_id, w.name, w.event_type, w.event_date,
            et.label AS event_type_label
     FROM wishlet_invites i
     INNER JOIN wishlets w ON w.id = i.wishlet_id
     LEFT JOIN event_types et ON et.slug = w.event_type
     WHERE i.token = ? AND i.status IN (?, ?) AND w.deleted_at IS NULL
     LIMIT 1'
);
$stmt->execute([$token, 'pending', 'accepted']);
$wishlet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$wishlet) {
    http_response_code(404);
    require view('404.php');
    return;
}

$stmtItems = $pdo->prepare(
    'SELECT wi.id, wi.item_name, wi.product_url, wi.image_url, wi.price,
            wi.claimed_by, u.first_name AS claimed_by_name
     FROM wishlist_items wi
     LEFT JOIN users u ON u.id = wi.claimed_by
     WHERE wi.wishlet_id = ? AND wi.deleted_at IS NULL
     ORDER BY wi.id DESC'
);
$stmtItems->execute([$wishlet['id']]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

$eventLabel = $wishlet['event_type_label']
    ?: ucwords(str_replace('_', ' ', (string) ($wishlet['event_type'] ?? 'general')));

$isAuthenticated = !empty($_SESSION['user_id']);
$userId          = (int) ($_SESSION['user_id'] ?? 0);
$isOwner         = $isAuthenticated && (int) $wishlet['user_id'] === $userId;

// CSRF token for claim/unclaim forms (only meaningful when logged in)
$csrf = '';
if ($isAuthenticated) {
    if (empty($_SESSION['claim_csrf'])) {
        $_SESSION['claim_csrf'] = bin2hex(random_bytes(16));
    }
    $csrf = $_SESSION['claim_csrf'];
}

require view('shared_view.php');