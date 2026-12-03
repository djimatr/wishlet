<?php
// views/home.php
// Variables like $userName, $wishlistCount, $products, $wishlistItems,
// $incomingName, $incomingUrl, $scriptDir are passed from index.php.

$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$quickSaveUrl = $baseUrl . $scriptDir . '/quick-save';
//EDIT BOOKMARKLET FIX
// Bookmarklet: built server-side so quoting stays safe inside the href.
// v2: captures canonical URL (Amazon links rewritten to clean /dp/ASIN form),
// product title, PRICE (JSON-LD structured data → meta tags → site selectors
// → generic heuristic, normalized to 450.00 style), and main image;
// opens the confirm popup.
$bookmarkletJs = '(function(){var d=document;'
    // Normalize "CDN$ 450.00", "1,299.00", "US $24.99" to 450.00 / 1299.00 / 24.99
    . 'function num(s){var m=String(s==null?"":s).replace(/\s/g,"").match(/\d[\d.,]*/);if(!m)return "";var n=m[0];'
    . 'if(n.indexOf(",")>-1&&n.indexOf(".")>-1){n=(n.lastIndexOf(".")>n.lastIndexOf(","))?n.replace(/,/g,""):n.replace(/\./g,"").replace(",",".");}'
    . 'else{n=n.replace(/,/g,"");}var f=parseFloat(n);return isNaN(f)?"":f.toFixed(2);}'
    . 'function txt(e){return e?((e.getAttribute("content"))||e.textContent||"").trim():"";}'
    . 'function pickOne(s){return txt(d.querySelector(s));}'
    . 'function meta(p){var m=d.querySelectorAll("meta");for(var i=0;i<m.length;i++){var k=m[i].getAttribute("property")||m[i].getAttribute("name");if(k===p){return (m[i].getAttribute("content")||"").trim();}}return "";}'
    // 1) JSON-LD structured data: collect every price/lowPrice/highPrice found
    . 'var ld=[];'
    . 'function walk(v){if(Array.isArray(v)){for(var i=0;i<v.length;i++){walk(v[i]);}return;}'
    . 'if(v&&typeof v==="object"){for(var k in v){if(!Object.prototype.hasOwnProperty.call(v,k)){continue;}'
    . 'if((k==="price"||k==="lowPrice"||k==="highPrice")&&v[k]!=null&&v[k]!==""){ld.push(v[k]);}else{walk(v[k]);}}}}'
    . 'var scripts=d.querySelectorAll("script");for(var i=0;i<scripts.length;i++){if((scripts[i].getAttribute("type")||"")==="application/ld+json"){try{walk(JSON.parse(scripts[i].textContent));}catch(e){}}}'
    // Canonical URL + Amazon /dp/ rewrite (unchanged)
    . 'var c=d.querySelector("link[rel=canonical]");'
    . 'var u=(c&&c.href)?c.href:location.href.split(/[?#]/)[0];'
    . 'var a=u.match(/\/dp\/([A-Z0-9]{10})/i);'
    . 'if(a&&/amazon\./i.test(location.hostname)){u=location.origin+"/dp/"+a[1];}'
    // 2) Price: JSON-LD → meta tags → site-specific selectors → generic heuristic
    . 'var p="";var i;'
    . 'for(i=0;i<ld.length&&!p;i++){p=num(ld[i]);}'
    . 'var pm=["product:price:amount","og:price:amount","twitter:data1"];'
    . 'for(i=0;i<pm.length&&!p;i++){p=num(meta(pm[i]));}'
    . 'var ps=["#corePrice_feature_div .a-offscreen","span.priceToPay .a-offscreen",".a-price .a-offscreen",'
    . '"#priceblock_ourprice","#priceblock_dealprice",".x-price-primary","[itemprop=price]"];'
    . 'for(i=0;i<ps.length&&!p;i++){p=num(txt(d.querySelector(ps[i])));}'
    . 'if(!p){var all=d.querySelectorAll("[class*=price i],[id*=price i]");for(i=0;i<all.length&&!p;i++){p=num(txt(all[i]));}}'
    // 3) Image: og:image first, then Amazon hero image
    . 'var src=meta("og:image");'
    . 'if(!src){var g=d.querySelector("#landingImage")||d.querySelector("img[data-old-hires]")||d.querySelector("#imgTagWrapperId img");'
    . 'src=g?((g.getAttribute("data-old-hires"))||g.src||""):"";}'
    // 4) Title: product title / og:title, strip trailing store names
    . 'var n=pickOne("#productTitle")||meta("og:title")||d.title||"";'
    . 'n=n.replace(/\s*[-:|\u2013\u2014]\s*(Amazon\.?[a-z.]*|eBay|Walmart|Etsy)\s*$/i,"").trim();'
    // 5) Open the confirm popup (URLSearchParams encodes every value safely)
    . 'var t="__QS__?" + new URLSearchParams({url:u,title:n,price:p,image:src}).toString();'
    . 'var w=window.open(t,"wishlet_save","width=420,height=560");'
    . 'if(!w){d.location.href=t;}})();';

$bookmarkletHref = 'javascript:' . str_replace('__QS__', $quickSaveUrl, $bookmarkletJs);
//END BOOKMARKLET FIX


$addItemUrl = $base . '/add-item';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlet</title>
    <link href="<?= $base ?>/output.css" rel="stylesheet">
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800 antialiased"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>

    <!-- Navigation Bar -->
    <?php include __DIR__ . '/partials/nav.php'; ?>
    

    <!-- Main Container -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        <!-- Bookmarklet Helper Box -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-2xl p-6 border border-blue-100 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-blue-900 flex items-center gap-2">
                        <span>💡</span> Quick-Add Bookmarklet
                    </h3>
                    <p class="text-blue-700 text-sm mt-1 max-w-xl">
                        Drag the button below to your bookmarks bar. Click it while shopping online (like Amazon) to instantly populate your form!
                    </p>
                </div>
                <div>
                    <a href="<?= htmlspecialchars($bookmarkletHref, ENT_QUOTES, 'UTF-8') ?>"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2 rounded-xl text-sm shadow-sm inline-block cursor-grab transition">
                        📌 Save to Wishlet
                    </a>
                </div>
            </div>
        </div>
<?php if (!isset($userWishlets)): ?>
    <?php
    $userWishlets = [];
    if (!empty($_SESSION['user_id']) && isset($pdo)) {
        $wishletsStmt = $pdo->prepare(
            'SELECT id, name, event_type, event_date FROM wishlets WHERE user_id = ? ORDER BY name ASC, id DESC'
        );
        $wishletsStmt->execute([(int) $_SESSION['user_id']]);
        $userWishlets = $wishletsStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    ?>
<?php endif; ?>

<form method="POST"
      action="<?= htmlspecialchars($base . '/wishlets', ENT_QUOTES, 'UTF-8') ?>"
      hx-post="<?= htmlspecialchars($base . '/wishlets', ENT_QUOTES, 'UTF-8') ?>"
      hx-target="#wishlet-groups-list"
      hx-swap="outerHTML"
      hx-on::after-request="if (event.detail.successful) this.reset();"
      class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
    <?= csrf_field() ?>
    <div class="flex items-center justify-between">
        <h2 class="text-base font-bold text-slate-900">New Wishlet Group</h2>
        <span class="text-xs text-slate-500">Birthday, Wedding, Secret Santa &amp; more</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="sm:col-span-2">
            <label for="wishlet-name" class="block text-xs font-semibold text-slate-700 mb-1">
                Group Name
            </label>
            <input id="wishlet-name"
                   name="name"
                   type="text"
                   required
                   maxlength="120"
                   placeholder="e.g., Work Secret Santa, Family Secret Santa, Birthday"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
        </div>

        <div>
            <label for="wishlet-event-type" class="block text-xs font-semibold text-slate-700 mb-1">
                Event Type
            </label>
            <select id="wishlet-event-type"
                    name="event_type"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 bg-white focus:border-indigo-500 focus:outline-none">
                    <?php if (empty($eventTypes)): ?>
                        <option value="general">General</option>
                    <?php else: ?>
                        <?php foreach ($eventTypes as $type): ?>
                            <option value="<?= htmlspecialchars($type['slug'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $type['slug'] === 'general' ? 'selected' : '' ?>>
                                <?= htmlspecialchars($type['label'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
            </select>
            </div>
        </div>

    
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <label for="wishlet-event-date" class="block text-xs font-semibold text-slate-700 mb-1">
                Event Date (Optional)
            </label>
            <input id="wishlet-event-date"
                   name="event_date"
                   type="date"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none">
        </div>

        <button type="submit"
                class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition">
            Create Wishlet
        </button>
    </div>
  
</form>
<?php if (!empty($reservations)): ?>
    <section class="mt-8">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            🎁 Gifts You're Giving
            <span class="text-xs bg-slate-200 text-slate-700 px-2 py-0.5 rounded-full font-semibold">
                <?= count($reservations) ?>
            </span>
        </h2>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden divide-y divide-slate-100 mt-3">
            <?php foreach ($reservations as $r):
                $rName  = htmlspecialchars((string) $r['item_name'], ENT_QUOTES, 'UTF-8');
                $rGroup = htmlspecialchars((string) $r['wishlet_name'], ENT_QUOTES, 'UTF-8');
                $rPrice = trim((string) ($r['price'] ?? ''));
                $rListUrl = !empty($r['share_token'])
                    ? url('shared.view', ['token' => $r['share_token']])
                    : '';
            ?>
                <div class="p-4 flex items-center gap-4">
                    <div class="shrink-0 rounded-lg border border-slate-200 bg-slate-100 flex items-center justify-center overflow-hidden res-thumb"
                        style="width: 56px; height: 56px; flex: 0 0 56px;">
                        <?php if (!empty($r['image_url'])): ?>
                            <img src="<?= htmlspecialchars((string) $r['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="" loading="lazy"
                                style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        <?php else: ?>
                            <span class="text-slate-400">🎁</span>
                        <?php endif; ?>
                    </div>
                    <!-- rest of the row unchanged -->
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-slate-900 text-sm truncate"><?= $rName ?></p>
                        <p class="text-xs text-slate-400 mt-0.5">
                            for <span class="font-semibold text-slate-600"><?= $rGroup ?></span>
                            &middot; reserved
                            <?= date('M j', strtotime($r['claimed_at'])) ?>
                            <?php if ($rPrice !== ''): ?>
                                &middot; <?= $rPrice[0] === '$' ? htmlspecialchars($rPrice, ENT_QUOTES, 'UTF-8') : '$' . htmlspecialchars($rPrice, ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="shrink-0 flex items-center gap-3">
                        <?php if ($rListUrl !== ''): ?>
                            <a href="<?= htmlspecialchars($rListUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                                View List
                            </a>
                        <?php endif; ?>
                        <form method="POST" action="<?= htmlspecialchars(url('shared.claim', ['token' => $r['share_token'], 'id' => $r['id']]), ENT_QUOTES, 'UTF-8') ?>"
                              onsubmit="return confirm('Undo your reservation for &quot;<?= $rName ?>&quot;?');">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="unclaim">
                            <button type="submit"
                                    class="text-xs font-semibold text-slate-500 hover:text-red-600 hover:underline">
                                Undo
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
   <?php require __DIR__ . '/partials/wishlet_list.php'; ?>
        <!-- Grid Layout for Form & Custom List -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Add Custom Item Form -->
            <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900 mb-4">Add Custom Item / Web Link</h2>

                <form action="<?= $addItemUrl ?>"
                      method="post"
                      hx-post="<?= $addItemUrl ?>"
                      hx-target="#wishlist-items"
                      hx-swap="afterbegin"
                      hx-on::after-request="if (event.detail.successful) this.reset();"
                      class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Item Name</label>
                        <input type="text"
                               name="item_name"
                               placeholder="e.g., Mechanical Keyboard"
                               value="<?= htmlspecialchars((string) ($incomingName ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               required
                               class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Product URL</label>
                        <input type="url"
                               name="product_url"
                               placeholder="https://example.com/item"
                               value="<?= htmlspecialchars((string) ($incomingUrl ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
                    </div>
                    <button type="submit"
                            class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm shadow-sm">
                        Add to My Wishlist
                    </button>
                </form>
            </section>

            <!-- Custom Wishlist Links Section -->
            <section class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col">
                <h2 class="text-lg font-bold text-slate-900 mb-4">My Custom Wishlist Items</h2>
                <ul id="wishlist-items" class="space-y-3 overflow-y-auto max-h-[300px] pr-2">
                  <?php if (empty($wishlistItems)): ?>
                    <li id="wishlist-empty-state" class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
                        No custom items added yet. Use the form or bookmarklet above!
                    </li>
                        <?php else: ?>
                            <?php foreach ($wishlistItems as $item): ?>
                                <?php
                                $itemId = (int) $item['id'];
                                $itemName = htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8');
                                $confirmText = htmlspecialchars("Remove \"{$item['item_name']}\" from your wishlist?", ENT_QUOTES, 'UTF-8');
                                ?>
                                <li id="item-<?= $itemId ?>" class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-between gap-3 text-sm">
                                    <?php if (!empty($item['product_url'])): ?>
                                        <a href="<?= htmlspecialchars((string) $item['product_url'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-medium text-green-700 hover:underline flex items-center gap-1.5 truncate">
                                            <span><?= $itemName ?></span>
                                            <span class="text-xs">🔗</span>
                                        </a>
                                    <?php else: ?>
                                        <span class="font-medium text-slate-700 truncate"><?= $itemName ?></span>
                                    <?php endif; ?>

                                                <button type="button"
                                                        title="Remove item"
                                                        aria-label="Remove <?= $itemName ?>"
                                                        data-delete-url="<?= $base ?>/wishlist-items/<?= $itemId ?>"
                                                        data-item-name="<?= $itemName ?>"
                                                        onclick="openWishletDeleteModal(this)"
                                                        class="shrink-0 p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition">
                                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                </ul>
            </section>
        </div>

        <!-- Product Catalog Section -->
        <section class="pt-4">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Featured Product Catalog</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col justify-between">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base mb-1"><?= htmlspecialchars((string) $product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="text-slate-500 text-sm mb-4 line-clamp-2"><?= htmlspecialchars((string) ($product['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="flex items-center justify-between pt-4 border-t border-slate-100 mt-2">
                            <span class="text-lg font-black text-slate-900">$<?= number_format((float) $product['price'], 2) ?></span>

                            <!-- HTMX Wishlist Toggle Button Component -->
                            <div id="wishlist-btn-<?= (int) $product['id'] ?>">
                                <?php if (!empty($product['is_in_wishlist'])): ?>
                                    <button hx-delete="<?= $base ?>/wishlist?product_id=<?= (int) $product['id'] ?>"
                                            hx-target="#wishlist-btn-<?= (int) $product['id'] ?>"
                                            hx-swap="outerHTML"
                                            class="bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold px-3 py-2 rounded-lg transition border border-rose-200 flex items-center gap-1">
                                        ❤️ Remove
                                    </button>
                                <?php else: ?>
                                    <button hx-post="<?= $base ?>/wishlist"
                                            hx-vals='{"product_id": <?= (int) $product['id'] ?>}'
                                            hx-target="#wishlist-btn-<?= (int) $product['id'] ?>"
                                            hx-swap="outerHTML"
                                            class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-2 rounded-lg transition border border-slate-200 flex items-center gap-1">
                                        🤍 Add
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

    <script>
        (function () {
            if (!('BroadcastChannel' in window) || typeof htmx === 'undefined') {
            return;
            }

            const channel = new BroadcastChannel('wishlet_sync');
            channel.addEventListener('message', function (event) {
            if (event.data === 'item-saved') {
                htmx.ajax('GET', '<?= $base ?>/wishlist-items-partial', {
                target: '#wishlist-items',
                swap: 'outerHTML'
                });
            }
            });
        })();
    </script>

    <div id="wishlet-delete-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="wishlet-delete-title">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-sm w-full p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="shrink-0 w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="wishlet-delete-title" class="text-base font-bold text-slate-900">Remove item?</h3>
                    <p id="wishlet-delete-message" class="mt-1 text-sm text-slate-600 break-words">
                        Are you sure you want to remove this item?
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        id="wishlet-cancel-delete"
                        class="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                    Cancel
                </button>
                <button type="button"
                        id="wishlet-confirm-delete"
                        class="px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg transition">
                    Remove
                </button>
            </div>
        </div>
</div>

<script>
  (function () {
    const modal = document.getElementById('wishlet-delete-modal');
    const messageEl = document.getElementById('wishlet-delete-message');
    const cancelBtn = document.getElementById('wishlet-cancel-delete');
    const confirmBtn = document.getElementById('wishlet-confirm-delete');

    if (!modal || !messageEl || !cancelBtn || !confirmBtn) {
      return;
    }

    let pendingUrl = '';
    let pendingRowId = '';

    function closeModal() {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
      pendingUrl = '';
      pendingRowId = '';
    }

    window.openWishletDeleteModal = function (buttonEl) {
      const li = buttonEl.closest('li[id^="item-"]');
      pendingUrl = buttonEl.getAttribute('data-delete-url') || '';
      pendingRowId = li ? '#' + li.id : '';
      const itemName = buttonEl.getAttribute('data-item-name') || 'this item';

      messageEl.textContent = 'Remove "' + itemName + '" from your wishlist?';
      modal.classList.remove('hidden');
      modal.classList.add('flex');
      confirmBtn.focus();
    };

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
      if (event.target === modal) {
        closeModal();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
      }
    });

    confirmBtn.addEventListener('click', function () {
      if (!pendingUrl || !pendingRowId || typeof htmx === 'undefined') {
        closeModal();
        return;
      }

      const url = pendingUrl;
      const targetSelector = pendingRowId;
      closeModal();

      // Match your active route method: 'POST' or 'DELETE'
      htmx.ajax('POST', url, {
        target: targetSelector,
        swap: 'outerHTML'
      });
    });
  })();
</script>

  <script>
  (function () {
    // Single source of truth: the filter URL of the selected card.
    // Stored here instead of on the cards so htmx re-renders can't wipe it.
    var selectedUrl = null;

    function getCardUrl(card) {
      return card.getAttribute('data-filter-url') || '';
    }

    function setCardSelected(card, selected) {
      card.setAttribute('data-selected', selected ? 'true' : 'false');

      if (selected) {
        card.classList.remove('border-slate-200', 'bg-white');
        card.classList.add('border-emerald-500', 'bg-emerald-50/40', 'ring-2', 'ring-emerald-500/20');
      } else {
        card.classList.remove('border-emerald-500', 'bg-emerald-50/40', 'ring-2', 'ring-emerald-500/20');
        card.classList.add('border-slate-200', 'bg-white');
      }

      var badge = card.querySelector('[data-wishlet-check]');
      if (badge) {
        if (selected) {
          badge.classList.remove('border-slate-300', 'bg-white', 'text-transparent');
          badge.classList.add('bg-emerald-600', 'border-emerald-600', 'text-white');
        } else {
          badge.classList.remove('bg-emerald-600', 'border-emerald-600', 'text-white');
          badge.classList.add('border-slate-300', 'bg-white', 'text-transparent');
        }
      }

      // Keep a real radio input (if present) in sync with the selection.
      var radio = card.querySelector('input[type="radio"]');
      if (radio) radio.checked = selected;
    }

    // Clear EVERY wishlet card on the page — guarantees single selection
    // even if cards live outside #wishlet-groups-list.
    function clearAll() {
      document.querySelectorAll('[data-wishlet-card]').forEach(function (el) {
        setCardSelected(el, false);
      });
    }

    document.addEventListener('click', function (event) {
      var cardEl = event.target.closest('[data-wishlet-card]');
      if (!cardEl) return;

      if (event.target.closest('a, button')) return;

      // Stop native label/radio activation so it can't fight this script.
      if (event.target.closest('label, input[type="radio"]')) {
        event.preventDefault();
      }

      var url = getCardUrl(cardEl);
      var wasSelected = selectedUrl !== null && selectedUrl === url;

      clearAll();

      var nextUrl;
      if (wasSelected) {
        selectedUrl = null;                 // toggle OFF
        nextUrl = url.split('?')[0];        // load all items
      } else {
        selectedUrl = url;                  // toggle ON
        setCardSelected(cardEl, true);
        nextUrl = url;
      }

      if (nextUrl && typeof htmx !== 'undefined' && document.getElementById('wishlist-items')) {
        htmx.ajax('GET', nextUrl, {
          target: '#wishlist-items',
          swap: 'outerHTML'
        });
      }
    }, true);

    // Re-apply the selection after htmx re-renders so it survives swaps.
    document.body.addEventListener('htmx:afterSwap', function (evt) {
      if (!evt.detail || !evt.detail.target) return;
      var id = evt.detail.target.id;
      if (id !== 'wishlist-items' && id !== 'wishlet-groups-list') return;

      clearAll();
      if (selectedUrl) {
        document.querySelectorAll('[data-wishlet-card]').forEach(function (el) {
          if (getCardUrl(el) === selectedUrl) setCardSelected(el, true);
        });
      }
    });

    // Pick up a server-rendered initial selection on page load, if any.
    document.addEventListener('DOMContentLoaded', function () {
      var marked = document.querySelector('[data-wishlet-card][data-selected="true"]');
      if (marked) {
        selectedUrl = getCardUrl(marked) || null;
        clearAll();
        setCardSelected(marked, true);
      }
    });
  })();
</script>

<script>
    document.addEventListener('click', function (event) {
    const target = event.target && event.target.closest ? event.target : null;
    if (!target || target.closest('a, button')) return;

    const card = target.closest('[data-wishlet-card]');
    if (!card) return;

    const container = card.closest('#wishlet-groups-list') || document;
    const allCards = Array.from(container.querySelectorAll('[data-wishlet-card]'));
    const unassignedCard = container.querySelector('[data-wishlet-id="unassigned"]');
    const wasSelected = card.getAttribute('data-selected') === 'true';

    let activeCard = null;
    if (!wasSelected) {
        activeCard = card;
    } else if (unassignedCard) {
        // Clicking an already-selected card returns to Unassigned Items
        activeCard = unassignedCard;
    }

    allCards.forEach(function (c) {
        const isSelected = (c === activeCard);
        c.setAttribute('data-selected', isSelected ? 'true' : 'false');
        c.classList.toggle('border-emerald-500', isSelected);
        c.classList.toggle('bg-emerald-50/40', isSelected);
        c.classList.toggle('ring-2', isSelected);
        c.classList.toggle('ring-emerald-500/20', isSelected);
        c.classList.toggle('border-slate-200', !isSelected);
        c.classList.toggle('bg-white', !isSelected);

        const check = c.querySelector('[data-wishlet-check]');
        if (check) {
            check.classList.toggle('bg-emerald-600', isSelected);
            check.classList.toggle('border-emerald-600', isSelected);
            check.classList.toggle('text-white', isSelected);
            check.classList.toggle('border-slate-300', !isSelected);
            check.classList.toggle('bg-white', !isSelected);
            check.classList.toggle('text-transparent', !isSelected);
        }
    });

    const nextUrl = activeCard
        ? activeCard.getAttribute('data-filter-url')
        : (card.getAttribute('data-filter-url') || '').split('?')[0];

    if (nextUrl && window.htmx) {
        window.htmx.ajax('GET', nextUrl, {
            target: '#wishlist-items',
            swap: 'outerHTML'
        });
    }
    });
</script> 


</body>


</html>