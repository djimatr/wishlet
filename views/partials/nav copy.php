<?php
// views/partials/nav.php
// Expects $userName and $wishlistCount to be available from the parent view
?>
<header class="bg-white border-b border-slate-200 sticky top-0 z-30">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <span class="text-2xl">🎁</span>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Wishlet</h1>
        </div>
        <div class="flex items-center space-x-4">
            <!-- Wishlist Badge Link -->
            <a href="/wishlist" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3 py-1.5 rounded-lg transition">
                <span>❤️ Wishlist</span>
                <span id="wishlist-count" class="bg-rose-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">
                    <?= $wishlistCount ?>
                </span>
            </a>
            <span class="text-sm font-medium text-slate-600 hidden sm:inline">Hello, <strong class="text-slate-900"><?= htmlspecialchars($userName) ?></strong></span>
            <a href="/logout" class="text-xs font-semibold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 px-3 py-2 rounded-lg transition">
                Log Out
            </a>
        </div>
    </div>
</header>