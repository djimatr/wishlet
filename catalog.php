<?php
// catalog.php
require 'db.php';
session_start();

$userId = $_SESSION['user_id'] ?? 1; 

// 1. Fetch ALL wishlist product IDs for this user in ONE query
$stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
$stmt->execute([$userId]);
// Creates a lookup array like: [ 42 => true, 105 => true, ... ]
$userWishlist = array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);

// 2. Fetch your products
$products = $pdo->query("SELECT * FROM products LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);

require_once 'wishlist_helpers.php'; // Contains renderWishlistButton()
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Product Catalog</title>
    <script src="https://unpkg.com/htmx.org@1.9.10"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php 
                $productId = $product['id'];
                // O(1) lookup speed instead of hitting the DB per product
                $isInWishlist = isset($userWishlist[$productId]); 
            ?>
            <div class="product-card">
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p>$<?= number_format($product['price'], 2) ?></p>
                
                <!-- Render the correct button state -->
                <?php renderWishlistButton($productId, $isInWishlist); ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>