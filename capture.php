<?php
// index.php
require 'db.php';
session_start();

// Mock user for local development (replace with actual auth later)
$userId = $_SESSION['user_id'] ?? 1;

// 1. Fetch user's custom wishlist items with links
$stmtItems = $pdo->prepare("SELECT * FROM wishlist_items WHERE user_id = ? ORDER BY created_at DESC");
$stmtItems->execute([$userId]);
$wishlistItems = $stmtItems->fetchAll();

// 2. Fetch system products and check if they are in this user's wishlist
$stmtProducts = $pdo->prepare("
    SELECT p.id, p.name, p.description, p.price, 
           (SELECT 1 FROM wishlist w WHERE w.product_id = p.id AND w.user_id = ?) AS is_in_wishlist
    FROM products p
");
$stmtProducts->execute([$userId]);
$products = $stmtProducts->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Wishlet Local Dev</title>
    <!-- Load HTMX via CDN -->
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 40px auto; padding: 0 20px; line-height: 1.5; }
        section { margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .product-card { border: 1px solid #ccc; padding: 15px; margin-bottom: 10px; border-radius: 5px; background: #fafafa; }
        .btn-add { background: #f0f0f0; border: 1px solid #ccc; padding: 8px 12px; cursor: pointer; border-radius: 4px; }
        .btn-remove { background: #ffe6e6; border: 1px solid #ff9999; padding: 8px 12px; cursor: pointer; border-radius: 4px; }
        form input[type="text"], form input[type="url"] { padding: 8px; width: 250px; margin-right: 8px; }
        form button { padding: 8px 14px; cursor: pointer; }
        ul { padding-left: 20px; }
        li { margin-bottom: 8px; }
    </style>
</head>
<body>

    <h2>My Custom Wishlist Links</h2>

    <!-- HTMX form to add custom items with a web link -->
    <form hx-post="add-item.php" 
          hx-target="#wishlist-items" 
          hx-swap="afterbegin" 
          hx-on::after-request="this.reset()" 
          style="margin-bottom: 20px;">
        <input type="text" name="item_name" placeholder="Item name (e.g., Keyboard)" required>
        <input type="url" name="product_url" placeholder="https://example.com/item">
        <button type="submit">Add Gift</button>
    </form>

    <!-- The list where custom HTMX items are appended -->
    <ul id="wishlist-items">
        <?php foreach ($wishlistItems as $item): ?>
            <li id="item-<?= $item['id'] ?>">
                <?php if (!empty($item['product_url'])): ?>
                    <a href="<?= htmlspecialchars($item['product_url']) ?>" target="_blank" rel="noopener noreferrer">
                        <?= htmlspecialchars($item['item_name']) ?> 🔗
                    </a>
                <?php else: ?>
                    <?= htmlspecialchars($item['item_name']) ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <section></section>

    <h2>Product Catalog & Quick Toggles</h2>

    <!-- Loop through products fetched from database -->
    <?php foreach ($products as $product): ?>
        <div class="product-card">
            <h3><?= htmlspecialchars($product['name']) ?></h3>
            <p><?= htmlspecialchars($product['description'] ?? '') ?></p>
            <p><strong>$<?= number_format($product['price'], 2) ?></strong></p>
            
            <!-- HTMX Wishlist Toggle Button Component -->
            <div id="wishlist-btn-<?= $product['id'] ?>">
                <?php if ($product['is_in_wishlist']): ?>
                    <button hx-delete="/wishlist.php?product_id=<?= $product['id'] ?>"
                            hx-target="#wishlist-btn-<?= $product['id'] ?>"
                            hx-swap="outerHTML"
                            class="btn-remove">
                        ❤️ Remove from Wishlist
                    </button>
                <?php else: ?>
                    <button hx-post="/wishlist.php"
                            hx-vals='{"product_id": <?= $product['id'] ?>}'
                            hx-target="#wishlist-btn-<?= $product['id'] ?>"
                            hx-swap="outerHTML"
                            class="btn-add">
                        🤍 Add to Wishlist
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

</body>
</html>