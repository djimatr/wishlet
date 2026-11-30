<?php
// app/quick_save.php

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: ' . $scriptDir . '/login');
    exit;
}

$rawUrl = $_GET['url'] ?? '';
$rawTitle = $_GET['title'] ?? '';
$saved = false;

// Clean up the item name from the page title (same logic as your dashboard)
$itemName = 'Untitled Item';
if (!empty($rawTitle)) {
    $clean = preg_replace('/^Amazon\.[a-z\.]+:\s*/i', '', html_entity_decode($rawTitle));
    $itemName = trim(explode(':', $clean)[0]);
}

if (!empty($rawUrl)) {
    // Apply your Amazon affiliate tag function
    $productUrl = applyAmazonAffiliateTag($rawUrl, 'yourtag-20');

    // Insert directly into the database
    $stmt = $pdo->prepare("INSERT INTO wishlist_items (user_id, item_name, product_url) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $itemName, $productUrl]);
    $saved = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved to Wishlet</title>
    <link href="<?= htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8') ?>/output.css" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-800 p-6 flex items-center justify-center min-h-screen">
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm max-w-sm w-full text-center space-y-3">
        <?php if ($saved): ?>
            <p class="text-base font-bold text-slate-900">Saved to Wishlet!</p>
            <p class="text-sm text-slate-600 break-words"><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <p class="text-base font-bold text-slate-900">No URL Provided</p>
            <p class="text-sm text-slate-500">Click the bookmarklet while viewing a product page.</p>
        <?php endif; ?>
        <button type="button"
                onclick="window.close()"
                class="mt-2 inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            Close Window
        </button>
    </div>

    <?php if ($saved): ?>
    <script>
      (function () {
        if ('BroadcastChannel' in window) {
          const channel = new BroadcastChannel('wishlet_sync');
          channel.postMessage('item-saved');
          channel.close();
        }
      })();
    </script>
    <?php endif; ?>
</body>
</html>
    <?php
// Re-use your existing affiliate function or include it from a helper file
function applyAmazonAffiliateTag($url, $affiliateTag = 'yourtag-20') {
    if (!preg_match('~^(?:f|ht)tps?://~i', $url)) {
        $url = 'https://' . $url;
    }
    if (preg_match('/amazon\.[a-z\.]+/i', $url)) {
        $parsedUrl = parse_url($url);
        if (isset($parsedUrl['host']) && strpos($parsedUrl['host'], 'amzn.to') !== false) {
            return $url;
        }
        $queryParams = [];
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
        }
        $queryParams['tag'] = $affiliateTag;
        $parsedUrl['query'] = http_build_query($queryParams);
        
        $scheme   = isset($parsedUrl['scheme']) ? $parsedUrl['scheme'] . '://' : 'https://';
        $host     = $parsedUrl['host'] ?? '';
        $path     = $parsedUrl['path'] ?? '';
        $query    = isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '';
        $fragment = isset($parsedUrl['fragment']) ? '#' . $parsedUrl['fragment'] : '';
        return $scheme . $host . $path . $query . $fragment;
    }
    return $url;
}
