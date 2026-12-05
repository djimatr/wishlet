<?php
// app/routes/family_create.php — POST /family
//
// Creates the caller's circle and makes them its first parent. One circle per
// person: a second POST (double click, back button) just lands back on /family
// instead of minting a second code.

csrf_verify();

$userId = (int) $_SESSION['user_id'];

if (family_circle_for($pdo, $userId) !== null) {
    header('Location: ' . url('family'));
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
if ($name === '') {
    $name = 'Our family';
}
$name = mb_substr($name, 0, 80);

$insert = $pdo->prepare(
    'INSERT INTO family_circles (owner_user_id, name, join_code) VALUES (?, ?, ?)'
);

// The join code is random over 32^8 values, so a collision is effectively
// impossible — but it is a UNIQUE key, and a retry loop costs three lines
// versus a 500 on the one-in-a-trillion day.
$circleId = 0;
for ($attempt = 0; $attempt < 5; $attempt++) {
    $code = family_new_code();
    try {
        $insert->execute([$userId, $name, $code]);
        $circleId = (int) $pdo->lastInsertId();
        break;
    } catch (PDOException $e) {
        if ($attempt === 4) {
            throw $e;
        }
    }
}

if ($circleId === 0) {
    family_flash('error', 'Could not create the family circle. Please try again.');
    header('Location: ' . url('family'));
    exit;
}

$pdo->prepare(
    "INSERT INTO family_members (circle_id, user_id, role) VALUES (?, ?, 'parent')"
)->execute([$circleId, $userId]);

family_flash('ok', 'Family circle created. Add the people in your family below — they sign in with the code, not an email.');

header('Location: ' . url('family'));
exit;
