<?php
// views/family.php
// Expects: $circle (null when none), $isOwner, $members, $lists, $flash,
//          $signInCode, $signInUrl, $userName, $wishlistCount, $pinCount, $userId

$esc  = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');

$initial = static function (string $name): string {
    $name = trim($name);
    return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
};

$fullName = static function (array $member): string {
    $first = trim((string) ($member['first_name'] ?? ''));
    $last  = trim((string) ($member['last_name'] ?? ''));
    return $first . ($last !== '' ? ' ' . $last : '');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Circle - Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen"
      hx-headers='<?= json_encode(['X-CSRF-Token' => csrf_token()], JSON_HEX_APOS | JSON_HEX_TAG) ?>'>
    <?php include __DIR__ . '/partials/nav.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-8 space-y-6">

        <?php if ($flash): ?>
            <div class="px-4 py-3 rounded-xl border text-sm <?= $flash['kind'] === 'error'
                ? 'bg-red-50 border-red-200 text-red-800'
                : ($flash['kind'] === 'warn'
                    ? 'bg-amber-50 border-amber-200 text-amber-800'
                    : 'bg-emerald-50 border-emerald-200 text-emerald-800') ?>">
                <?= $esc($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($circle === null): ?>

            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
                <h1 class="text-2xl font-bold text-slate-900">Create a family circle</h1>
                <p class="text-sm text-slate-600 mt-2 max-w-xl">
                    Anyone in the family gets their own Wishlet account without an email address —
                    kids, grandparents, the uncle who never checks his inbox. They sign in with one
                    family code and a PIN, so nobody has to remember a password, and you never have
                    to hand out your own login.
                </p>

                <form method="POST" action="<?= $esc(url('family.create')) ?>" class="mt-6 flex flex-col sm:flex-row gap-3 sm:items-end">
                    <?= csrf_field() ?>
                    <div class="flex-1">
                        <label for="family-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Family name
                        </label>
                        <input id="family-name" name="name" type="text" maxlength="80"
                               placeholder="The Smiths"
                               class="w-full px-4 py-2.5 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm">
                    </div>
                    <button type="submit"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm shadow-sm transition">
                        Create family circle
                    </button>
                </form>

                <p class="text-xs text-slate-500 mt-5">
                    Already have a code?
                    <a href="<?= $esc(url('family.signin')) ?>" class="font-semibold text-emerald-700 hover:underline">
                        Sign in with a family code
                    </a>
                </p>
            </section>

        <?php else: ?>

            <header class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900"><?= $esc($circle['name']) ?></h1>
                    <p class="text-sm text-slate-500 mt-1">
                        <?= count($members) ?> member<?= count($members) === 1 ? '' : 's' ?>
                        <?php if ($isOwner): ?>
                            · <?= $pinCount ?> with a PIN
                        <?php else: ?>
                            · you are signed in as <?= $esc($userName) ?>
                        <?php endif; ?>
                    </p>
                </div>
                <a href="<?= $base ?>/"
                   class="text-sm font-medium text-slate-600 hover:text-slate-900 px-3 py-2 rounded-lg border border-slate-200 bg-white">
                    Back to Dashboard
                </a>
            </header>

            <?php if ($isOwner): ?>
                <section class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-800">Family sign-in code</h2>
                            <p class="text-xs text-emerald-700 mt-1">
                                Anyone in the family opens this link, types the code, taps their name,
                                then their PIN.
                            </p>
                        </div>
                        <a href="<?= $esc($signInUrl) ?>" target="_blank" rel="noopener"
                           class="text-xs font-semibold text-emerald-800 underline underline-offset-2">
                            <?= $esc($signInUrl) ?>
                        </a>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <span id="family-code"
                              class="font-mono text-2xl sm:text-3xl font-bold tracking-[0.2em] text-emerald-900 bg-white border border-emerald-200 rounded-xl px-5 py-2.5">
                            <?= $esc($signInCode) ?>
                        </span>
                        <button type="button" id="family-copy"
                                data-copy="<?= $esc($signInCode) ?>"
                                class="px-4 py-2.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 text-sm font-semibold hover:bg-emerald-100 transition">
                            Copy code
                        </button>
                        <span id="family-copy-note" class="text-xs text-emerald-700 hidden">Copied</span>
                    </div>

                    <p class="text-xs text-emerald-700/80 mt-3">
                        Treat the code like a house key: it only reveals first names, and everyone still
                        needs their own PIN.
                    </p>
                </section>
            <?php endif; ?>

            <section class="space-y-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600">Everyone's lists</h2>

                <ul class="space-y-3">
                    <?php foreach ($members as $member): ?>
                        <?php
                        $memberUserId = (int) $member['user_id'];
                        $isMe         = $memberUserId === $userId;
                        $memberLists  = $lists[$memberUserId] ?? [];
                        $locked       = !empty($member['pin_locked_until'])
                            && strtotime((string) $member['pin_locked_until']) > time();
                        ?>
                        <li class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                            <div class="flex items-start gap-4">
                                <div class="w-11 h-11 shrink-0 rounded-full bg-emerald-100 text-emerald-800 grid place-items-center font-bold">
                                    <?= $esc($initial((string) $member['first_name'])) ?>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-slate-900"><?= $esc($fullName($member)) ?></span>

                                        <?php if ($isMe): ?>
                                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-slate-900 text-white">You</span>
                                        <?php endif; ?>

                                        <?php
                                        $role       = (string) $member['role'];
                                        $roleLabel  = family_role_label($role);
                                        $roleStyles = $role === 'parent'
                                            ? 'bg-slate-100 text-slate-600'
                                            : ($role === 'child'
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : 'bg-indigo-100 text-indigo-800');
                                        ?>
                                        <span class="px-2 py-0.5 text-[11px] font-bold rounded-full <?= $roleStyles ?>"><?= $esc($roleLabel) ?></span>

                                        <?php if ($locked): ?>
                                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-100 text-amber-800">PIN locked</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($memberLists === []): ?>
                                        <p class="text-xs text-slate-400 mt-2 italic">No lists yet.</p>
                                    <?php else: ?>
                                        <div class="flex flex-wrap gap-2 mt-2">
                                            <?php foreach ($memberLists as $list): ?>
                                                <?php
                                                $href = $isMe
                                                    ? url('wishlet.view', ['id' => $list['id']])
                                                    : url('shared.view', ['token' => $list['share_token']]);
                                                ?>
                                                <a href="<?= $esc($href) ?>"
                                                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-white hover:border-emerald-300 text-sm text-slate-700 transition">
                                                    <span class="truncate max-w-[16rem]"><?= $esc($list['name']) ?></span>
                                                    <span class="text-xs font-semibold text-slate-500"><?= (int) $list['item_count'] ?></span>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($isOwner && $member['role'] !== 'parent'): ?>
                                <details class="mt-3 border-t border-slate-100 pt-3">
                                    <summary class="text-xs font-semibold text-slate-600 cursor-pointer hover:text-emerald-700">
                                        Rename, relabel or reset PIN
                                    </summary>

                                    <form method="POST"
                                          action="<?= $esc(url('family.member.edit', ['id' => $member['member_id']])) ?>"
                                          class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 items-end">
                                        <?= csrf_field() ?>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">First name</label>
                                            <input name="first_name" type="text" required maxlength="40"
                                                   value="<?= $esc($member['first_name']) ?>"
                                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Last name</label>
                                            <input name="last_name" type="text" maxlength="40"
                                                   value="<?= $esc($member['last_name']) ?>"
                                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Listed as</label>
                                            <select name="role"
                                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                                <option value="child" <?= $member['role'] === 'child' ? 'selected' : '' ?>>Child</option>
                                                <option value="adult" <?= $member['role'] === 'adult' ? 'selected' : '' ?>>Adult</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">New PIN</label>
                                            <input name="pin" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{4,6}"
                                                   placeholder="Optional"
                                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                        </div>
                                        <button type="submit"
                                                class="px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition">
                                            Save
                                        </button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <?php if ($isOwner): ?>
                <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-900">Add someone to the family</h2>
                    <p class="text-sm text-slate-600 mt-1">
                        No email needed — a child, a grandparent, an aunt. Pick a PIN together: 4 to 6
                        digits they can remember. "Listed as" only changes the label and how the Secret
                        Santa kids/adults rule treats them.
                    </p>

                    <form method="POST" action="<?= $esc(url('family.member.add')) ?>"
                          class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                        <?= csrf_field() ?>
                        <div>
                            <label for="member-first" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">First name</label>
                            <input id="member-first" name="first_name" type="text" required maxlength="40"
                                   class="w-full px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="member-last" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Last name</label>
                            <input id="member-last" name="last_name" type="text" maxlength="40" placeholder="Optional"
                                   class="w-full px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="member-role" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Listed as</label>
                            <select id="member-role" name="role"
                                    class="w-full px-4 py-2.5 rounded-lg border border-slate-200 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                <option value="child">Child</option>
                                <option value="adult">Adult</option>
                            </select>
                        </div>
                        <div>
                            <label for="member-pin" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">PIN</label>
                            <input id="member-pin" name="pin" type="text" inputmode="numeric" required
                                   maxlength="6" pattern="[0-9]{4,6}" placeholder="4-6 digits"
                                   class="w-full px-4 py-2.5 rounded-lg border border-slate-200 text-sm tracking-widest focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        </div>
                        <button type="submit"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-5 py-2.5 rounded-lg text-sm shadow-sm transition">
                            Add member
                        </button>
                    </form>
                </section>
            <?php endif; ?>

        <?php endif; ?>
    </main>

    <script>
        (function () {
            var btn  = document.getElementById('family-copy');
            var note = document.getElementById('family-copy-note');
            if (!btn) return;

            // Same fallback as the Share modal: the Clipboard API needs a secure
            // context, and wishlet.test is plain HTTP in dev.
            function copy(text, done) {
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
                try { document.execCommand('copy'); } catch (e) { /* manual copy */ }
                document.body.removeChild(ta);
                done();
            }

            btn.addEventListener('click', function () {
                copy(btn.getAttribute('data-copy') || '', function () {
                    if (!note) return;
                    note.classList.remove('hidden');
                    setTimeout(function () { note.classList.add('hidden'); }, 2000);
                });
            });
        })();
    </script>
</body>
</html>
