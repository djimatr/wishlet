<?php
// app/affiliate_config.php
// Affiliate programs, matched by host. Add a block to support a new store.
//
// type 'param'   -> appends ?param=value (Amazon tag, eBay campid, ...)
// type 'wrapper' -> rebuilds the URL through a network redirect template;
//                   {url} is replaced with the rawurlencode()'d target.
//
// These IDs aren't secrets — they appear in every outbound link anyway —
// but swap in YOUR IDs from each program's dashboard.

return [
    'amazon' => [
        'domains' => [
            'amazon.com', 'amazon.ca', 'amazon.co.uk', 'amazon.de', 'amazon.fr',
            'amazon.es', 'amazon.it', 'amazon.com.au', 'amazon.co.jp',
            'amazon.in', 'amazon.com.mx', 'amazon.nl', 'amazon.se', 'amazon.ae',
        ],
        'skip_domains' => ['amzn.to'],   // shortlinks carry their own tracking
        'type'   => 'param',
        'param'  => 'tag',
        'value'  => 'yourtag-20',
    ],

    'ebay' => [
        'domains' => ['ebay.com', 'ebay.ca', 'ebay.co.uk', 'ebay.de', 'ebay.com.au'],
        'type'   => 'param',
        'param'  => 'campid',
        'value'  => 'YOUR_EBAY_CAMPAIGN_ID',   // eBay Partner Network → Campaign ID
    ],

    // Wrapper example: Etsy runs through Awin. Uncomment once you have real
    // awinmid/awinaffid values — until then Etsy links pass through untouched.
    // 'etsy' => [
    //     'domains'  => ['etsy.com'],
    //     'type'     => 'wrapper',
    //     'template' => 'https://www.awin1.com/cread.php?awinmid=XXXXX&awinaffid=YYYYY&ued={url}',
    // ],
];