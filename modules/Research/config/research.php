<?php

return [
    'website' => [
        // No name, address or email here: this is sent to every website that is read.
        'user_agent' => 'AutoSalesResearchBot/1.0',
        // At most 5: the AI is told about pages P1 to P5.
        'max_pages' => 5,
        // Style files of the home page, read only to find its main colours.
        'max_style_files' => 2,
        'max_bytes' => 1_500_000,
        'max_characters' => 12000,
        'max_redirects' => 4,
        'connect_timeout_seconds' => 5,
        'timeout_seconds' => 12,
        'total_seconds' => 90,
        'pause_seconds' => 1,

        // Pages on these websites are not the business's own website, so they are never read.
        'not_own' => [
            'facebook.com', 'fb.com', 'instagram.com', 'linkedin.com', 'youtube.com', 'youtu.be', 'twitter.com', 'x.com',
            'whatsapp.com', 'wa.me', 'google.com', 'google.co.in', 'goo.gl', 'g.page', 'linktr.ee',
            'justdial.com', 'indiamart.com', 'tradeindia.com', 'exportersindia.com', 'sulekha.com',
            'zomato.com', 'swiggy.com', 'amazon.in', 'amazon.com', 'flipkart.com', 'meesho.com',
        ],
    ],

    'score' => [
        // Must add up to 100.
        'weights' => [
            'technology_gap' => 20,
            'business_potential' => 20,
            'buying_signals' => 15,
            'project_value' => 15,
            'competitive_gap' => 10,
            'decision_maker' => 10,
            'evidence_confidence' => 10,
        ],

        // The highest score a part can get when nothing in the dossier supports it.
        'unsupported_maximum' => 30,

        // Below this share of supported parts (by weight) more research is needed and nothing qualifies.
        'minimum_supported_weight' => 50,

        // Lowest total for each category. Anything lower is "not suitable".
        'categories' => [
            'high_priority' => 80,
            'strong' => 65,
            'potential' => 45,
            'low_priority' => 25,
        ],

        'qualify' => env('RESEARCH_QUALIFY_SCORE', 60),
    ],
];
