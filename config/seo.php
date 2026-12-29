<?php

// Analytics and search-engine keys. Set in .env only (never stored in the database).
// On production run "php artisan config:cache" (or Admin → Settings → rebuild caches) after a change.
return [
    'google_analytics_id' => env('GOOGLE_ANALYTICS_ID'),        // G-XXXXXXXXXX
    'yandex_metrica_id'   => env('YANDEX_METRICA_ID'),          // counter number

    // Only the code from the verification <meta> tag, not the whole tag.
    'google_verification' => env('GOOGLE_SITE_VERIFICATION'),
    'yandex_verification' => env('YANDEX_VERIFICATION'),
    'bing_verification'   => env('BING_VERIFICATION'),
];
