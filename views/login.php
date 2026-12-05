<?php
// views/login.php
// Expects $pdo, appBasePath(), and isHtmxRequest() from index.php / app/middleware.php

$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
$homeUrl = (appBasePath() !== '' ? appBasePath() . '/' : '/');

// Optional return-to target (only shared-list paths are allowed)
$next = (string) ($_GET['next'] ?? ($_POST['next'] ?? ''));
if (!preg_match('#^/w/[a-f0-9]{32}$#', $next)) {
    $next = '';
}
$redirectUrl = $next !== '' ? appBasePath() . $next : $homeUrl;

// If already logged in, redirect to home
if (isset($_SESSION['user_id'])) {
    header('Location: ' . $homeUrl, true, 302);
    exit;
}

$loginError = '';
$loginWarning = '';
$submittedEmail = '';

// Handle POST Submission (HTMX or standard browser form)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = trim((string) ($_POST['email'] ?? ''));
    $email = filter_var($submittedEmail, FILTER_VALIDATE_EMAIL) ? strtolower($submittedEmail) : '';
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $loginError = 'Please enter a valid email address and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, first_name, email, password_hash, is_verified FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        $hash = is_array($user) ? (string) ($user['password_hash'] ?? '') : '';

        if ($user && $hash !== '' && password_verify($password, $hash)) {
            if ((int) ($user['is_verified'] ?? 0) !== 1) {
                $loginWarning = 'Please verify your email address before logging in. Check your inbox for the confirmation link.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['first_name'] = (string) ($user['first_name'] ?? 'Friend');
                $_SESSION['auth_provider'] = 'email';

                if (isHtmxRequest()) {
                    header('HX-Redirect: ' . $redirectUrl);
                    exit;
                }

                header('Location: ' . $redirectUrl, true, 302);
                exit;
            }
        } else {
            $loginError = 'Invalid email address or password.';
        }
    }

    if (isHtmxRequest()) {
        http_response_code(422);
        if ($loginWarning !== '') {
            echo '<div class="p-4 mb-4 text-sm text-amber-700 bg-amber-100 rounded-lg">' . htmlspecialchars($loginWarning, ENT_QUOTES, 'UTF-8') . '</div>';
        } elseif ($loginError !== '') {
            echo '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg">' . htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') . '</div>';
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Wishlet</title>
    <link href="<?= $base ?>/output.css" rel="stylesheet">
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="bg-gray-100 text-gray-900">
    <div class="min-h-screen bg-gray-100 text-gray-900 flex justify-center">
        <div class="max-w-screen-xl m-0 sm:m-10 bg-white shadow sm:rounded-lg flex justify-center flex-1">
            <div class="lg:w-1/2 xl:w-5/12 p-6 sm:p-12">
                <div class="flex items-center justify-center lg:justify-start gap-3">
                    <a href="<?= $homeUrl ?>" class="flex items-center gap-3">
                        <img src="<?= $base ?>/images/logo.svg" alt="Wishlet Logo" class="h-8 w-auto" />
                        <span class="text-xl font-bold tracking-tight text-gray-900">Wishlet</span>
                    </a>
                </div>

                <div class="mt-10 flex flex-col items-center">
                    <h1 class="text-2xl xl:text-3xl font-extrabold text-gray-900">
                        Sign in to Wishlet
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Access your saved items and wishlists
                    </p>

                    <div class="w-full flex-1 mt-8">
                        <div class="flex flex-col items-center">
                            <a
                                href="<?= $base ?>/auth-google.php"
                                class="w-full max-w-xs font-bold shadow-sm rounded-lg py-3 bg-green-100 hover:bg-green-200 text-gray-800 flex items-center justify-center transition-all duration-300 ease-in-out focus:outline-none hover:shadow"
                            >
                                <div class="bg-white p-2 rounded-full">
                                    <svg class="w-4" viewBox="0 0 533.5 544.3">
                                        <path d="M533.5 278.4c0-18.5-1.5-37.1-4.7-55.3H272.1v104.8h147c-6.1 33.8-25.7 63.7-54.4 82.7v68h87.7c51.5-47.4 81.1-117.4 81.1-200.2z" fill="#4285f4" />
                                        <path d="M272.1 544.3c73.4 0 135.3-24.1 180.4-65.7l-87.7-68c-24.4 16.6-55.9 26-92.6 26-71 0-131.2-47.9-152.8-112.3H28.9v70.1c46.2 91.9 140.3 149.9 243.2 149.9z" fill="#34a853" />
                                        <path d="M119.3 324.3c-11.4-33.8-11.4-70.4 0-104.2V150H28.9c-38.6 76.9-38.6 167.5 0 244.4l90.4-70.1z" fill="#fbbc04" />
                                        <path d="M272.1 107.7c38.8-.6 76.3 14 104.4 40.8l77.7-77.7C405 24.6 339.7-.8 272.1 0 169.2 0 75.1 58 28.9 150l90.4 70.1c21.5-64.5 81.8-112.4 152.8-112.4z" fill="#ea4335" />
                                    </svg>
                                </div>
                                <span class="ml-4">
                                    Sign In with Google
                                </span>
                            </a>
                        </div>

                        <div class="my-10 border-b text-center">
                            <div class="leading-none px-2 inline-block text-sm text-gray-600 tracking-wide font-medium bg-white transform translate-y-1/2">
                                Or sign in with email
                            </div>
                        </div>

                        <div class="mx-auto max-w-xs">
                            <div id="form-response">
                                <?php if ($loginWarning !== ''): ?>
                                    <div class="p-4 mb-4 text-sm text-amber-700 bg-amber-100 rounded-lg">
                                        <?= htmlspecialchars($loginWarning, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php elseif ($loginError !== ''): ?>
                                    <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg">
                                        <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <form
                                action="<?= $base ?>/login"
                                method="post"
                                hx-post="<?= $base ?>/login"
                                hx-target="#form-response"
                                hx-swap="innerHTML"
                            >
                                <input
                                    class="w-full px-8 py-4 rounded-lg font-medium bg-gray-100 border border-gray-200 placeholder-gray-500 text-sm focus:outline-none focus:border-gray-400 focus:bg-white"
                                    type="email"
                                    name="email"
                                    value="<?= htmlspecialchars($submittedEmail, ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="Email"
                                    required
                                />
                                <input
                                    class="w-full px-8 py-4 rounded-lg font-medium bg-gray-100 border border-gray-200 placeholder-gray-500 text-sm focus:outline-none focus:border-gray-400 focus:bg-white mt-5"
                                    type="password"
                                    name="password"
                                    placeholder="Password"
                                    required
                                />
                                <input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>">
                                <button
                                    type="submit"
                                    class="mt-5 tracking-wide font-semibold bg-green-400 hover:bg-green-700 text-gray-900 hover:text-white w-full py-4 rounded-lg transition-all duration-300 ease-in-out flex items-center justify-center focus:outline-none"
                                >
                                    <svg class="w-6 h-6 -ml-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                                        <circle cx="8.5" cy="7" r="4" />
                                        <path d="M20 8v6M23 11h-6" />
                                    </svg>
                                    <span class="ml-3">
                                        Sign In
                                    </span>
                                </button>
                            </form>

                            <p class="mt-6 text-xs text-gray-600 text-center">
                                Don't have an account?
                                <a href="<?= $base ?>/register" class="border-b border-gray-500 border-dotted font-semibold text-gray-800">
                                    Create one
                                </a>
                            </p>

                            <p class="mt-3 text-xs text-gray-600 text-center">
                                Have a family code?
                                <a href="<?= $base ?>/family/signin" class="border-b border-gray-500 border-dotted font-semibold text-gray-800">
                                    Sign in with a family code
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex-1 bg-green-100 text-center hidden lg:flex items-center justify-center">
                <div class="m-12 xl:m-16 w-full max-w-md bg-white/80 rounded-2xl p-8 border border-green-200">
                    <p class="text-lg font-bold text-gray-900">Keep every wish in one place</p>
                    <p class="mt-2 text-sm text-gray-600">
                        Save ideas from any site, track your favorites, and share your list across devices.
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>