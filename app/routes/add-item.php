<?php
// app/add-item.php
//require_once __DIR__ . '/helpers.php';
// Ensure it's an HTMX request and a POST method
if (!isset($_SERVER['HTTP_HX_REQUEST']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Direct access not allowed.');
}

csrf_verify();

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    http_response_code(401);
    exit('Unauthorized');
}

$itemName   = trim($_POST['item_name'] ?? '');
$rawUrl     = trim($_POST['product_url'] ?? '');

if (!empty($itemName)) {

    // Process product URL (apply affiliate tag if it's a valid Amazon URL)
    //OLD//$productUrl = !empty($rawUrl) ? applyAmazonAffiliateTag($rawUrl, 'yourtag-20') : null;
    $productUrl = !empty($rawUrl) ? applyAffiliate($rawUrl) : null;

    // Insert into database (using the correct table name: wishlist_items)
    $stmt = $pdo->prepare("INSERT INTO wishlist_items (user_id, item_name, product_url) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $itemName, $productUrl]);
    
    $itemId = $pdo->lastInsertId();

    // Fetch the updated total wishlist count for the OOB badge update
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM wishlist_items WHERE user_id = ? AND deleted_at IS NULL");
    $stmtCount->execute([$userId]);
    $wishlistCount = $stmtCount->fetchColumn();

    // Return the newly created HTML fragment for the list
    ?>
    <li id="item-<?= $itemId ?>" class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-between text-sm">
        <?php if (!empty($productUrl)): ?>
            <a href="<?= htmlspecialchars($productUrl) ?>" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-600 hover:underline flex items-center gap-1.5 truncate">
                <span><?= htmlspecialchars($itemName) ?></span>
                <span class="text-xs">🔗</span>
            </a>
        <?php else: ?>
            <span class="font-medium text-slate-700"><?= htmlspecialchars($itemName) ?></span>
        <?php endif; ?>
    </li>

    <!-- Out-of-Band swap to update the navigation badge counter instantly -->
    <span id="wishlist-count" class="bg-rose-600 text-white text-xs font-bold px-2 py-0.5 rounded-full" hx-swap-oob="true">
        <?= $wishlistCount ?>
    </span>
    <?php
} else {
    http_response_code(422);
    echo "Item name cannot be empty.";
}

