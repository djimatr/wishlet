<?php
// views/wishlet_view.php
// Provided by app/routes/wishlet_view.php:
//   $wishlet, $items, $wishlets, $base, $userName, $wishlistCount

$base        = $base ?? appBasePath();
$wishletId   = (int) $wishlet['id'];
$wishletName = htmlspecialchars((string) $wishlet['name'], ENT_QUOTES, 'UTF-8');
$eventLabel  = $wishlet['event_type_label']
    ?: ucwords(str_replace('_', ' ', (string) ($wishlet['event_type'] ?? 'general')));
$eventLabel  = htmlspecialchars($eventLabel, ENT_QUOTES, 'UTF-8');
$dateLabel   = !empty($wishlet['event_date'])
    ? date('M j, Y', strtotime($wishlet['event_date']))
    : '';

// Invitation result banner. The invite handler leaves a one-shot flash naming what
// happened (and which addresses were skipped) — read it here, then clear it, so a
// refresh doesn't repeat the message.
$inviteFlash = $_SESSION['invite_flash'] ?? null;
unset($_SESSION['invite_flash']);

$inviteNotice = null;
if (is_array($inviteFlash)) {
    $fSent    = (int) ($inviteFlash['sent'] ?? 0);
    $fFail    = (int) ($inviteFlash['fail'] ?? 0);
    $fInvalid = array_filter((array) ($inviteFlash['invalid'] ?? []), 'is_string');
    $fSelf    = array_filter((array) ($inviteFlash['self'] ?? []), 'is_string');
    $fOver    = (int) ($inviteFlash['over'] ?? 0);
    $fEmpty   = (bool) ($inviteFlash['empty'] ?? false);

    $skipped = [];
    if ($fSelf) {
        $skipped[] = 'your own address (' . implode(', ', $fSelf) . ')';
    }
    if ($fInvalid) {
        $skipped[] = count($fInvalid) === 1
            ? 'an invalid address (' . implode(', ', $fInvalid) . ')'
            : count($fInvalid) . ' invalid addresses (' . implode(', ', $fInvalid) . ')';
    }

    if ($fSent > 0) {
        $msg = $fSent === 1 ? 'Invitation sent.' : 'Invitations sent to ' . $fSent . ' people.';
        if ($skipped) {
            $msg .= ' Skipped ' . implode(' and ', $skipped) . '.';
        }
        if ($fOver > 0) {
            $msg .= ' ' . $fOver . ' more than the limit of 10 per send — send again for those.';
        }
        $inviteNotice = ['bg-emerald-50 border-emerald-200 text-emerald-800', $msg];
    } elseif ($fFail > 0) {
        $inviteNotice = ['bg-red-50 border-red-200 text-red-800',
            'The invitation was created but the email could not be sent.'];
    } elseif ($fEmpty) {
        $inviteNotice = ['bg-amber-50 border-amber-200 text-amber-800',
            'Type at least one email address.'];
    } else {
        $msg = 'Nothing sent — ' . ($skipped ? 'skipped ' . implode(' and ', $skipped) : 'no usable address')
            . '.';
        $inviteNotice = ['bg-amber-50 border-amber-200 text-amber-800', $msg];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $wishletName ?> — Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen antialiased"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
<?php include __DIR__ . '/partials/nav.php'; ?>

<main class="max-w-3xl mx-auto px-4 py-8">

    <?php if ($inviteNotice): ?>
        <div class="mb-5 px-4 py-3 rounded-xl border text-sm <?= $inviteNotice[0] ?>" data-invite-banner>
            <?= htmlspecialchars($inviteNotice[1], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>


    <!-- Header -->
    <div class="flex items-center justify-between gap-4 mb-6">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight truncate"><?= $wishletName ?></h1>
                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-green-100 text-green-800">
                    <?= count($items) ?>
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                <?= $eventLabel ?><?php if ($dateLabel): ?> · <?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
        </div>
        <!-- CHANGED: was a single <a> — now a flex group with a delete-group button -->
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" id="group-delete-open"
                    class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 border border-slate-200 transition"
                    title="Delete this group" aria-label="Delete this group">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
            <a href="<?= htmlspecialchars(url('santa.view', ['id' => $wishletId]), ENT_QUOTES, 'UTF-8') ?>"
               class="bg-purple-50 hover:bg-purple-100 text-purple-700 font-semibold px-3 py-2 rounded-xl border border-purple-200 shadow-sm text-sm transition">
                Secret Santa
            </a>
            <!-- NEW: Share button -->
            <button type="button" id="share-open"
                    class="p-2 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 border border-slate-200 transition"
                    title="Share this group" aria-label="Share this group">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M8.59 13.51l6.83 3.98m-.01-10.98l-6.82 3.97M19 7a2 2 0 11-4 0 2 2 0 014 0zM7 12a2 2 0 11-4 0 2 2 0 014 0zm12 5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </button>
            <a href="<?= htmlspecialchars(url('dashboard'), ENT_QUOTES, 'UTF-8') ?>"
               class="bg-white hover:bg-slate-100 text-slate-700 font-semibold px-4 py-2 rounded-xl border border-slate-200 shadow-sm text-sm transition">
                &larr; Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Item rows -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden divide-y divide-slate-100">
        <?php if (empty($items)): ?>
            <p class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 border-b border-dashed border-slate-200 m-4 rounded-xl">
                No items in this group yet. Save something with the bookmarklet,
                then assign it to this group from the dashboard.
            </p>
        <?php else: ?>
            <?php foreach ($items as $item):
                $itemId    = (int) $item['id'];
                $itemName  = htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8');
                $hasUrl    = !empty($item['product_url']);
                $itemUrl   = $hasUrl ? htmlspecialchars((string) $item['product_url'], ENT_QUOTES, 'UTF-8') : '';
                $price     = trim((string) ($item['price'] ?? ''));
                $priceHtml = $price !== ''
                    ? ($price[0] === '$' ? htmlspecialchars($price, ENT_QUOTES, 'UTF-8') : '$' . htmlspecialchars($price, ENT_QUOTES, 'UTF-8'))
                    : '';
                $updateUrl = htmlspecialchars(url('item.update', ['id' => $itemId]), ENT_QUOTES, 'UTF-8');
                $deleteUrl = htmlspecialchars(url('item.delete', ['id' => $itemId]), ENT_QUOTES, 'UTF-8');
            ?>
                <div class="p-4 hover:bg-slate-50 transition">
                    <div class="flex items-center gap-4">
                        <!-- Thumbnail -->
                        <div class="shrink-0 w-14 h-14 rounded-lg border border-slate-200 bg-slate-100 flex items-center justify-center overflow-hidden">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="<?= htmlspecialchars((string) $item['image_url'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="" loading="lazy"
                                     class="w-full h-full object-cover"
                                     onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                                <span class="hidden text-slate-400">🎁</span>
                            <?php else: ?>
                                <span class="text-slate-400">🎁</span>
                            <?php endif; ?>
                        </div>

                        <!-- Name / meta -->
                        <div class="min-w-0 flex-1">
                            <?php if ($hasUrl): ?>
                                <a href="<?= $itemUrl ?>" target="_blank" rel="noopener noreferrer"
                                   class="font-medium text-green-700 hover:underline block truncate">
                                    <?= $itemName ?> <span class="text-xs">&nearr;</span>
                                </a>
                            <?php else: ?>
                                <span class="font-medium text-slate-700 block truncate"><?= $itemName ?></span>
                            <?php endif; ?>
                            <p class="text-xs text-slate-400 mt-0.5">
                                <?php if ($priceHtml !== ''): ?>
                                    <span class="text-slate-600 font-semibold"><?= $priceHtml ?></span>
                                    &middot;
                                <?php endif; ?>
                                Added on <?= date('M j, Y', strtotime($item['created_at'])) ?>
                            </p>
                        </div>

                        <!-- Edit toggle -->
                        <button type="button"
                                onclick="document.getElementById('edit-form-<?= $itemId ?>').classList.toggle('hidden');"
                                class="shrink-0 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                            Edit
                        </button>

                        <!-- Delete (opens the shared modal) -->
                        <button type="button"
                                data-delete-open
                                data-item-name="<?= $itemName ?>"
                                data-delete-url="<?= $deleteUrl ?>"
                                title="Remove item" aria-label="Remove <?= $itemName ?>"
                                class="shrink-0 p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Inline edit form -->
                    <form method="POST" action="<?= $updateUrl ?>" id="edit-form-<?= $itemId ?>"
                          class="hidden mt-4 space-y-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
                        <?= csrf_field() ?>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1" for="item-name-<?= $itemId ?>">Item Name</label>
                            <input type="text" id="item-name-<?= $itemId ?>" name="item_name" required maxlength="200"
                                   value="<?= $itemName ?>"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1" for="item-price-<?= $itemId ?>">Price (optional)</label>
                            <input type="text" id="item-price-<?= $itemId ?>" name="price" maxlength="50"
                                   value="<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 49.99"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1" for="item-wishlet-<?= $itemId ?>">Wishlet Group</label>
                            <select id="item-wishlet-<?= $itemId ?>" name="wishlet_id"
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                <option value="">Unassigned</option>
                                <?php foreach ($wishlets as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>" <?= ((int) $g['id'] === $wishletId) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $g['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <button type="submit"
                                    class="px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition">
                                Save Changes
                            </button>
                            <button type="button"
                                    onclick="document.getElementById('edit-form-<?= $itemId ?>').classList.add('hidden');"
                                    class="px-4 py-2 text-sm font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<!-- Delete confirmation modal (single shared instance, Flowbite-style markup) -->
<div id="delete-modal" class="hidden fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
    <!-- Backdrop (click to close) -->
    <div class="absolute inset-0 bg-slate-900/50" data-modal-close></div>

    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200">
            <!-- Header -->
            <div class="flex items-start justify-between p-4 border-b border-slate-200 rounded-t">
                <h3 id="delete-modal-title" class="text-lg font-semibold text-slate-900">Remove item</h3>
                <button type="button" data-modal-close
                        class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg p-1.5 transition"
                        aria-label="Close">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="p-5">
                <p class="text-sm text-slate-700">
                    Remove <span id="delete-item-name" class="font-semibold text-slate-900"></span> from your wishlet?
                </p>
                <p class="text-xs text-slate-500 mt-2">The item is removed from all lists. It can be restored from the database.</p>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-2 p-4 border-t border-slate-200 rounded-b">
                <button type="button" data-modal-close id="delete-cancel"
                        class="px-4 py-2 text-sm font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition">
                    Cancel
                </button>
                <form id="delete-form" method="POST" action="">
                    <?= csrf_field() ?>
                    <!-- Tells the handler which group page to return to -->
                    <input type="hidden" name="return_to" value="<?= $wishletId ?>">
                    <button type="submit"
                            class="px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-lg transition">
                        Yes, remove item
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- NEW: Delete GROUP confirmation modal -->
<div id="group-delete-modal" class="hidden fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="group-delete-title">
    <div class="absolute inset-0 bg-slate-900/50" data-gmodal-close></div>

    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200">
            <!-- Header -->
            <div class="flex items-start justify-between p-4 border-b border-slate-200 rounded-t">
                <h3 id="group-delete-title" class="text-lg font-semibold text-slate-900">Delete group</h3>
                <button type="button" data-gmodal-close aria-label="Close"
                        class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg p-1.5 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="<?= htmlspecialchars(url('wishlet.delete', ['id' => $wishletId]), ENT_QUOTES, 'UTF-8') ?>">
                <?= csrf_field() ?>
                <!-- Body -->
                <div class="p-5 space-y-3">
                    <?php if (empty($items)): ?>
                        <p class="text-sm text-slate-700">
                            Delete <span class="font-semibold text-slate-900"><?= $wishletName ?></span>?
                            This group is empty.
                        </p>
                        <p class="text-xs text-slate-500">The group is removed from all lists and can be restored from the database.</p>
                    <?php else: ?>
                        <p class="text-sm text-slate-700">
                            <span class="font-semibold text-slate-900"><?= $wishletName ?></span> still has
                            <span class="font-semibold"><?= count($items) ?></span> item<?= count($items) === 1 ? '' : 's' ?>.
                            Choose where they should go:
                        </p>
                        <div>
                            <label for="move-to-select" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Move items to</label>
                            <select id="move-to-select" name="move_to"
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                <option value="">Unassigned (no group)</option>
                                <?php foreach ($wishlets as $g): ?>
                                    <?php if ((int) $g['id'] === $wishletId) { continue; } ?>
                                    <option value="<?= (int) $g['id'] ?>"><?= htmlspecialchars((string) $g['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="text-xs text-slate-500">The group is deleted afterwards and can be restored from the database.</p>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-end gap-2 p-4 border-t border-slate-200 rounded-b">
                    <button type="button" data-gmodal-close id="group-delete-cancel"
                            class="px-4 py-2 text-sm font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-semibold bg-red-600 hover:bg-red-700 text-white rounded-lg transition">
                        Yes, delete group
                    </button>
                    
                </div>
            </form>
        </div>
    </div>
</div>

<!-- NEW: Share modal -->
<div id="share-modal" class="hidden fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="share-title">
    <div class="absolute inset-0 bg-slate-900/50" data-share-close></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200">
            <div class="flex items-start justify-between p-4 border-b border-slate-200 rounded-t">
                <h3 id="share-title" class="text-lg font-semibold text-slate-900">Share this wishlet</h3>
                <button type="button" data-share-close aria-label="Close"
                        class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg p-1.5 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-5 space-y-3">
                <p class="text-sm text-slate-600">Anyone with this link can view the gift list. They log in to reserve gifts.</p>
                <div class="flex items-center gap-2">
                    <input type="text" readonly id="share-url"
                           value="<?= htmlspecialchars($shareUrl, ENT_QUOTES, 'UTF-8') ?>"
                           onclick="this.select()"
                           class="flex-1 px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600">
                    <button type="button" id="share-copy"
                            class="px-3 py-2 text-xs font-semibold bg-slate-900 text-white rounded-lg hover:bg-slate-700 transition">
                        Copy
                    </button>
                </div>
                <hr class="border-slate-200">
                <form method="POST" action="<?= htmlspecialchars(url('wishlet.invite', ['id' => $wishletId]), ENT_QUOTES, 'UTF-8') ?>"
                      class="space-y-2">
                    <?= csrf_field() ?>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Invite by email
                    </label>
                    <div id="invite-rows" class="space-y-2">
                        <div class="flex items-center gap-2" data-invite-row>
                            <input type="email" name="email[]" required
                                   placeholder="friend@example.com"
                                   class="flex-1 px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <button type="button" data-invite-remove aria-label="Remove this address"
                                    class="shrink-0 p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 border border-slate-200 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <button type="button" id="invite-add"
                                class="text-xs font-semibold text-blue-600 hover:text-blue-700 hover:underline disabled:text-slate-400 disabled:no-underline">
                            + Add another
                        </button>
                        <button type="submit"
                                class="shrink-0 px-3 py-2 text-xs font-semibold bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            Send
                        </button>
                    </div>
                    <p class="text-xs text-slate-500">They get a link to this list. No account needed to look.</p>
                </form>

                <template id="invite-row-template">
                    <div class="flex items-center gap-2" data-invite-row>
                        <input type="email" name="email[]"
                               placeholder="friend@example.com"
                               class="flex-1 px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <button type="button" data-invite-remove aria-label="Remove this address"
                                class="shrink-0 p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 border border-slate-200 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </template>

                <?php if ($invites): ?>
                    <hr class="border-slate-200">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">
                            Invitations <span class="font-normal text-slate-400">(<?= count($invites) ?>)</span>
                        </p>
                        <ul class="max-h-52 overflow-y-auto divide-y divide-slate-100">
                            <?php foreach ($invites as $inv):
                                $invEmail    = (string) $inv['email'];
                                $opened      = !empty($inv['accepted_at']);
                                $claimed     = (int) $inv['claimed_count'];
                                $forwarded   = $opened
                                    && !empty($inv['accepted_by_email'])
                                    && strcasecmp((string) $inv['accepted_by_email'], $invEmail) !== 0;
                                $when        = $opened ? $inv['accepted_at'] : $inv['created_at'];
                            ?>
                                <li class="py-2 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm text-slate-700 truncate"><?= htmlspecialchars($invEmail, ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-slate-400">
                                            <?php if ($opened): ?>
                                                Opened <?= htmlspecialchars(date('M j', strtotime((string) $when)), ENT_QUOTES, 'UTF-8') ?>
                                                <?php if ($forwarded): ?>
                                                    by <?= htmlspecialchars((string) $inv['accepted_by_email'], ENT_QUOTES, 'UTF-8') ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                Sent <?= htmlspecialchars(date('M j', strtotime((string) $when)), ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                            <?php if ($claimed > 0): ?>
                                                · <?= $claimed ?> reserved
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <span class="shrink-0 mt-0.5 px-2 py-0.5 text-xs font-semibold rounded-full <?= $opened
                                        ? 'bg-emerald-100 text-emerald-800'
                                        : 'bg-slate-100 text-slate-600' ?>">
                                        <?= $opened ? 'opened' : 'sent' ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <hr class="border-slate-200">
                <form method="POST" action="<?= htmlspecialchars(url('wishlet.share', ['id' => $wishletId]), ENT_QUOTES, 'UTF-8') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rotate">
                    <button type="submit"
                            class="text-xs font-semibold text-red-600 hover:text-red-700 hover:underline">
                        Disable this link and generate a new one
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal    = document.getElementById('delete-modal');
    var form     = document.getElementById('delete-form');
    var nameSlot = document.getElementById('delete-item-name');
    var cancel   = document.getElementById('delete-cancel');
    var lastFocus = null;

    function openModal(btn) {
        nameSlot.textContent = btn.dataset.itemName || 'this item';
        form.action = btn.dataset.deleteUrl;
        lastFocus = btn;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        cancel.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (lastFocus) { lastFocus.focus(); }
    }

    document.querySelectorAll('[data-delete-open]').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
    });
    modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

       // NEW: share modal
    var sModal = document.getElementById('share-modal');
    var sOpen  = document.getElementById('share-open');
    var sCopy  = document.getElementById('share-copy');

    // Clipboard API needs a secure context (HTTPS/localhost).
    // Fall back to execCommand for plain-HTTP dev hosts like wishlet.test.
    function copyToClipboard(text, done) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
            return;
        }
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
        } catch (e) {
            input.select(); // last resort: leave the text selected for manual Ctrl+C
        }
        document.body.removeChild(ta);
        done();
    }

    if (sOpen) {
        sOpen.addEventListener('click', function () {
            sModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
        sModal.querySelectorAll('[data-share-close]').forEach(function (el) {
            el.addEventListener('click', closeShareModal);
        });
        sCopy.addEventListener('click', function () {
            var input = document.getElementById('share-url');
            copyToClipboard(input.value, function () {
                sCopy.textContent = 'Copied!';
                setTimeout(function () { sCopy.textContent = 'Copy'; }, 1500);
            });
        });
    }
    // Coming back from the invite form (?invite=sent|invalid|...) — reopen the
    // modal so the result banner and the new row are visible without hunting for
    // the share button.
    if (document.querySelector('[data-invite-banner]')) {
        sModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    // Invite rows: one field per address, "+ Add another" appends, × removes.
    // Cap matches the server's (10 per send) so the UI never lets you queue work
    // the handler will silently drop.
    var inviteRows = document.getElementById('invite-rows');
    var inviteAdd  = document.getElementById('invite-add');
    var inviteTpl  = document.getElementById('invite-row-template');
    var INVITE_MAX = 10;

    function refreshInviteRows() {
        if (!inviteRows) return;
        var rows = inviteRows.querySelectorAll('[data-invite-row]');
        rows.forEach(function (row) {
            var btn = row.querySelector('[data-invite-remove]');
            // The only remaining row keeps its × hidden but still occupies space,
            // so the inputs stay aligned.
            if (btn) btn.classList.toggle('invisible', rows.length === 1);
        });
        if (inviteAdd) {
            inviteAdd.disabled = rows.length >= INVITE_MAX;
        }
    }

    if (inviteRows && inviteAdd && inviteTpl) {
        inviteAdd.addEventListener('click', function () {
            if (inviteRows.querySelectorAll('[data-invite-row]').length >= INVITE_MAX) return;
            var node = inviteTpl.content.firstElementChild.cloneNode(true);
            inviteRows.appendChild(node);
            var input = node.querySelector('input');
            if (input) input.focus();
            refreshInviteRows();
        });

        inviteRows.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-invite-remove]');
            if (!btn) return;
            if (inviteRows.querySelectorAll('[data-invite-row]').length <= 1) return;
            btn.closest('[data-invite-row]').remove();
            refreshInviteRows();
        });

        refreshInviteRows();
    }

    function closeShareModal() {
        sModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    // NEW: group-delete modal wiring
    var gModal  = document.getElementById('group-delete-modal');
    var gOpen   = document.getElementById('group-delete-open');
    var gCancel = document.getElementById('group-delete-cancel');

    function openGroupModal() {
        gModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        gCancel.focus();
    }

    function closeGroupModal() {
        gModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (gOpen) { gOpen.focus(); }
    }

    if (gOpen) {
        gOpen.addEventListener('click', openGroupModal);
        gModal.querySelectorAll('[data-gmodal-close]').forEach(function (el) {
            el.addEventListener('click', closeGroupModal);
        });
    }

    // CHANGED: Escape closes whichever modal is open
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        if (!modal.classList.contains('hidden')) { closeModal(); }
        if (!gModal.classList.contains('hidden')) { closeGroupModal(); }
        if (!sModal.classList.contains('hidden')) { closeShareModal(); }
    });
})();
</script>
</body>
</html>