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
            et.label AS event_type_label,
            i.id AS invite_id, i.email AS invite_email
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

// Acceptance = "a signed-in human opened this invite". Two deliberate choices:
//
//   1. Anonymous views are ignored. Mail scanners (Outlook Safe Links, corporate
//      filters, chat unfurlers) fetch every URL in a message, so accepting on any
//      GET would mark the whole funnel accepted seconds after sending. Scanners
//      don't hold session cookies; people do.
//   2. The invited address is NOT compared to the viewer's. Pending already grants
//      full access, so matching bought no security — it only stranded guests who
//      registered with a different address, leaving their invite "pending" forever.
//      Who actually opened it is recorded instead, so the owner UI can show both.
//
// Public share-link rows (email IS NULL) are never marked: they belong to the
// group, not to a person, so there is nothing to accept.
if (!empty($_SESSION['user_id']) && !empty($wishlet['invite_email'])) {
    $accept = $pdo->prepare(
        "UPDATE wishlet_invites
         SET status = 'accepted', invited_user_id = ?, accepted_at = NOW()
         WHERE id = ? AND status = 'pending'"
    );
    $accept->execute([(int) $_SESSION['user_id'], (int) $wishlet['invite_id']]);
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