<?php
// register.php
//require 'db.php';
//session_start();

$message = '';
$success = false;

// Handle HTMX POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Security check: Ensure request is from HTMX
    if (!isset($_SERVER['HTTP_HX_REQUEST'])) {
        http_response_code(400);
        exit('Direct access not allowed.');
    }

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password  = $_POST['password'] ?? '';

    if (empty($firstName) || empty($lastName) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
        http_response_code(422);
        echo '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg">Please fill in all fields correctly with a valid email.</div>';
        exit;
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(422);
        echo '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg">An account with this email already exists.</div>';
        exit;
    }

    // Hash password & generate verification token
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $token = bin2hex(random_bytes(32));

    try {
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, verification_token) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$firstName, $lastName, $email, $passwordHash, $token]);

        // TODO: Send verification email using mail() or PHPMailer
        // $verifyLink = "http://localhost/wishlet/verify.php?token=" . $token;
        // mail($email, "Confirm Your Wishlet Account", "Click here to verify: " . $verifyLink);

        // Return success HTML fragment to HTMX target
        echo '<div class="p-6 bg-green-50 border border-green-200 rounded-xl text-center">
                <h3 class="text-lg font-bold text-green-800 mb-2">✓ Registration Successful!</h3>
                <p class="text-green-700 text-sm">We\'ve sent a confirmation link to <strong>' . htmlspecialchars($email) . '</strong>. Please check your inbox to activate your account.</p>';

        // DEV-ONLY: XAMPP can't send mail, so show the verification link.
        // REMOVE this block in production (PHPMailer will handle it).
        if (($_SERVER['HTTP_HOST'] ?? '') === 'wishlet.test' || ($_SERVER['HTTP_HOST'] ?? '') === 'localhost') {
            echo '<p class="text-xs text-slate-500 mt-3 break-all">Dev shortcut — verify link: '
                . '<a class="text-blue-600 underline" href="'
                . htmlspecialchars(url('verify') . '?token=' . $token)
                . '">verify this account</a></p>';
        }

        echo '</div>';
    } catch (Exception $e) {
        http_response_code(500);
        echo '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg">Database error. Please try again later.</div>';
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Wishlet</title>
    <!-- Must come BEFORE the htmx script tag -->
    <meta name="htmx-config"
          content='{"responseHandling":[{"code":"204","swap":false},{"code":"[23]..","swap":true},{"code":"[45]..","swap":true,"error":true},{"code":"...","swap":false}]}'>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 border border-slate-100">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Create your Wishlet</h1>
            <p class="text-slate-500 text-sm mt-1">Start saving and sharing your favorite gifts.</p>
        </div>

        <!-- Response Container for HTMX -->
        <div id="form-response"></div>

        <!-- Registration Form -->
        <form hx-post="<?= htmlspecialchars(url('register'), ENT_QUOTES, 'UTF-8') ?>"
              hx-target="#form-response"
              hx-swap="innerHTML"
              class="space-y-4">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">First Name</label>
                    <input type="text" name="first_name" required
                           class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Last Name</label>
                    <input type="text" name="last_name" required
                           class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Email Address</label>
                <input type="email" name="email" required
                       class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                       placeholder="you@example.com">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Password</label>
                <input type="password" name="password" required minlength="8"
                       class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm"
                       placeholder="••••••••">
            </div>

            <button type="submit"
                    class="w-full mt-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-lg transition duration-200 text-sm shadow-sm shadow-blue-200">
                Create Account
            </button>
        </form>

        <p class="text-center text-xs text-slate-500 mt-6">
            Already have an account? <a href="<?= htmlspecialchars(url('login'), ENT_QUOTES, 'UTF-8') ?>" class="text-blue-600 font-medium hover:underline">Log in</a>
        </p>
    </div>

</body>
</html>