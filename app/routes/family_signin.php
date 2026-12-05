<?php
// app/routes/family_signin.php — GET|POST /family/signin (GUEST only)
//
// Two steps, both POST so the family code never lands in a URL, browser history
// or referrer:
//
//   1. code     → find the circle, show its members by first name
//   2. pin      → verify the PIN for the chosen member, then sign that account in
//
// The code identifies the family, the picker identifies the person, the PIN
// proves it. No email, no password, nothing to forget except four digits. The
// picker lists everyone who is not the parent — a child and a grandparent are
// the same case here.

$step         = 'code';
$error        = '';
$circle       = null;
$members      = [];
$selectedCode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'code') {
        $selectedCode = family_normalize_code((string) ($_POST['code'] ?? ''));
        $circle       = family_circle_by_code($pdo, $selectedCode);

        if ($circle === null) {
            $error = 'That code did not match a family. Check the letters and numbers on the card.';
        } else {
            $members = family_members($pdo, (int) $circle['id'], true);
            $step    = 'pin';

            if ($members === []) {
                $error = 'Nobody in this family can sign in with a PIN yet. Ask whoever created it to add you.';
            }
        }
    } elseif ($action === 'pin') {
        $selectedCode = family_normalize_code((string) ($_POST['code'] ?? ''));
        $memberId     = (int) ($_POST['member'] ?? 0);
        $pin          = trim((string) ($_POST['pin'] ?? ''));

        $circle  = family_circle_by_code($pdo, $selectedCode);
        $step    = 'pin';

        if ($circle === null) {
            // The hidden code was tampered with or the family was deleted between
            // steps. Start over rather than guess.
            $step  = 'code';
            $error = 'That family code is no longer valid.';
        } else {
            $members = family_members($pdo, (int) $circle['id'], true);

            // Only a member of THIS circle is a valid choice — the id comes from
            // the browser, so it is re-resolved against the roster every time.
            $member = null;
            foreach ($members as $candidate) {
                if ((int) $candidate['member_id'] === $memberId) {
                    $member = $candidate;
                    break;
                }
            }

            if ($member === null) {
                $error = 'Pick your name again.';
            } else {
                $result = family_signin($pdo, $member, $pin);

                if ($result['ok']) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']          = (int) $member['user_id'];
                    $_SESSION['first_name']       = (string) $member['first_name'];
                    $_SESSION['auth_provider']    = 'family';
                    $_SESSION['family_circle_id'] = (int) $circle['id'];

                    header('Location: ' . url('dashboard'), true, 302);
                    exit;
                }

                $error = $result['error'];
            }
        }
    }
}

// Two people can share a name. The picker is where a wrong tap is expensive —
// five failed PINs lock the membership, so guessing the wrong "Mia" locks the
// OTHER Mia out. Labels escalate until they are unique.
$labels = [];
if ($members !== []) {
    $people = [];
    foreach ($members as $member) {
        $people[] = [
            'id'           => (int) $member['user_id'],
            'first_name'   => (string) $member['first_name'],
            'last_name'    => (string) $member['last_name'],
            'account_type' => (string) $member['account_type'],
        ];
    }
    $labels = person_labels($people);
}

require view('family_signin.php');
