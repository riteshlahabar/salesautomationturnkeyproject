<?php

return [

    /*
     * Websites many businesses share. Their domain (and any subdomain) never
     * identifies one business, so it is not used to find duplicates.
     */
    'shared_hosts' => [
        'facebook.com', 'fb.com', 'fb.me', 'instagram.com', 'linkedin.com', 'twitter.com', 'x.com',
        'youtube.com', 'youtu.be', 'whatsapp.com', 'wa.me', 't.me', 'telegram.me', 'pinterest.com',
        'google.com', 'google.co.in', 'goo.gl', 'g.page', 'g.co', 'page.link', 'linktr.ee', 'bit.ly',
        'justdial.com', 'jsdl.in', 'indiamart.com', 'tradeindia.com', 'exportersindia.com', 'sulekha.com',
        'amazon.in', 'amazon.com', 'flipkart.com', 'meesho.com', 'zomato.com', 'swiggy.com', 'practo.com',
        'magicbricks.com', '99acres.com', 'tripadvisor.com', 'tripadvisor.in', 'booking.com', 'makemytrip.com',
    ],

    /*
     * How alike two names in the same city must be (0 to 100) to be sent for review.
     */
    'similar_name_score' => 80,

    /*
     * Most businesses in one uploaded file.
     */
    'max_upload_rows' => 5000,

];
