<?php
// app/quick_save.php
// Two-step bookmarklet save:
//   GET  -> renders a pre-filled confirmation form. NO side effects, so it is
//           safe to trigger from any page (this was the CSRF hole before).
//   POST -> validates + inserts, shows the "Saved" card, pings the
//           BroadcastChannel so any open dashboard refreshes its list.

require_once __DIR__ . '/helpers.php';

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    header('Location: ' . $scriptDir . '/login');
    exit;
}

/* ---------- CSRF token for the confirmation form ---------- */
if (empty($_SESSION['qs_csrf'])) {
    $_SESSION['qs_csrf'] = bin2hex(random_bytes(16));
}

/* ---------- Input helpers: http/https only, length-capped ---------- */
function qs_clean_url(?string $raw): string
{
    $raw    = preg_replace('/[\x00-\x1F\x7F]/', '', (string) $raw);
    $scheme = strtolower((string) parse_url($raw, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? mb_substr($raw, 0, 2048) : '';
}

function qs_clean_text(?string $raw, int $max): string
{
    return trim(preg_replace('/\s+/', ' ', mb_substr((string) $raw, 0, $max)) ?? '');
}

$saved      = false;
$error      = '';
$productUrl = '';
$itemName   = '';
$price      = '';
$imageUrl   = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    if (!hash_equals($_SESSION['qs_csrf'], (string) ($_POST['qs_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session expired. Close this window and click the bookmarklet again.');
    }

    $productUrl = qs_clean_url($_POST['product_url'] ?? null);
    $itemName   = qs_clean_text($_POST['item_name'] ?? null, 200);
    $price      = qs_clean_text($_POST['price'] ?? null, 50);
    $imageUrl   = qs_clean_url($_POST['image_url'] ?? null);

    if ($productUrl === '' || $itemName === '') {
        $error = 'A product URL and an item name are both required.';
    } else {
        $productUrl = applyAmazonAffiliateTag($productUrl, 'yourtag-20');

        $stmt = $pdo->prepare(
            'INSERT INTO wishlist_items (user_id, item_name, product_url, image_url, price)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $itemName, $productUrl, $imageUrl, $price]);
        $saved = true;
    }
} else {
    /* GET: pre-fill from the bookmarklet. Nothing is written to the DB here. */
    $productUrl = qs_clean_url($_GET['url'] ?? null);

    $rawTitle = (string) ($_GET['title'] ?? '');
    if ($rawTitle !== '') {
        $clean = html_entity_decode($rawTitle);
        // Strip a leading "Amazon.ca: " prefix and any trailing
        // " : Amazon.ca: ..." suffix, but PRESERVE real colons in the
        // product name (e.g. "Slaughterhouse-Five: A Novel").
        $clean = preg_replace('/^Amazon\.[a-z.]+:\s*/i', '', $clean);
        $clean = preg_replace('/\s*[:|\-]\s*Amazon\.[a-z.]+\s*:.*$/i', '', $clean);
        $itemName = trim($clean);
    }

    $price    = qs_clean_text($_GET['price'] ?? null, 50);
    $imageUrl = qs_clean_url($_GET['image'] ?? null);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save to Wishlet</title>
    <link href="<?= htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8') ?>/output.css" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-800 p-6 flex items-center justify-center min-h-screen antialiased">
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm max-w-sm w-full text-center space-y-3">

        <?php if ($saved): ?>
            <p class="text-base font-bold text-slate-900">✅ Saved to Wishlet!</p>
            <p class="text-sm text-slate-600 break-words"><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($imageUrl !== ''): ?>
                <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                     class="mx-auto h-24 object-contain rounded" alt="">
            <?php endif; ?>
            <button type="button" onclick="window.close()"
                    class="mt-2 inline-flex items-center justify-center bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                Close Window
            </button>
            <script>
                (function () {
                    if ('BroadcastChannel' in window) {
                        const channel = new BroadcastChannel('wishlet_sync');
                        channel.postMessage('item-saved');
                        channel.close();
                    }
                })();
            </script>

        <?php else: ?>
            <h1 class="text-base font-bold text-slate-900 flex items-center justify-center gap-2">
                <span>🛒</span> Save to Wishlet
            </h1>

            <?php if ($error !== ''): ?>
                <p class="text-sm text-red-600"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $productUrl === '' && $error === ''): ?>
                <p class="text-sm text-slate-500">Click the bookmarklet while viewing a product page.</p>
            <?php endif; ?>

            <?php if ($imageUrl !== ''): ?>
                <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                     class="mx-auto h-24 object-contain rounded" alt="">
            <?php endif; ?>

            <form method="post" class="space-y-3 text-left">
                <input type="hidden" name="qs_csrf" value="<?= htmlspecialchars($_SESSION['qs_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="image_url" value="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>">

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Item Name</label>
                    <input type="text" name="item_name" required maxlength="200"
                           value="<?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="e.g., Mechanical Keyboard"
                           class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Product URL</label>
                    <input type="url" name="product_url" required
                           value="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="https://www.amazon.com/dp/..."
                           class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Price (optional)</label>
                    <input type="text" name="price" maxlength="50"
                           value="<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="$49.99"
                           class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 text-sm">
                </div>

                <button type="submit"
                        class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                    Save to Wishlet
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
