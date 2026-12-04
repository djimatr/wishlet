<?php
// views/family_signin.php
// Expects: $step ('code'|'pin'), $error, $circle, $members, $selectedCode
// Guest page — no nav, because there is no account to navigate as yet.

$esc  = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$base = htmlspecialchars(appBasePath(), ENT_QUOTES, 'UTF-8');

$displayName = static function (array $member): string {
    $first = trim((string) ($member['first_name'] ?? ''));
    $last  = trim((string) ($member['last_name'] ?? ''));
    $initial = $last !== '' ? ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : '';
    return $first . $initial;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Sign In - Wishlet</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-6">

    <div class="w-full max-w-md">
        <div class="flex items-center justify-center gap-3 mb-6">
            <a href="<?= $base ?>/login" class="flex items-center gap-2.5">
                <img src="<?= $base ?>/images/logo.svg" alt="Wishlet" class="h-8 w-auto">
                <span class="text-xl font-bold tracking-tight text-slate-900">Wishlet</span>
            </a>
        </div>

        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-8">

            <?php if ($error !== ''): ?>
                <div class="mb-5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-sm text-red-800">
                    <?= $esc($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 'code'): ?>

                <h1 class="text-xl font-black text-slate-900 tracking-tight">Family sign in</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Type the family code from your sign-in card. No email, no password.
                </p>

                <form method="POST" action="<?= $esc(url('family.signin')) ?>" class="mt-6 space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="code">

                    <div>
                        <label for="family-code" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Family code
                        </label>
                        <input id="family-code" name="code" type="text" required autofocus
                               autocomplete="off" autocapitalize="characters" spellcheck="false"
                               maxlength="9" placeholder="ABCD-2345"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 font-mono text-xl tracking-[0.25em] text-center uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                    </div>

                    <button type="submit"
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 rounded-xl text-sm shadow-sm transition">
                        Find my family
                    </button>
                </form>

            <?php else: ?>

                <h1 class="text-xl font-black text-slate-900 tracking-tight">Who are you?</h1>
                <p class="text-sm text-slate-500 mt-1">
                    <?= $esc($circle['name'] ?? 'Your family') ?> — tap your name, then enter your PIN.
                </p>

                <form method="POST" action="<?= $esc(url('family.signin')) ?>" class="mt-6 space-y-5">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="pin">
                    <input type="hidden" name="code" value="<?= $esc($selectedCode) ?>">

                    <div class="grid grid-cols-2 gap-3">
                        <?php foreach ($members as $member): ?>
                            <label class="relative cursor-pointer">
                                <input type="radio" name="member" value="<?= (int) $member['member_id'] ?>"
                                       class="sr-only peer" required>
                                <div class="rounded-xl border-2 border-slate-200 px-3 py-4 text-center transition
                                            peer-checked:border-emerald-500 peer-checked:bg-emerald-50
                                            hover:border-slate-300">
                                    <div class="w-10 h-10 mx-auto rounded-full bg-emerald-100 text-emerald-800 grid place-items-center font-bold">
                                        <?= $esc(mb_strtoupper(mb_substr(trim((string) $member['first_name']), 0, 1))) ?>
                                    </div>
                                    <p class="mt-2 text-sm font-semibold text-slate-900 truncate">
                                        <?= $esc($labels[(int) $member['user_id']] ?? $displayName($member)) ?>
                                    </p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div>
                        <label for="pin" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Your PIN
                        </label>
                        <input id="pin" name="pin" type="password" required autofocus
                               inputmode="numeric" pattern="[0-9]{4,6}" maxlength="6"
                               autocomplete="off" placeholder="••••"
                               class="w-full px-4 py-3 rounded-xl border border-slate-200 text-2xl tracking-[0.4em] text-center focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                    </div>

                    <button type="submit"
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 rounded-xl text-sm shadow-sm transition">
                        Sign in
                    </button>
                </form>

                <p class="text-center text-xs text-slate-500 mt-5">
                    <a href="<?= $esc(url('family.signin')) ?>" class="font-semibold text-emerald-700 hover:underline">
                        Use a different family code
                    </a>
                </p>

            <?php endif; ?>
        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            Grown-up?
            <a href="<?= $base ?>/login" class="font-semibold text-slate-700 hover:underline">Sign in with email</a>
        </p>
    </div>

</body>
</html>
