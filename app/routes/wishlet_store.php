<?php
// app/routes/wishlet_store.php — POST /wishlets

csrf_verify();

$userId       = (int) $_SESSION['user_id'];
$name         = trim((string) ($_POST['name'] ?? ''));
$eventType    = trim((string) ($_POST['event_type'] ?? 'general'));
$eventDateRaw = trim((string) ($_POST['event_date'] ?? ''));

// Validate against the event_types table (new slugs work automatically)
$allowed = $pdo->query('SELECT slug FROM event_types')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array($eventType, $allowed, true)) {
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
     WHERE w.user_id = ? AND w.deleted_at IS NULL
     ORDER BY w.name ASC, w.id DESC'
);
$wishletsStmt->execute([$userId]);
$userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);

if (!empty($_SERVER['HTTP_HX_REQUEST'])) {
    require view('partials/wishlet_list.php');
    exit;
}

header('Location: ' . url('saved-items'));
exit;