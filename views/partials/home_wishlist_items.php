<?php
$base = $base ?? (function_exists('appBasePath') ? appBasePath() : '');
$userWishlets = $userWishlets ?? [];

if (!empty($isUnassignedFilter)) {
    $emptyMessage = 'No unassigned items! Everything is attached to an event.';
} elseif (!empty($selectedWishletId)) {
    $emptyMessage = 'No gifts selected! Start shopping for this event...';
} else {
    $emptyMessage = 'Select a wishlet group to view its items.';
}
?>
<?php if (empty($wishlistItems)): ?>
    <li id="wishlist-empty-state" class="text-slate-400 text-sm italic py-8 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
        <?= htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8') ?>
    </li>
<?php else: ?>
    <?php foreach ($wishlistItems as $item): ?>
        <?php
        $itemId = (int) $item['id'];
        $itemName = htmlspecialchars((string) $item['item_name'], ENT_QUOTES, 'UTF-8');
        $assignUrl = htmlspecialchars($base . '/wishlist-items/' . $itemId . '/assign', ENT_QUOTES, 'UTF-8');
        ?>
        <li id="item-<?= $itemId ?>" class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-between gap-3 text-sm">
            <div class="min-w-0 flex-1">
                <?php if (!empty($item['product_url'])): ?>
                    <a href="<?= htmlspecialchars((string) $item['product_url'], ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="font-medium text-green-700 hover:underline flex items-center gap-1.5 truncate">
                        <span class="truncate"><?= $itemName ?></span>
                        <span class="text-xs shrink-0">🔗</span>
                    </a>
                <?php else: ?>
                    <span class="font-medium text-slate-700 truncate block"><?= $itemName ?></span>
                <?php endif; ?>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                <?php if (!empty($isUnassignedFilter)): ?>
                    <label for="assign-item-<?= $itemId ?>" class="sr-only">Assign <?= $itemName ?> to wishlet</label>
                    
                    <!-- <select id="assign-item-<?= $itemId ?>"
                            name="wishlet_id"
                            hx-post="<?= $assignUrl ?>"
                            hx-trigger="change"
                            hx-target="#wishlist-items"
                            hx-swap="outerHTML"
                            class="text-xs rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500 max-w-[150px]">
                        <option value="" selected disabled>Move to group...</option>
                        <?php foreach ($userWishlets as $group): ?>
                            <option value="<?= (int) $group['id'] ?>">
                                <?= htmlspecialchars((string) $group['name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select> -->
                <?php endif; ?>

                <button type="button"
                        title="Remove item"
                        aria-label="Remove <?= $itemName ?>"
                        data-delete-url="<?= htmlspecialchars($base . '/wishlist-items/' . $itemId, ENT_QUOTES, 'UTF-8') ?>"
                        data-item-name="<?= $itemName ?>"
                        onclick="openWishletDeleteModal(this)"
                        class="shrink-0 p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </div>
        </li>
    <?php endforeach; ?>
<?php endif; ?>