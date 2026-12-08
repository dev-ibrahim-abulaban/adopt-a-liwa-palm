<?php

namespace App\Support;

use App\Enums\PalmStatus;
use App\Models\Farm;
use App\Models\Palm;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** What the Liwa map needs, kept small: it is printed into the page as JSON. */
class MapData
{
    /**
     * @param  Collection<int, Palm>  $palms
     * @param  Collection<int, Farm>  $farms
     * @param  list<int>  $mine  palm ids to ring as "my palms"
     * @return array<string, mixed>
     */
    public static function forPalms(Collection $palms, Collection $farms, array $mine = [], ?string $mineLabel = null): array
    {
        $byFarm = $palms->groupBy('farm_id');

        return [
            'palms' => self::palms($palms, $mine),
            'farms' => self::farms($farms, fn (Farm $f, PalmStatus $s) => $byFarm->get($f->id, collect())->where('status', $s)->count()),
            ...self::common($mineLabel),
        ];
    }

    /**
     * The home map: every farm and plot with its boundary and palm counts, but no
     * palms. The map loads the palms in view from palmsUrl once zoomed in.
     *
     * @return array<string, mixed>
     */
    public static function forHome(Collection $farms): array
    {
        $counts = DB::table('palms')->selectRaw('farm_id, status, count(*) as n')->groupBy('farm_id', 'status')->get()
            ->groupBy('farm_id')->map(fn ($rows) => $rows->pluck('n', 'status'));

        return [
            'palms' => [],
            'farms' => self::farms($farms, fn (Farm $f, PalmStatus $s) => (int) ($counts->get($f->id)?->get($s->value) ?? 0)),
            'palmsUrl' => route('map.palms'),
            ...self::common(),
        ];
    }

    /**
     * @param  Collection<int, Palm>  $palms  with their farm loaded
     * @param  list<int>  $mine
     * @return Collection<int, array<string, mixed>>
     */
    public static function palms(Collection $palms, array $mine = []): Collection
    {
        return $palms->filter(fn (Palm $p) => $p->lat !== null)->map(fn (Palm $p) => [
            'id' => $p->id,
            'n' => $p->number,
            'c' => $p->code,
            'slug' => $p->slug,
            'r' => $p->crown_m,
            'v' => $p->tr('variety'),
            's' => $p->status->value,
            'lat' => $p->lat,
            'lng' => $p->lng,
            'f' => $p->farm_id,
            'url' => route('palms.show', $p),
            'mine' => in_array($p->id, $mine, true),
        ])->values();
    }

    /** @param  callable(Farm, PalmStatus): int  $count */
    private static function farms(Collection $farms, callable $count): Collection
    {
        return $farms->filter(fn (Farm $f) => $f->lat !== null)->map(fn (Farm $f) => [
            'id' => $f->id,
            'name' => $f->displayName(),
            'lat' => $f->lat,
            'lng' => $f->lng,
            'b' => $f->boundary,
            'sample' => $f->is_sample,
            'plot' => $f->plot_number,
            'open' => $f->acceptsAdoptions(),
            'owned' => $f->owner_id !== null,
            'counts' => collect(PalmStatus::cases())->mapWithKeys(fn (PalmStatus $s) => [$s->value => $count($f, $s)]),
        ])->values();
    }

    /** @return array<string, mixed> */
    private static function common(?string $mineLabel = null): array
    {
        return [
            'statuses' => collect(PalmStatus::cases())->mapWithKeys(fn (PalmStatus $s) => [
                $s->value => ['label' => $s->getLabel(), 'color' => $s->hex()],
            ]),
            'imagery' => [
                'url' => config('palm.imagery.url'),
                'attribution' => config('palm.imagery.attribution'),
                'maxNative' => config('palm.imagery.max_native_zoom'),
            ],
            'text' => [
                'palm' => __('site.palm.palm'),
                'open' => __('site.map.open_palm'),
                'adopt' => __('site.map.adopt'),
                'palms' => __('site.map.palms_count'),
                'zoom' => __('site.map.zoom_in'),
                'mine' => $mineLabel ?? __('site.map.mine'),
                'sample' => __('site.palm.sample_badge'),
                'plot' => __('site.plots.plot'),
                'unclaimed' => __('site.plots.unclaimed'),
                'unclaimedNote' => __('site.plots.unclaimed_note'),
                'reviewNote' => __('site.plots.review_pending'),
                'removeAsk' => __('site.dash.review.remove_ask'),
                'loading' => __('site.plots.loading'),
            ],
        ];
    }
}
