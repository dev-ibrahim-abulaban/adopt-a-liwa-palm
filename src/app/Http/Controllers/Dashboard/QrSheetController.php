<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A printable sheet with one QR code per palm of one farm, for the plates at the farm and the stall. */
class QrSheetController extends Controller
{
    use ManagesFarms;

    public function __invoke(Request $request): View
    {
        $farms = $this->managedFarms($request->user())->get();
        abort_if($farms->isEmpty(), 404);
        $farm = $farms->firstWhere('id', $request->integer('farm')) ?? $farms->first();

        $base = rtrim(config('palm.public_url'), '/');
        $locale = in_array($request->query('lang'), ['en', 'ar'], true) ? $request->query('lang') : config('palm.qr_locale', 'ar');
        $options = new QROptions(['outputBase64' => true, 'scale' => 8]);

        $palms = $farm->palms()->orderBy('number')->get()->map(function ($palm) use ($base, $locale, $options) {
            $url = "{$base}/{$locale}/palms/{$palm->slug}";

            // A new QRCode each time: render() adds to the data it already holds.
            return ['palm' => $palm, 'url' => $url, 'svg' => (new QRCode($options))->render($url)];
        });

        return view('qr-sheet', ['palms' => $palms, 'locale' => $locale, 'farm' => $farm, 'farms' => $farms]);
    }
}
