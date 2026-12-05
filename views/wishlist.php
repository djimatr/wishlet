<?php
// views/wishlist.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist — Wishlet</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- HTMX CDN -->
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800 antialiased"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>

    <!-- Modular Navigation Bar -->
    <?php include __DIR__ . '/partials/nav.php'; ?>

    <!-- Main Container -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">

        <!-- Page Header -->
        <div class="flex items-center justify-between border-b border-slate-200 pb-5">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Saved Wishlist</h1>
                <p class="text-sm text-slate-500 mt-1">Everything you've saved from the web in one place.</p>
            </div>
            <div>
                <a href="/" class="bg-white hover:bg-slate-100 text-slate-700 font-semibold px-4 py-2 rounded-xl border border-slate-200 shadow-sm text-sm transition">
                    ← Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Saved web links / wishlet items -->
        <section class="space-y-4">
            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                <span>📌</span> Custom Wishlist Links
                <span class="text-xs bg-slate-200 text-slate-700 px-2 py-0.5 rounded-full font-semibold"><?= count($customItems) ?></span>
            </h2>

            <?php if (empty($customItems)): ?>
                <div class="bg-white rounded-2xl p-8 text-center border border-slate-200 shadow-sm">
                    <p class="text-slate-400 text-sm italic">No custom items added yet. Use the bookmarklet on external sites!</p>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden divide-y divide-slate-100">
                    <?php foreach ($customItems as $item): ?>
                        <div class="p-4 flex items-center justify-between hover:bg-slate-50/50 transition">
                            <div class="flex items-center space-x-3 truncate">
                                <span class="text-xl">🔗</span>
                                <div>
                                    <h4 class="font-semibold text-slate-900 text-sm">
                                        <?php if (!empty($item['product_url'])): ?>
                                            <a href="<?= htmlspecialchars($item['product_url']) ?>" target="_blank" rel="noopener noreferrer" class="hover:text-blue-600 transition flex items-center gap-1">
                                                <?= htmlspecialchars($item['item_name']) ?> <span class="text-xs text-blue-500 font-normal">↗</span>
                                            </a>
                                        <?php else: ?>
                                            <?= htmlspecialchars($item['item_name']) ?>
                                        <?php endif; ?>
                                    </h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Added on <?= date('M j, Y', strtotime($item['created_at'])) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>

</body>
</html>