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
        $qr = new QRCode(new QROptions(['outputBase64' => true, 'scale' => 8]));

        $palms = Palm::orderBy('number')->get()->map(function (Palm $palm) use ($base, $locale, $qr) {
            $url = "{$base}/{$locale}/palms/{$palm->slug}";

            return ['palm' => $palm, 'url' => $url, 'svg' => $qr->render($url)];
        });

        return view('qr-sheet', ['palms' => $palms, 'locale' => $locale]);
    }
}
