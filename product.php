<?php
// product.php
require 'db.php';
session_start();

$userId = $_SESSION['user_id'] ?? 1; 
$productId = $_GET['id'] ?? null;

if (!$productId) {
    die("Product not found.");
}

// Check if this specific product is in the user's wishlist
$stmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
$stmt->execute([$userId, $productId]);
$isInWishlist = (bool) $stmt->fetch();

// Include your render function (or put it in a shared helper file)
require_once 'wishlist_helpers.php'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Product Details</title>
    <script src="https://unpkg.com/htmx.org@1.9.10"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="product-detail">
        <h1>Awesome Sneaker</h1>
        <p>$99.00</p>
        
        <!-- Render initial state -->
        <?php renderWishlistButton($productId, $isInWishlist); ?>
    </div>
</body>
</html>