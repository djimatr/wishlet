<?php
// views/partials/nav.php
// Expects $userName, $wishlistCount, and appBasePath() from the parent view / index.php

$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
$homeUrl = (appBasePath() !== '' ? appBasePath() . '/' : '/');
$wishlistUrl = $base . '/wishlist';
$trashUrl = $base . '/trash';
$familyUrl = $base . '/family';
$santaUrl = $base . '/santa';
$logoutUrl = $base . '/logout';

$displayName = htmlspecialchars((string) ($userName ?? ($_SESSION['first_name'] ?? 'Friend')), ENT_QUOTES, 'UTF-8');
$count = (int) ($wishlistCount ?? 0);

// Small badge on the Trash link; the partial is only included on signed-in pages.
$trashCount = 0;
if (isset($pdo) && !empty($_SESSION['user_id'])) {
    $uid = (int) $_SESSION['user_id'];
    $tc = $pdo->prepare(
        'SELECT (SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NOT NULL)
              + (SELECT COUNT(*) FROM wishlets WHERE user_id = ? AND deleted_at IS NOT NULL)'
    );
    $tc->execute([$uid, $uid]);
    $trashCount = (int) $tc->fetchColumn();
}

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isTrashActive = str_ends_with($currentPath, '/trash');
$isFamilyActive = str_ends_with($currentPath, '/family');
$isWishlistActive = str_ends_with($currentPath, '/wishlist');
$isHomeActive = !$isWishlistActive && !$isTrashActive && !$isFamilyActive;
?>
<link href="<?= htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8') ?>/output.css" rel="stylesheet">
<nav class="bg-white shadow-lg sticky top-0 z-40">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="relative flex items-center justify-between h-16">
      <!-- Brand / Logo -->
      <div class="flex-shrink-0 flex items-center">
        <a href="<?= $homeUrl ?>" class="flex items-center gap-2.5">
          <img src="<?= $base ?>/images/logo.svg" alt="Wishlet" class="h-8 w-auto" />
          <span class="text-xl font-bold text-gray-900 tracking-tight">Wishlet</span>
        </a>
      </div>

      <!-- Desktop Menu -->
      <div class="hidden sm:block sm:ml-6">
        <ul class="flex space-x-2 text-gray-700 font-medium items-center">
          <li>
            <a href="<?= $homeUrl ?>"
               class="<?= $isHomeActive ? 'text-green-700 bg-green-50 font-semibold' : 'hover:text-green-700 hover:bg-gray-50' ?> px-3 py-2 rounded-md text-sm transition">
              Home
            </a>
          </li>
          <li>
            <a href="<?= $wishlistUrl ?>"
               class="<?= $isWishlistActive ? 'text-green-700 bg-green-50 font-semibold' : 'hover:text-green-700 hover:bg-gray-50' ?> px-3 py-2 rounded-md text-sm inline-flex items-center gap-2 transition">
              <span>My Wishlist</span>
              <span id="wishlist-count"
                    class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">
                <?= $count ?>
              </span>
            </a>
          </li>
          <li>
            <a href="<?= $trashUrl ?>"
               class="<?= $isTrashActive ? 'text-green-700 bg-green-50 font-semibold' : 'hover:text-green-700 hover:bg-gray-50' ?> px-3 py-2 rounded-md text-sm inline-flex items-center gap-2 transition">
              <span>Trash</span>
              <?php if ($trashCount > 0): ?>
                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-slate-200 text-slate-700">
                  <?= $trashCount ?>
                </span>
              <?php endif; ?>
            </a>
          </li>

          <li>
            <a href="<?= $familyUrl ?>"
               class="<?= $isFamilyActive ? 'text-green-700 bg-green-50 font-semibold' : 'hover:text-green-700 hover:bg-gray-50' ?> px-3 py-2 rounded-md text-sm inline-flex items-center gap-2 transition">
              <span>Family</span>
            </a>
          </li>

          <!-- Account Dropdown -->
          <li class="relative group">
            <button type="button"
                    class="hover:text-green-700 hover:bg-gray-50 px-3 py-2 rounded-md text-sm flex items-center transition">
              <span>Hi, <?= $displayName ?></span>
              <svg class="ml-1 h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                      d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                      clip-rule="evenodd" />
              </svg>
            </button>

            <ul class="absolute right-0 mt-1 w-48 bg-white border border-gray-200 rounded-md shadow-md opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-150 z-50">
              <li>
                <a href="<?= $wishlistUrl ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700">
                  Saved Items (<?= $count ?>)
                </a>
              </li>
              <li class="border-t border-gray-100">
                <a href="<?= $santaUrl ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700">
                  My Secret Santa
                </a>
              </li>
              <li class="border-t border-gray-100">
                <a href="<?= $logoutUrl ?>" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                  Log Out
                </a>
              </li>
            </ul>
          </li>
        </ul>
      </div>

      <!-- Right: Primary CTA + Mobile Toggle -->
      <div class="flex items-center gap-3">
        <a href="<?= $wishlistUrl ?>#add-item"
           class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md text-sm font-semibold shadow-sm transition">
          + Add Wish
        </a>

        <!-- Mobile Menu Button -->
        <div class="sm:hidden">
          <button id="mobile-menu-button" type="button" aria-expanded="false" aria-controls="mobile-menu"
                  class="inline-flex items-center justify-center p-2 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 focus:outline-none">
            <span class="sr-only">Open main menu</span>
            <svg class="block h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile Menu -->
  <div class="sm:hidden hidden border-t border-gray-100" id="mobile-menu">
    <div class="px-2 pt-2 pb-3 space-y-1">
      <a href="<?= $homeUrl ?>"
         class="<?= $isHomeActive ? 'bg-green-50 text-green-700' : 'text-gray-900 hover:bg-gray-100' ?> block px-3 py-2 rounded-md text-base font-medium">
        Home
      </a>
      <a href="<?= $wishlistUrl ?>"
         class="<?= $isWishlistActive ? 'bg-green-50 text-green-700' : 'text-gray-900 hover:bg-gray-100' ?> flex items-center justify-between px-3 py-2 rounded-md text-base font-medium">
        <span>My Wishlist</span>
        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">
          <?= $count ?>
        </span>
      </a>
      <a href="<?= $trashUrl ?>"
         class="<?= $isTrashActive ? 'bg-green-50 text-green-700' : 'text-gray-900 hover:bg-gray-100' ?> flex items-center justify-between px-3 py-2 rounded-md text-base font-medium">
        <span>Trash</span>
        <?php if ($trashCount > 0): ?>
          <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-slate-200 text-slate-700">
            <?= $trashCount ?>
          </span>
        <?php endif; ?>
      </a>

      <a href="<?= $familyUrl ?>"
         class="<?= $isFamilyActive ? 'bg-green-50 text-green-700' : 'text-gray-900 hover:bg-gray-100' ?> block px-3 py-2 rounded-md text-base font-medium">
        Family
      </a>

      <!-- Mobile Account Dropdown -->
      <div class="relative">
        <button type="button"
                class="w-full text-left px-3 py-2 text-gray-900 rounded-md hover:bg-gray-100 text-base font-medium flex items-center justify-between mobile-dropdown-trigger">
          <span>Account (<?= $displayName ?>)</span>
          <svg class="h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
                  d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                  clip-rule="evenodd" />
          </svg>
        </button>
        <div class="hidden pl-4 py-1 space-y-1 mobile-dropdown-content">
          <a href="<?= $santaUrl ?>" class="block py-1.5 text-sm text-gray-700 hover:text-green-700 font-medium">
            My Secret Santa
          </a>
          <a href="<?= $logoutUrl ?>" class="block py-1.5 text-sm text-red-600 hover:text-red-700 font-medium">
            Log Out
          </a>
        </div>
      </div>

      <a href="<?= $wishlistUrl ?>#add-item"
         class="block px-3 py-2 text-green-700 font-semibold rounded-md text-base hover:bg-green-50">
        + Add Wish
      </a>
    </div>
  </div>
</nav>

<script>
  (function () {
    const btn = document.getElementById('mobile-menu-button');
    const menu = document.getElementById('mobile-menu');
    if (btn && menu) {
      btn.addEventListener('click', function () {
        const isHidden = menu.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', String(!isHidden));
      });
    }

    document.querySelectorAll('.mobile-dropdown-trigger').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        const content = this.nextElementSibling;
        if (content) content.classList.toggle('hidden');
      });
    });
  })();
</script>