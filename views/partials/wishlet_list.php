<?php
$base = $base ?? (function_exists('appBasePath') ? appBasePath() : '');
$activeWishletId = isset($activeWishletId) ? (int) $activeWishletId : 0;
$userWishlets = $userWishlets ?? [];
?>
<div id="wishlet-groups-list" class="flex flex-col space-y-2 mt-4">
    <!-- 1. Place the virtual "Unassigned Items" card here, before the real wishlet group cards -->
    <div role="button"
         tabindex="0"
         data-wishlet-card
         data-wishlet-id="unassigned"
         data-filter-url="<?= htmlspecialchars(($base ?? '') . '/wishlist-items-partial?wishlet_id=unassigned', ENT_QUOTES, 'UTF-8') ?>"
         data-selected="<?= !empty($isUnassignedFilter) ? 'true' : 'false' ?>"
         onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"
         class="w-full cursor-pointer rounded-xl border px-4 py-3 transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 <?= !empty($isUnassignedFilter) ? 'border-emerald-500 bg-emerald-50/40 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300' ?>">

        <div class="min-w-0 flex items-center gap-3 flex-1">
            <span data-wishlet-check
                  class="shrink-0 w-5 h-5 rounded-full flex items-center justify-center border transition <?= !empty($isUnassignedFilter) ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' ?>"
                  aria-hidden="true">
                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                </svg>
            </span>

            <span class="font-semibold text-slate-900 truncate">
                Unassigned Items
            </span>

            <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-amber-50 text-amber-700">
                No event yet
            </span>
        </div>
        <a href="<?= htmlspecialchars(($base ?? '') . '/unassigned', ENT_QUOTES, 'UTF-8') ?>"
           onclick="event.stopPropagation();"
           onkeydown="event.stopPropagation();"
           class="shrink-0 inline-flex items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
            <span>Manage Unassigned</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
    <?php if (empty($userWishlets)): ?>
        <p class="text-sm text-slate-500 italic py-4 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
            No wishlet groups yet. Create one above to organize items by event.
        </p>
    <?php else: ?>
        <?php foreach ($userWishlets as $group): ?>
            <?php
            $gid = (int) $group['id'];
            $isSelected = ($activeWishletId === $gid);
            $filterUrl = $base . '/wishlist-items-partial?wishlet_id=' . $gid;
            $viewUrl = $base . '/wishlist/' . $gid;
            $eventLabel = str_replace('_', ' ', ucfirst((string) ($group['event_type'] ?? 'general')));
            ?>
            <div role="button"
                 tabindex="0"
                 data-wishlet-card
                 data-wishlet-id="<?= $gid ?>"
                 data-filter-url="<?= htmlspecialchars($filterUrl, ENT_QUOTES, 'UTF-8') ?>"
                 data-selected="<?= $isSelected ? 'true' : 'false' ?>"
                 onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"
                 class="w-full cursor-pointer rounded-xl border px-4 py-3 transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 <?= $isSelected ? 'border-emerald-500 bg-emerald-50/40 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-slate-300' ?>">

                <!-- Left: Green Checkmark + Name + Event Type + Date -->
                <div class="min-w-0 flex items-center gap-3 flex-1">
                    <span data-wishlet-check
                          class="shrink-0 w-5 h-5 rounded-full flex items-center justify-center border transition <?= $isSelected ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' ?>"
                          aria-hidden="true">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                        </svg>
                    </span>

                    <span class="font-semibold text-slate-900 truncate">
                        <?= htmlspecialchars($group['name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                        <?= htmlspecialchars($eventLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <?php if (!empty($group['event_date'])): ?>
                        <span class="shrink-0 text-xs text-slate-500 whitespace-nowrap">
                            <?= htmlspecialchars($group['event_date'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Right: Navigate to /wishlist/{id} -->
                <div class="shrink-0 flex items-center gap-2 self-end sm:self-center">
                    <a href="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>"
                       onclick="event.stopPropagation();"
                       class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition whitespace-nowrap">
                        <span>Open Wishlet</span>
                       
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>