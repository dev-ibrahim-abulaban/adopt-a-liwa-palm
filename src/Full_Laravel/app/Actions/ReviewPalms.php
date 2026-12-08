<?php

namespace App\Actions;

use App\Models\Farm;
use App\Models\Palm;
use App\Support\Satellite\WebMercator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The owner checks the dots the satellite scan put on their farm before its
 * palms open for adoption: a dot that is not a palm is hidden, a palm the
 * scan missed is added, and then the owner confirms the list.
 * A rescan keeps all three decisions (see ScanFarm).
 */
class ReviewPalms
{
    /** A dot that is not a palm: hidden, never deleted, so a rescan does not bring it back. */
    public function hide(Palm $palm): void
    {
        if ($palm->adoptions()->exists()) {
            throw ValidationException::withMessages(['palm' => __('site.dash.review.adopted')]);
        }
        $palm->update(['hidden_at' => now()]);
    }

    /** A palm the scan missed, where the owner tapped. */
    public function add(Farm $farm, float $lat, float $lng): Palm
    {
        if (! is_array($farm->boundary) || ! WebMercator::inside($lat, $lng, $farm->boundary)) {
            throw ValidationException::withMessages(['lat' => __('site.dash.review.outside')]);
        }

        return DB::transaction(function () use ($farm, $lat, $lng) {
            foreach ($farm->palms()->whereNotNull('lat')->get(['id', 'lat', 'lng']) as $palm) {
                if (WebMercator::distance($lat, $lng, $palm->lat, $palm->lng) < ScanFarm::MATCH_M) {
                    throw ValidationException::withMessages(['lat' => __('site.dash.review.too_close')]);
                }
            }

            $number = (int) Palm::withoutGlobalScope('shown')->where('farm_id', $farm->id)->max('number') + 1;
            $code = sprintf('LW-%03d-%04d', $farm->id, $number);

            return Palm::create([
                'farm_id' => $farm->id,
                'number' => $number,
                'code' => $code,
                'slug' => strtolower($code),
                'variety_en' => 'Date palm',
                'variety_ar' => 'نخلة تمر',
                'lat' => round($lat, 7),
                'lng' => round($lng, 7),
                'source' => 'owner',
            ]);
        });
    }

    /** The owner says the dots are right: the palms open for adoption. */
    public function confirm(Farm $farm): void
    {
        $farm->update(['palms_reviewed_at' => now()]);
    }
}
