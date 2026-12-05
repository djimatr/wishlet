<?php
// app/routes/family_member_add.php — POST /family/member
//
// Adds someone to the caller's own circle. They get a real users row with no
// email and no password: the PIN is the only credential, and it is stored hashed
// like any other. `role` decides whether that account is labelled — and counted
// by the Secret Santa kids/adults rule — as an adult or a child. The sign-in
// mechanism is identical either way, which is the whole point: a grandparent and
// a seven-year-old use the same card.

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
$role  = (string) ($_POST['role'] ?? 'child');

$first = mb_substr($first, 0, 40);
$last  = mb_substr($last, 0, 40);

// Anything unrecognised falls back to 'child' — the stricter of the two, so a
// tampered field cannot quietly promote a kid to adult in the draw rules.
$role = $role === 'adult' ? 'adult' : 'child';

if ($first === '') {
    family_flash('error', 'A family member needs at least a first name.');
    header('Location: ' . url('family'));
    exit;
}

if (!family_pin_valid($pin)) {
    family_flash('error', 'The PIN must be 4 to 6 digits.');
    header('Location: ' . url('family'));
    exit;
}

// Twelve covers a household plus grandparents and a couple of relatives, and
// stops a loop from filling the users table with accounts that only exist
// because someone held down Enter.
$existing = family_members($pdo, (int) $circle['id'], true);
if (count($existing) >= 12) {
    family_flash('error', 'This family already has 12 people signing in with a PIN — that is the limit.');
    header('Location: ' . url('family'));
    exit;
}

// Checked BEFORE the insert, so the new row cannot collide with itself.
$duplicateName = family_name_conflict($pdo, (int) $circle['id'], $first, $last);

family_create_member($pdo, (int) $circle['id'], $first, $last, $pin, $role);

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
