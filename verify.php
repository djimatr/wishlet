<?php
// verify.php
require 'db.php';
session_start();

$token = trim($_GET['token'] ?? '');
$status = 'error';
$message = 'Invalid or missing verification token.';

if (!empty($token)) {
    // Check if a user exists with this token
    $stmt = $pdo->prepare("SELECT id, first_name, email, is_verified FROM users WHERE verification_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['is_verified']) {
            $status = 'already_verified';
            $message = 'Your email has already been verified! You can log in anytime.';
        } else {
            // Update user to verified and clear the token
            $updateStmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
            if ($updateStmt->execute([$user['id']])) {
                $status = 'success';
                $message = 'Your email has been successfully verified, ' . htmlspecialchars($user['first_name']) . '!';
            } else {
                $status = 'error';
                $message = 'Something went wrong while verifying your account. Please try again later.';
            }
        }
    } else {
        $status = 'error';
        $message = 'This verification link is invalid or has already been used.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email Verification - Wishlet</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">

    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 border border-slate-100 text-center">
        
        <?php if ($status === 'success' || $status === 'already_verified'): ?>
            <!-- Success State Icon -->
            <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                ✓
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mb-2">Account Verified</h1>
            <p class="text-slate-600 text-sm mb-8"><?= $message ?></p>
            
            <a href="login.php" class="w-full block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-lg transition duration-200 text-sm shadow-sm shadow-blue-200">
                Continue to Login
            </a>

        <?php else: ?>
            <!-- Error State Icon -->
            <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                ✕
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight mb-2">Verification Failed</h1>
            <p class="text-slate-600 text-sm mb-8"><?= $message ?></p>
            
            <a href="register.php" class="w-full block bg-slate-200 hover:bg-slate-300 text-slate-800 font-semibold py-2.5 px-4 rounded-lg transition duration-200 text-sm">
                Back to Registration
            </a>
        <?php endif; ?>

    </div>

</body>
</html>