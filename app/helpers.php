<?php
// app/helpers.php
// Shared helpers. The function_exists guard is safe HERE because this file
// contains nothing else — the definitions always execute before any caller.

if (!function_exists('routes')) {
    /** The route registry (loaded once). */
    function routes(): array
    {
        static $routes = null;
        if ($routes === null) {
            $routes = require __DIR__ . '/routes/registry.php';
        }
        return $routes;
    }
}

if (!function_exists('view')) {
    /** Absolute path to a view file: view('partials/nav.php'). */
    function view(string $file): string
    {
        return dirname(__DIR__) . '/views/' . $file;
    }
}

if (!function_exists('url')) {
    /**
     * Build an app URL from a route name.
     * url('wishlet.view', ['id' => 5])  →  '/wishlet/wishlist/5'
     * Query strings stay manual:        url('items.partial') . '?wishlet_id=3'
     */
        function url(string $name, array $params = []): string
        {
            $route = routes()[$name] ?? null;
            if ($route === null) {
                throw new InvalidArgumentException("Unknown route '{$name}'.");
            }
            $path = $route[1];

            // NEW: matches BOTH '{id}' and '{token:[a-f0-9]+}' (custom captures)
            foreach ($params as $key => $value) {
                $path = preg_replace(
                    '#\{' . preg_quote($key, '#') . '(?::[^}]+)?\}#',
                    rawurlencode((string) $value),
                    $path
                );
            }

            // Guard: any remaining placeholder = missing param (keep this!)
            if (preg_match('/\{[a-zA-Z_]+[:}]/', $path)) {
                throw new InvalidArgumentException("url('{$name}'): missing parameter(s) → {$path}");
            }

            return appBasePath() . $path;
        }
}

if (!function_exists('absoluteUrl')) {
    /**
     * Absolute URL for links that leave the app (emails, share links).
     * Pass whatever url() returned — the base path is already in it.
     *
     * This lives here, once, because three handlers each re-deriving
     * $scheme is exactly how shared_claim.php shipped "://wishlet.test/..."
     * in a real email: the variable was simply never defined there.
     */
    function absoluteUrl(string $path): string
    {
        $https  = $_SERVER['HTTPS'] ?? '';
        $scheme = ($https !== '' && $https !== 'off') ? 'https' : 'http';

        return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $path;
    }
}

if (!function_exists('person_short_name')) {
    /**
     * "Alex B" — enough to identify someone without printing a whole name.
     * Shared so the family roster and the Secret Santa draw agree on the shape.
     */
    function person_short_name(array $person): string
    {
        $first = trim((string) ($person['first_name'] ?? ''));
        $last  = trim((string) ($person['last_name'] ?? ''));

        if ($first === '') {
            return 'Someone';
        }

        return $first . ($last !== '' ? ' ' . mb_substr($last, 0, 1) . '.' : '');
    }
}

if (!function_exists('person_labels')) {
    /**
     * Unique display labels for a set of people, keyed by id.
     *
     * Names are how people are told apart on screen, and two people can share
     * one — a father and son, two cousins, a child named after a parent. In a
     * Secret Santa draw the label is the ONLY thing identifying a recipient, so
     * an ambiguous one is a real failure, not a cosmetic one.
     *
     * Labels escalate only as far as they must: first name + initial → full name
     * → account type → a number. A group where nobody collides keeps the short
     * form it always had, so this changes nothing for the common case.
     *
     * @param array $people rows with id, first_name, last_name, account_type
     * @return array<int,string> person id => label
     */
    function person_labels(array $people): array
    {
        $byId = [];
        foreach ($people as $person) {
            $byId[(int) $person['id']] = $person;
        }

        // Group by the short label. Two people can only collide there if they
        // share a first name and a last initial, so grouping is complete: a full
        // name that differs can never equal someone else's short label.
        $groups = [];
        foreach ($byId as $id => $person) {
            $groups[person_short_name($person)][] = $id;
        }

        $labels = [];

        foreach ($groups as $short => $ids) {
            if (count($ids) === 1) {
                $labels[$ids[0]] = $short;
                continue;
            }

            $fulls = [];
            $roles = [];
            foreach ($ids as $id) {
                $first = trim((string) ($byId[$id]['first_name'] ?? ''));
                $last  = trim((string) ($byId[$id]['last_name'] ?? ''));
                $fulls[$id] = trim($first . ' ' . $last);
                $roles[$id] = (($byId[$id]['account_type'] ?? 'adult') === 'child') ? 'child' : 'adult';
            }

            // Full names, when they actually differ — "Dom Jag" vs "Dom Jag Jr".
            if (!in_array('', $fulls, true) && count(array_unique($fulls)) === count($ids)) {
                foreach ($fulls as $id => $full) {
                    $labels[$id] = $full;
                }
                continue;
            }

            // Same full name. The role only helps when the roles differ; two
            // children called Mia would both read "Mia (child)".
            if (count(array_unique($roles)) === count($ids)) {
                foreach ($ids as $id) {
                    $labels[$id] = $short . ' (' . $roles[$id] . ')';
                }
                continue;
            }

            // Identical name and role: number them and stop being clever.
            $n = 1;
            foreach ($ids as $id) {
                $labels[$id] = $short . ' (' . $n . ')';
                $n++;
            }
        }

        return $labels;
    }
}

if (!function_exists('csrf_token')) {
    /**
     * One token per session, used by every state-changing route. Per-feature tokens
     * (claim_csrf, qs_csrf) were the old approach: they covered two features and left
     * seven POST handlers open, which is exactly the failure mode a "we have CSRF"
     * note in the docs hides.
     */
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /** Hidden input for plain forms. */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf" value="'
            . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('csrf_verify')) {
    /**
     * Abort with 419 unless the request carries the session token. Accepts a form
     * field, or an X-CSRF-Token header for HTMX — hx-post/hx-delete buttons outside
     * a form send no body, so they carry the token as a header via hx-headers on
     * <body> (see the layout views).
     */
    function csrf_verify(): void
    {
        $sent = (string) ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));

        if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
            // 419 is not in PHP's recognised status list, so http_response_code()
            // silently refuses it — set it through the header directly.
            header('HTTP/1.1 419 Session Expired', true, 419);
            exit('Session expired — reload the page and try again.');
        }
    }
}

if (!function_exists('affiliate_host_matches')) {
    /**
     * True when $host is $domain itself or a subdomain of it.
     * 'www.ebay.co.uk' matches 'ebay.co.uk'; 'notamazon.com' does NOT match 'amazon.com'.
     * (The old regex tested the whole URL, so 'someamazon.example.com' would
     * have been tagged — host-suffix matching fixes that.)
     */
    function affiliate_host_matches(string $host, string $domain): bool
    {
        $domain = strtolower($domain);
        return $host === $domain || substr($host, -(strlen($domain) + 1)) === '.' . $domain;
    }
}

if (!function_exists('affiliate_set_param')) {
    /** Append/overwrite a query parameter while preserving everything else. */
    function affiliate_set_param(string $url, string $key, string $value): string
    {
        $parsed = parse_url($url);
        $params = [];
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $params);
        }
        $params[$key] = $value;

        $scheme   = isset($parsed['scheme']) ? $parsed['scheme'] . '://' : 'https://';
        $host     = $parsed['host'] ?? '';
        $port     = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        $path     = $parsed['path'] ?? '';
        $query    = '?' . http_build_query($params);
        $fragment = isset($parsed['fragment']) ? '#' . $parsed['fragment'] : '';

        return $scheme . $host . $port . $path . $query . $fragment;
    }
}

if (!function_exists('applyAffiliate')) {
    /**
     * Tag $url for whichever affiliate program matches its host.
     * Rules live in app/affiliate_config.php; unmatched URLs pass through.
     */
    function applyAffiliate(string $url): string
    {
        // Normalize scheme-less input, same as the old Amazon-only version.
        if (!preg_match('~^(?:f|ht)tps?://~i', $url)) {
            $url = 'https://' . $url;
        }

        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/affiliate_config.php';
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return $url;
        }

        foreach ($config as $site) {
            $matched = false;
            foreach ($site['domains'] as $domain) {
                if (affiliate_host_matches($host, $domain)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                continue;
            }

            foreach ($site['skip_domains'] ?? [] as $skip) {
                if (affiliate_host_matches($host, $skip)) {
                    return $url;
                }
            }

            if ($site['type'] === 'param') {
                return affiliate_set_param($url, $site['param'], $site['value']);
            }
            if ($site['type'] === 'wrapper') {
                return str_replace('{url}', rawurlencode($url), $site['template']);
            }
        }

        return $url;
    }
}