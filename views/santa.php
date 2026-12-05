<?php
$participants = $participants ?? [];
$exclusions   = $exclusions ?? [];
$status       = $status ?? ['total' => 0, 'notified' => 0, 'drawn_at' => null];
$wishlet      = $wishlet ?? ['id' => 0, 'name' => 'Wishlet'];
$familyCandidates = $familyCandidates ?? [];
$extraPlayerIds   = $extraPlayerIds ?? [];

$flash = $_SESSION['santa_flash'] ?? null;
unset($_SESSION['santa_flash']);

$esc = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');
$total     = (int) ($status['total'] ?? 0);
$notified  = (int) ($status['notified'] ?? 0);
$drawnAt   = !empty($status['drawn_at']) ? date('M j, Y g:i A', strtotime((string) $status['drawn_at'])) : null;
$canDraw   = count($participants) >= 2;

// Two people can share a name (a father and son, two cousins), and in a draw the
// label is the only thing identifying a recipient — so these escalate until they
// are unique. See person_labels().
$labels = person_labels(array_merge($participants, $familyCandidates));
$label  = static fn(array $person): string => $labels[(int) $person['id']] ?? person_short_name($person);

$hasChildren = false;
foreach ($participants as $p) {
    if (($p['account_type'] ?? 'adult') === 'child') {
        $hasChildren = true;
        break;
    }
}

$hasRules = false;
foreach ($exclusions as $row) {
    if (!empty($row)) {
        $hasRules = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secret Santa — <?= $esc($wishlet['name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen antialiased"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
    <?php include __DIR__ . '/partials/nav.php'; ?>

    <main class="max-w-3xl mx-auto px-4 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Secret Santa</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Organizing <strong><?= $esc($wishlet['name']) ?></strong>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= $esc(url('santa.mine')) ?>"
                   class="text-sm font-medium text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-200 bg-white">
                    My assignments
                </a>
                <a href="<?= $esc(url('wishlet.view', ['id' => $wishlet['id']])) ?>"
                   class="text-sm font-medium text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-200 bg-white">
                    &larr; Back to group
                </a>
            </div>
        </div>

        <section class="bg-purple-50 border border-purple-200 rounded-2xl p-5">
            <h2 class="text-sm font-bold uppercase tracking-wider text-purple-900">How to organize this</h2>
            <ol class="mt-3 space-y-2 text-sm text-purple-900">
                <li>
                    <strong>1. Get people in.</strong> Invite them from the group page. Each person must open
                    the invite <strong>while signed in</strong> — that is what adds them to the draw.
                    <a href="<?= $esc(url('wishlet.view', ['id' => $wishlet['id']])) ?>"
                       class="font-semibold underline hover:no-underline">Back to invite people &rarr;</a>
                </li>
                <li>
                    <strong>2. Check the circle.</strong> You are in it automatically, and so is anyone
                    who accepted an invite. Right now
                    <strong><?= count($participants) ?> participant<?= count($participants) === 1 ? '' : 's' ?></strong>
                    in this group. You need at least two before drawing.
                    <?php if ($familyCandidates !== []): ?>
                        Family members never accept an invite — they have no email — so add them under
                        <strong>Who's playing?</strong> below.
                    <?php endif; ?>
                </li>
                <li>
                    <strong>3. Set the rules and draw.</strong> Tick any pairs below who must not draw each
                    other, save, then press <strong>Run the draw</strong>. Everyone is emailed only their
                    own recipient — you won't see the full mapping here.
                </li>
            </ol>
        </section>

        <?php if ($flash): ?>
            <?php
            $flashClass = $flash['kind'] === 'error'
                ? 'bg-red-50 border-red-200 text-red-800'
                : ($flash['kind'] === 'warn'
                    ? 'bg-amber-50 border-amber-200 text-amber-800'
                    : 'bg-emerald-50 border-emerald-200 text-emerald-800');
            ?>
            <div class="px-4 py-3 rounded-xl border text-sm <?= $flashClass ?>">
                <?= $esc($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!$canDraw): ?>
            <div class="px-4 py-3 rounded-xl border text-sm bg-amber-50 border-amber-200 text-amber-800">
                You need at least two participants. Invite someone to this group and have them open the invite
                while signed in — accepted invitees join you automatically<?= $familyCandidates !== [] ? ', or tick a family member below' : '' ?>.
            </div>
        <?php endif; ?>

        <?php if ($familyCandidates !== []): ?>
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">Who's playing?</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        You and everyone who accepted an invite are always in the draw. Tick family members to
                        bring them in too — anyone without an email has no inbox, so their assignment is waiting
                        on their Santa page the moment they sign in.
                    </p>
                </div>

                <form method="POST" action="<?= $esc(url('santa.players', ['id' => $wishlet['id']])) ?>">
                    <?= csrf_field() ?>

                    <div class="px-5 py-4 flex flex-wrap gap-2">
                        <?php foreach ($familyCandidates as $candidate): ?>
                            <?php $inDraw = in_array((int) $candidate['id'], $extraPlayerIds, true); ?>
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-200 text-sm text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="players[]" value="<?= (int) $candidate['id'] ?>"
                                       <?= $inDraw ? 'checked' : '' ?>
                                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span><?= $esc($label($candidate)) ?></span>
                                <span class="text-[11px] uppercase tracking-wide text-slate-400">
                                    <?= $candidate['account_type'] === 'child' ? 'Child' : 'Adult' ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="px-5 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-slate-500">
                            Changing this never alters a draw that already ran — press <strong>Run the draw</strong>
                            afterwards to include them.
                        </p>
                        <button type="submit"
                                class="px-4 py-2 text-sm font-semibold bg-slate-700 hover:bg-slate-800 text-white rounded-lg transition">
                            Save players
                        </button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($hasChildren || $hasRules): ?>
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <h2 class="text-base font-bold text-slate-900">Quick rules</h2>
                <p class="text-xs text-slate-500 mt-1">
                    For the rules that are tedious to tick by hand. Everything they add still shows
                    up ticked below, so you can undo any single pair there.
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <?php if ($hasChildren): ?>
                        <form method="POST" action="<?= $esc(url('santa.preset', ['id' => $wishlet['id']])) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="preset" value="kids_adults">
                            <button type="submit"
                                    class="px-3 py-2 text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition">
                                Children never draw adults
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($hasRules): ?>
                        <form method="POST" action="<?= $esc(url('santa.preset', ['id' => $wishlet['id']])) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="preset" value="clear">
                            <button type="submit"
                                    onclick="return confirm('Remove every exclusion rule for this group?')"
                                    class="px-3 py-2 text-sm font-semibold text-red-700 bg-white hover:bg-red-50 border border-red-200 rounded-lg transition">
                                Clear all rules
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($hasChildren): ?>
                    <p class="text-xs text-slate-400 mt-3">
                        The children rule needs at least two of each. It also means the draw can no longer be
                        one big circle — children and adults will form their own, and the draw will tell you so.
                    </p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <form method="POST" action="<?= $esc(url('santa.exclusions', ['id' => $wishlet['id']])) ?>">
                <?= csrf_field() ?>
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">Who must not draw whom?</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Tick a name next to someone who must not draw them. Each tick blocks both
                        directions — selecting a pair once is enough. Leave everything unticked
                        if there are no restrictions.
                    </p>
                </div>

                <?php if (empty($participants)): ?>
                    <p class="text-sm text-slate-400 italic p-6 text-center">
                        No participants yet. Accepted invitees appear here automatically.
                    </p>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($participants as $p): ?>
                            <?php $giverId = (int) $p['id']; ?>
                            <div class="px-5 py-4 flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900"><?= $esc($label($p)) ?></p>
                                    <p class="text-xs text-slate-500 truncate">
                                        <?= !empty($p['email'])
                                            ? $esc($p['email'])
                                            : 'Family member — sees it on their Santa page' ?>
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($participants as $other): ?>
                                        <?php
                                        $otherId = (int) $other['id'];
                                        if ($otherId === $giverId) {
                                            continue;
                                        }
                                        $checked = !empty($exclusions[$giverId][$otherId]) ? 'checked' : '';
                                        ?>
                                        <label class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border border-slate-200 text-xs text-slate-600 hover:bg-slate-50 cursor-pointer">
                                            <input type="checkbox"
                                                   name="exclude[<?= $giverId ?>][]"
                                                   value="<?= $otherId ?>"
                                                   <?= $checked ?>
                                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                            <?= $esc($label($other)) ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="px-5 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="px-4 py-2 text-sm font-semibold bg-slate-700 hover:bg-slate-800 text-white rounded-lg transition">
                        Save
                    </button>
                </div>
            </form>
        </section>

        <?php if ($total > 0): ?>
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Draw complete</h2>
                        <p class="text-sm text-slate-500 mt-1">
                            Drawn <?= $esc($drawnAt) ?> · <?= $notified ?>/<?= $total ?> participants notified
                        </p>
                        <p class="text-xs text-slate-400 mt-1">
                            Assignments are private. Each giver sees only their own recipient on
                            <a href="<?= $esc(url('santa.mine')) ?>" class="underline">My assignments</a>.
                        </p>
                    </div>
                    <form method="POST" action="<?= $esc(url('santa.draw', ['id' => $wishlet['id']])) ?>"
                          class="flex flex-col items-end gap-2">
                        <?= csrf_field() ?>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="avoid_last" value="1"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            Don't repeat last draw's matches
                        </label>
                        <button type="submit"
                                onclick="return confirm('Run a new draw? This replaces and re-emails everyone’s assignment.')"
                                class="px-4 py-2 text-sm font-semibold bg-slate-700 hover:bg-slate-800 text-white rounded-lg transition">
                            Run a new draw
                        </button>
                    </form>
                </div>
            </section>
        <?php else: ?>
            <section class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5">
                <h2 class="text-base font-bold text-emerald-900">Step 4: run the draw</h2>
                <p class="text-sm text-emerald-800 mt-1">
                    Everyone above is in one circle. Nobody draws themselves, and nobody draws someone
                    you ticked. Each person sees only their own recipient — by email, or on their Santa page.
                </p>
                <form method="POST" action="<?= $esc(url('santa.draw', ['id' => $wishlet['id']])) ?>" class="mt-4">
                    <?= csrf_field() ?>
                    <button type="submit" <?= $canDraw ? '' : 'disabled' ?>
                            class="px-4 py-2 text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 text-white rounded-lg transition">
                        Run the draw
                    </button>
                </form>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
