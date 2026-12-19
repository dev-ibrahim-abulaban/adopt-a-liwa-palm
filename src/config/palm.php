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

    // The plan a newly approved farm starts with; the owner changes it in the dashboard (Plans).
    'default_plan' => [
        'price_aed' => (float) env('DEFAULT_PLAN_PRICE_AED', 100),
        'dates_kg' => (float) env('DEFAULT_PLAN_DATES_KG', 5),
    ],

    // Satellite imagery used to find each palm (palms:scan) and shown on the
    // map. Esri World Imagery for the pilot; any XYZ tile server works, such
    // as a licensed provider or a drone map served as tiles.
    'imagery' => [
        'name' => env('IMAGERY_NAME', 'Esri World Imagery'),
        'url' => env('IMAGERY_TILE_URL', 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'),
        'attribution' => env('IMAGERY_ATTRIBUTION', 'Imagery &copy; Esri, Maxar, Earthstar Geographics'),
        // Zoom used for scanning: 18 is about 0.55 m per pixel in Liwa.
        'zoom' => (int) env('IMAGERY_SCAN_ZOOM', 18),
        // Deepest zoom the tile server has real imagery for; the map zooms past it.
        'max_native_zoom' => (int) env('IMAGERY_MAX_NATIVE_ZOOM', 18),
    ],

    // Farm plots found on the imagery (php artisan plots:detect,
    // App\Support\Satellite\PlotDetector). The pilot strip is around Mezaira'a.
    'plots' => [
        // south,west,north,east
        'bbox' => env('PLOTS_BBOX', '23.145,53.735,23.19,53.82'),
        // Blocks of farms are found at zoom 16 (about 2.2 m per pixel) and
        // split into plots at the next zoom (about 1.1 m per pixel).
        'zoom' => (int) env('PLOTS_ZOOM', 16),
        'block_close_m' => (float) env('PLOTS_BLOCK_CLOSE_M', 25),
        'min_block_m2' => (float) env('PLOTS_MIN_BLOCK_M2', 6000),
        'min_cut_m' => (float) env('PLOTS_MIN_CUT_M', 4.5),
        'max_cut_m' => (float) env('PLOTS_MAX_CUT_M', 30),
        'min_side_m' => (float) env('PLOTS_MIN_SIDE_M', 35),
        'min_planted' => (float) env('PLOTS_MIN_PLANTED', 0.12),
        'max_plot_m2' => (float) env('PLOTS_MAX_PLOT_M2', 250000),
        'min_plot_m2' => (float) env('PLOTS_MIN_PLOT_M2', 3000),
        'max_aspect' => (float) env('PLOTS_MAX_ASPECT', 4),
    ],

    // Crown detection settings (App\Support\Satellite\PalmDetector).
    'detect' => [
        'crown_m' => (float) env('DETECT_CROWN_M', 5.5),
        'min_spacing_m' => (float) env('DETECT_MIN_SPACING_M', 4.5),
        'min_score' => (float) env('DETECT_MIN_SCORE', 30),
        'green_weight' => (float) env('DETECT_GREEN_WEIGHT', 2),
        'min_green' => (float) env('DETECT_MIN_GREEN', -6),
        'shadow_weight' => (float) env('DETECT_SHADOW_WEIGHT', 1.0),
        'min_contrast' => (float) env('DETECT_MIN_CONTRAST', 0.08),
    ],
];
