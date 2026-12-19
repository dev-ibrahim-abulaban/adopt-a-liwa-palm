<?php

namespace App\Http\Controllers;

use App\Models\Farm;
use App\Models\Palm;
use App\Support\MapData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The palms the home map shows, loaded as the visitor moves: the page itself
 * only carries the farms and plots, so it stays small with thousands of palms.
 */
class MapController extends Controller
{
    /** Most palms sent for one view; zoomed in that far, a view holds far fewer. */
    public const LIMIT = 4000;

    /**
     * GET /{locale}/map/palms?bbox=south,west,north,east  the palms in view
     * GET /{locale}/map/palms?q=LW-012-0034               palms matching a search
     */
    public function palms(Request $request): JsonResponse
    {
        $request->validate([
            'bbox' => ['required_without:q', 'nullable', 'regex:/^-?\d+(\.\d+)?(,-?\d+(\.\d+)?){3}$/'],
            'q' => ['nullable', 'string', 'max:60'],
        ]);

        // Only palms on approved farms: a plot without an owner is not on the public map.
        $query = Palm::query()->with('farm')->whereNotNull('lat')->whereHas('farm', fn ($f) => $f->onMap());

        if ($request->filled('bbox')) {
            [$south, $west, $north, $east] = array_map('floatval', explode(',', $request->string('bbox')));
            // A view wider than about 0.2° is zoomed too far out for single palms.
            if ($north - $south > 0.2 || $east - $west > 0.2 || $north <= $south || $east <= $west) {
                return response()->json(['palms' => [], 'more' => true]);
            }
            $query->whereBetween('lat', [$south, $north])->whereBetween('lng', [$west, $east]);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->string('q'));
            $farmIds = Farm::query()
                ->where(fn ($f) => $f->where('name_en', 'like', "%{$q}%")->orWhere('name_ar', 'like', "%{$q}%"))
                ->pluck('id');
            $query->where(fn ($p) => $p->where('code', 'like', "%{$q}%")
                ->orWhere('variety_en', 'like', "%{$q}%")->orWhere('variety_ar', 'like', "%{$q}%")
                ->orWhereIn('farm_id', $farmIds));
        }

        $palms = $query->orderBy('id')->limit(self::LIMIT + 1)->get();

        return response()->json([
            'palms' => MapData::palms($palms->take(self::LIMIT)),
            'more' => $palms->count() > self::LIMIT,
        ]);
    }
}
