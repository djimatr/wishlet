<?php
// app/helpers.php
// Shared helpers. The function_exists guard is safe HERE because this file
// contains nothing else — the definition always executes before any caller.

if (!function_exists('applyAmazonAffiliateTag')) {
    function applyAmazonAffiliateTag($url, $affiliateTag = 'yourtag-20')
    {
        if (!preg_match('~^(?:f|ht)tps?://~i', $url)) {
            $url = 'https://' . $url;
        }

        if (preg_match('/amazon\.[a-z\.]+/i', $url)) {
            $parsedUrl = parse_url($url);

            if (isset($parsedUrl['host']) && strpos($parsedUrl['host'], 'amzn.to') !== false) {
                return $url;
            }

            $queryParams = [];
            if (isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
            }

            $queryParams['tag'] = $affiliateTag;
            $parsedUrl['query'] = http_build_query($queryParams);

            $scheme   = isset($parsedUrl['scheme']) ? $parsedUrl['scheme'] . '://' : 'https://';
            $host     = $parsedUrl['host'] ?? '';
            $path     = $parsedUrl['path'] ?? '';
            $query    = isset($parsedUrl['query']) ? '?' . $parsedUrl['query'] : '';
            $fragment = isset($parsedUrl['fragment']) ? '#' . $parsedUrl['fragment'] : '';

            return $scheme . $host . $path . $query . $fragment;
        }

        return $url;
    }
}