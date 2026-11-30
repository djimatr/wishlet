<?php
// views/404.php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found — Wishlet</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center text-slate-800 antialiased">

    <div class="max-w-md w-full mx-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center space-y-6">
        <span class="text-4xl">🔍</span>
        <div class="space-y-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Page not found</h1>
            <p class="text-sm text-slate-500">The page you are looking for doesn't exist or has been moved.</p>
        </div>
        <div>
            <a href="/" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-sm transition text-sm">
                Back to Dashboard
            </a>
        </div>
    </div>

</body>
</html>