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