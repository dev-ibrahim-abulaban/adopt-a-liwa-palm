<?php

return [
    // What the same dates fetch when sold in bulk, per kg, for the income
    // comparison. About AED 6/kg per The National's report on the Liwa date
    // auction. Set it to the family's own figure once known.
    'bulk_price_aed_per_kg' => (float) env('BULK_PRICE_AED_PER_KG', 6),

    // Base URL printed in palm QR codes, e.g. the deployed site.
    'public_url' => env('PALM_PUBLIC_URL', env('APP_URL')),

    // Language in QR links: ar suits most festival visitors, judges use en.
    'qr_locale' => env('PALM_QR_LOCALE', 'ar'),
];
