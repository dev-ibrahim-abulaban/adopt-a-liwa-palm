<?php

namespace App\Support;

use App\Enums\PalmStatus;
use App\Models\Farm;
use App\Models\Palm;
use Illuminate\Support\Collection;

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
            'palms' => $palms->filter(fn (Palm $p) => $p->lat !== null)->map(fn (Palm $p) => [
                'id' => $p->id,
                'n' => $p->number,
                'c' => $p->code,
                'r' => $p->crown_m,
                'v' => $p->tr('variety'),
                's' => $p->status->value,
                'lat' => $p->lat,
                'lng' => $p->lng,
                'f' => $p->farm_id,
                'url' => route('palms.show', $p),
                'mine' => in_array($p->id, $mine, true),
            ])->values(),
            'farms' => $farms->filter(fn (Farm $f) => $f->lat !== null)->map(fn (Farm $f) => [
                'id' => $f->id,
                'name' => $f->tr('name'),
                'lat' => $f->lat,
                'lng' => $f->lng,
                'b' => $f->boundary,
                'sample' => $f->is_sample,
                'counts' => collect(PalmStatus::cases())->mapWithKeys(fn (PalmStatus $s) => [
                    $s->value => $byFarm->get($f->id, collect())->where('status', $s)->count(),
                ]),
            ])->values(),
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
            ],
        ];
    }
}
