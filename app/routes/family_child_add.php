<?php
// app/routes/family_child_add.php — POST /family/child
//
// Creates a child account inside the caller's own circle. The child gets a real
// users row with account_type='child', no email and no password: the PIN is the
// only credential, and it is stored hashed like any other.

csrf_verify();

$userId = (int) $_SESSION['user_id'];
$circle = family_owned_circle($pdo, $userId);

if ($circle === null) {
    http_response_code(404);
    require view('404.php');
    return;
}

$first = trim((string) ($_POST['first_name'] ?? ''));
$last  = trim((string) ($_POST['last_name'] ?? ''));
$pin   = trim((string) ($_POST['pin'] ?? ''));

$first = mb_substr($first, 0, 40);
$last  = mb_substr($last, 0, 40);

if ($first === '') {
    family_flash('error', 'A child needs at least a first name.');
    header('Location: ' . url('family'));
    exit;
}

if (!family_pin_valid($pin)) {
    family_flash('error', 'The PIN must be 4 to 6 digits.');
    header('Location: ' . url('family'));
    exit;
}

// Eight is plenty for one household and stops a loop from filling the users
// table with accounts that only exist because someone held down Enter.
$existing = family_members($pdo, (int) $circle['id'], true);
if (count($existing) >= 8) {
    family_flash('error', 'This family already has 8 children — that is the limit.');
    header('Location: ' . url('family'));
    exit;
}

// Checked BEFORE the insert, so the new row cannot collide with itself.
$duplicateName = family_name_conflict($pdo, (int) $circle['id'], $first, $last);

family_create_child($pdo, (int) $circle['id'], $first, $last, $pin);

if ($duplicateName) {
    family_flash(
        'warn',
        $first . ' added — but there is already a ' . trim($first . ' ' . $last) . ' in this family. '
        . 'The sign-in list and Secret Santa will show both; rename one if that gets confusing.'
    );
} else {
    family_flash('ok', $first . ' can now sign in with the family code and that PIN.');
}

header('Location: ' . url('family'));
exit;
