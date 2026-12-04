<?php
// app/routes/family_child_edit.php — POST /family/child/{id}
//
// Rename a child and/or give them a new PIN. {id} is the family_members row, not
// the user id, and the WHERE clause pins it to the caller's own circle — a
// membership id from another family is a 404, not a permission check to reason
// about.

csrf_verify();

$userId   = (int) $_SESSION['user_id'];
$memberId = (int) ($routeParams['id'] ?? 0);
$circle   = family_owned_circle($pdo, $userId);

if ($circle === null) {
    http_response_code(404);
    require view('404.php');
    return;
}

$stmt = $pdo->prepare(
    "SELECT fm.id AS member_id, fm.user_id, u.first_name, u.last_name
     FROM family_members fm
     JOIN users u ON u.id = fm.user_id
     WHERE fm.id = ? AND fm.circle_id = ? AND fm.role = 'child' AND fm.removed_at IS NULL
     LIMIT 1"
);
$stmt->execute([$memberId, (int) $circle['id']]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if ($member === false) {
    http_response_code(404);
    require view('404.php');
    return;
}

$first = mb_substr(trim((string) ($_POST['first_name'] ?? '')), 0, 40);
$last  = mb_substr(trim((string) ($_POST['last_name'] ?? '')), 0, 40);
$pin   = trim((string) ($_POST['pin'] ?? ''));

if ($first === '') {
    family_flash('error', 'A child needs at least a first name.');
    header('Location: ' . url('family'));
    exit;
}

// An empty PIN field means "leave the PIN alone" — the form is a rename form
// most of the time, and forcing a new PIN on every rename would be hostile.
if ($pin !== '' && !family_pin_valid($pin)) {
    family_flash('error', 'The new PIN must be 4 to 6 digits.');
    header('Location: ' . url('family'));
    exit;
}

$pdo->prepare('UPDATE users SET first_name = ?, last_name = ? WHERE id = ?')
    ->execute([$first, $last, (int) $member['user_id']]);

$message = $first . ' updated.';

if (family_name_conflict($pdo, (int) $circle['id'], $first, $last, $memberId)) {
    $message .= ' There is already another ' . trim($first . ' ' . $last) . ' in this family — '
        . 'rename one if the sign-in list or Secret Santa gets confusing.';
}

if ($pin !== '') {
    $pdo->prepare('UPDATE users SET pin_hash = ? WHERE id = ?')
        ->execute([password_hash($pin, PASSWORD_DEFAULT), (int) $member['user_id']]);

    // A reset is also the unlock path: the lockout lives on the membership, and
    // a parent who just proved they own the account should not inherit it.
    $pdo->prepare(
        'UPDATE family_members SET pin_failed_count = 0, pin_locked_until = NULL WHERE id = ?'
    )->execute([$memberId]);

    $message = $first . ' updated, with a new PIN.';
}

family_flash('ok', $message);

header('Location: ' . url('family'));
exit;
