<?php
// app/share.php — the one place that mints a group's public share token.
//
// A share link is not a column on `wishlets`; it is a `wishlet_invites` row with
// `email IS NULL`. Two callers now need that token: the owner's Share modal and
// the family page (which links to relatives' lists). If the two copies of the
// lazy-create rule drifted apart, a family link would 404 against a token the
// owner never saw — so the rule lives here, once.

if (!function_exists('wishlet_share_token')) {
    /** Stable public token for a group, created on first ask. */
    function wishlet_share_token(PDO $pdo, int $wishletId): string
    {
        $stmt = $pdo->prepare(
            "SELECT token FROM wishlet_invites
             WHERE wishlet_id = ? AND email IS NULL AND status <> 'revoked'
             LIMIT 1"
        );
        $stmt->execute([$wishletId]);
        $token = $stmt->fetchColumn();

        if ($token === false) {
            $token = bin2hex(random_bytes(16));
            $pdo->prepare(
                "INSERT INTO wishlet_invites (wishlet_id, token, status) VALUES (?, ?, 'pending')"
            )->execute([$wishletId, $token]);
        }

        return (string) $token;
    }
}
