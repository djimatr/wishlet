<?php

declare(strict_types=1);

use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\GoogleUser;

require __DIR__ . '/db.php';
require __DIR__ . '/google-provider.php';

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') ? '' : rtrim($scriptDir, '/');

$expectedState = $_SESSION['oauth2_google_state'] ?? '';
unset($_SESSION['oauth2_google_state']);

if (!empty($_GET['error'])) {
    http_response_code(400);
    exit('Google sign-in was cancelled or denied.');
}

$actualState = $_GET['state'] ?? '';
if (
    !is_string($expectedState) ||
    $expectedState === '' ||
    !is_string($actualState) ||
    $actualState === '' ||
    !hash_equals($expectedState, $actualState)
) {
    http_response_code(400);
    exit('Invalid OAuth state token.');
}

if (empty($_GET['code']) || !is_string($_GET['code'])) {
    http_response_code(400);
    exit('Missing authorization code.');
}

$provider = getGoogleProvider();

try {
    // 1. Exchange authorization code for an access token
    $token = $provider->getAccessToken('authorization_code', [
        'code' => $_GET['code'],
    ]);

    // 2. Fetch the authenticated Google user profile
    /** @var GoogleUser $googleUser */
    $googleUser = $provider->getResourceOwner($token);
    $rawData    = $googleUser->toArray();

    $googleId      = (string) ($googleUser->getId() ?? '');
    $email         = (string) ($googleUser->getEmail() ?? '');
    $fullName      = (string) ($googleUser->getName() ?? '');
    $emailVerified = (bool) ($rawData['email_verified'] ?? true);

    if ($googleId === '') {
        throw new RuntimeException('Missing Google user ID.');
    }

    // 3. Find existing user, link identity, or create a new user
    $authUser = findOrCreateGoogleUser(
        $pdo,
        $googleId,
        $email,
        $fullName,
        $emailVerified
    );

    // 4. Start authenticated session safely
    session_regenerate_id(true);
    $_SESSION['user_id'] = $authUser['id'];
    $_SESSION['first_name'] = $authUser['first_name'] !== '' ? $authUser['first_name'] : 'Friend';
    $_SESSION['auth_provider'] = 'google';

    header('Location: ' . ($basePath !== '' ? $basePath . '/' : '/'), true, 302);
    exit;
} catch (IdentityProviderException $e) {
    error_log('Google OAuth provider error: ' . $e->getMessage());
    http_response_code(502);
    exit('Failed to authenticate with Google.');
} catch (Throwable $e) {
    error_log('Google callback error: ' . $e->getMessage());
    http_response_code(400);
    exit('Unable to complete Google sign-in.');
}

/**
 * Finds an existing user by Google identity or verified email,
 * links the Google identity if needed, or creates a new user.
 *
 * @return array{id: int, first_name: string}
 */
function findOrCreateGoogleUser(
    PDO $pdo,
    string $googleId,
    string $email,
    string $fullName,
    bool $emailVerified = true
): array {
    $normalizedEmail = strtolower(trim($email));

    if ($normalizedEmail === '' || !$emailVerified) {
        throw new RuntimeException('A verified Google email address is required.');
    }

    // Check if this Google account is already linked
    $identityStmt = $pdo->prepare(
        'SELECT u.id, u.first_name
         FROM user_identities ui
         JOIN users u ON u.id = ui.user_id
         WHERE ui.provider = :provider AND ui.provider_user_id = :provider_user_id
         LIMIT 1'
    );
    $identityStmt->execute([
        'provider'         => 'google',
        'provider_user_id' => $googleId,
    ]);
    $identity = $identityStmt->fetch();

    if ($identity) {
        return [
            'id'         => (int) $identity['id'],
            'first_name' => (string) ($identity['first_name'] ?? ''),
        ];
    }

    // Match or create inside a transaction
    $pdo->beginTransaction();

    try {
        // Re-check inside transaction in case of concurrent requests
        $identityStmt->execute([
            'provider'         => 'google',
            'provider_user_id' => $googleId,
        ]);
        $identity = $identityStmt->fetch();

        if ($identity) {
            $pdo->commit();
            return [
                'id'         => (int) $identity['id'],
                'first_name' => (string) ($identity['first_name'] ?? ''),
            ];
        }

        // Check if a user already exists with this email
        $userStmt = $pdo->prepare(
            'SELECT id, first_name, last_name, is_verified
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $userStmt->execute(['email' => $normalizedEmail]);
        $existingUser = $userStmt->fetch();

        if ($existingUser) {
            $userId = (int) $existingUser['id'];
            $firstName = (string) ($existingUser['first_name'] ?? '');

            if ($firstName === '') {
                [$splitFirst, ] = splitGoogleName($fullName);
                $firstName = $splitFirst;
                $nameStmt = $pdo->prepare(
                    'UPDATE users SET first_name = :first_name WHERE id = :id'
                );
                $nameStmt->execute([
                    'first_name' => $firstName,
                    'id'         => $userId,
                ]);
            }

            if ((int) $existingUser['is_verified'] !== 1) {
                $verifyStmt = $pdo->prepare(
                    'UPDATE users SET is_verified = 1 WHERE id = :id'
                );
                $verifyStmt->execute(['id' => $userId]);
            }
        } else {
            [$firstName, $lastName] = splitGoogleName($fullName);

            $insertUser = $pdo->prepare(
                'INSERT INTO users (first_name, last_name, email, password_hash, is_verified)
                 VALUES (:first_name, :last_name, :email, NULL, 1)'
            );
            $insertUser->execute([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $normalizedEmail,
            ]);

            $userId = (int) $pdo->lastInsertId();
        }

        // Link Google identity to the user account
        $insertIdentity = $pdo->prepare(
            'INSERT INTO user_identities (user_id, provider, provider_user_id, provider_email)
             VALUES (:user_id, :provider, :provider_user_id, :provider_email)'
        );
        $insertIdentity->execute([
            'user_id'          => $userId,
            'provider'         => 'google',
            'provider_user_id' => $googleId,
            'provider_email'   => $normalizedEmail,
        ]);

        $pdo->commit();
        return [
            'id'         => $userId,
            'first_name' => $firstName,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Splits a full name into first_name and last_name for NOT NULL columns.
 *
 * @return array{0: string, 1: string}
 */
function splitGoogleName(string $fullName): array
{
    $clean = trim(preg_replace('/\s+/', ' ', $fullName) ?? '');

    if ($clean === '') {
        return ['Google', 'User'];
    }

    $parts = explode(' ', $clean, 2);
    $firstName = mb_substr($parts[0], 0, 100);
    $lastName = isset($parts[1]) ? mb_substr(trim($parts[1]), 0, 100) : '';

    return [$firstName, $lastName];
}