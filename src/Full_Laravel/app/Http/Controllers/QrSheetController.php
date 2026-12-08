<?php

namespace App\Http\Controllers;

use App\Models\Palm;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\View\View;

/** A printable sheet with one QR code per palm, for the plates at the farm and the stall. */
class QrSheetController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(auth()->user()?->canAccessPanel(filament()->getPanel('admin')), 403);

        $base = rtrim(config('palm.public_url'), '/');
        $locale = request()->query('lang', config('palm.qr_locale'));
        $locale = in_array($locale, ['en', 'ar'], true) ? $locale : 'ar';
        $options = new QROptions(['outputBase64' => true, 'scale' => 8]);

        $palms = Palm::with('farm')->orderBy('farm_id')->orderBy('number')->get()->map(function (Palm $palm) use ($base, $locale, $options) {
            $url = "{$base}/{$locale}/palms/{$palm->slug}";

            // A new QRCode each time: render() adds to the data it already holds.
            return ['palm' => $palm, 'url' => $url, 'svg' => (new QRCode($options))->render($url)];
        });

        return view('qr-sheet', ['palms' => $palms, 'locale' => $locale]);
    }
}
