<?php

namespace App\Actions;

use App\Models\Farm;
use App\Models\Palm;
use App\Support\Satellite\PalmDetector;
use App\Support\Satellite\TileSource;
use App\Support\Satellite\WebMercator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Finds every palm inside a farm's boundary on the satellite image and keeps
 * the farm's palm list in step with it. Owners never add palms by hand.
 *
 * A palm found again (within a few metres) keeps its code and adoptions;
 * a new crown gets the next code; a palm that is gone is removed, unless
 * someone has adopted it, in which case it stays for the team to check.
 */
class ScanFarm
{
    /** A palm found within this distance of a known one is the same palm. */
    public const MATCH_M = 3.0;

    public function __construct(
        private readonly TileSource $tiles,
        private readonly PalmDetector $detector,
    ) {}

    public static function make(): self
    {
        return app(self::class);
    }

    /** @return array{found: int, added: int, kept: int, removed: int, preview: string} */
    public function __invoke(Farm $farm, ?int $zoom = null): array
    {
        $boundary = $farm->boundary;
        if (! is_array($boundary) || count($boundary) < 3) {
            throw new RuntimeException("Farm {$farm->id} has no boundary to scan.");
        }

        $z = $zoom ?? (int) config('palm.imagery.zoom');
        $margin = 8;
        $xs = array_map(fn ($p) => WebMercator::x($p[1], $z), $boundary);
        $ys = array_map(fn ($p) => WebMercator::y($p[0], $z), $boundary);
        $x0 = (int) floor(min($xs)) - $margin;
        $y0 = (int) floor(min($ys)) - $margin;
        $x1 = (int) ceil(max($xs)) + $margin;
        $y1 = (int) ceil(max($ys)) + $margin;

        if (($x1 - $x0) * ($y1 - $y0) > 2_500_000) {
            throw new RuntimeException('The farm boundary is too large to scan at once. Draw a single farm.');
        }

        $image = $this->tiles->mosaic($z, $x0, $y0, $x1, $y1);
        $centreLat = array_sum(array_column($boundary, 0)) / count($boundary);
        $found = [];
        foreach ($this->detector->detect($image, WebMercator::metresPerPixel($centreLat, $z)) as $crown) {
            $lat = WebMercator::lat($y0 + $crown['y'], $z);
            $lng = WebMercator::lng($x0 + $crown['x'], $z);
            if (WebMercator::inside($lat, $lng, $boundary)) {
                $found[] = ['lat' => $lat, 'lng' => $lng, 'crown_m' => $crown['crown_m'], 'px' => $crown['x'], 'py' => $crown['y']];
            }
        }

        $result = DB::transaction(fn () => $this->reconcile($farm, $found));
        $farm->update(['scanned_at' => now(), 'scan_source' => config('palm.imagery.name')." z{$z}"]);
        $result['preview'] = $this->preview($farm, $image, $found, $boundary, $x0, $y0, $z);

        return $result;
    }

    /**
     * @param  list<array{lat: float, lng: float, crown_m: float}>  $found
     * @return array{found: int, added: int, kept: int, removed: int}
     */
    private function reconcile(Farm $farm, array $found): array
    {
        // Hidden dots too: a spot the owner said is not a palm stays hidden when it is found again.
        $existing = $farm->palms()->withoutGlobalScope('shown')->withCount('adoptions')->get();
        $matched = [];
        $kept = 0;
        $hidden = 0;
        $toAdd = [];

        foreach ($found as $crown) {
            $best = null;
            $bestDistance = self::MATCH_M;
            foreach ($existing as $palm) {
                if (isset($matched[$palm->id]) || $palm->lat === null) {
                    continue;
                }
                $d = WebMercator::distance($crown['lat'], $crown['lng'], $palm->lat, $palm->lng);
                if ($d < $bestDistance) {
                    $best = $palm;
                    $bestDistance = $d;
                }
            }

            if ($best?->hidden_at) {
                $matched[$best->id] = true;
                $hidden++;
            } elseif ($best) {
                $matched[$best->id] = true;
                $best->update(['lat' => round($crown['lat'], 7), 'lng' => round($crown['lng'], 7), 'crown_m' => $crown['crown_m'], 'detected_at' => now()]);
                $kept++;
            } else {
                $toAdd[] = $crown;
            }
        }

        $removed = 0;
        foreach ($existing as $palm) {
            // Palms the owner added by hand, adopted palms and hidden dots are never removed.
            if (! isset($matched[$palm->id]) && $palm->adoptions_count === 0 && $palm->source !== 'owner' && $palm->hidden_at === null) {
                $palm->delete();
                $removed++;
            }
        }

        // New palms, numbered west to east, north to south, after the highest number used.
        usort($toAdd, fn ($a, $b) => [round(-$a['lat'], 4), $a['lng']] <=> [round(-$b['lat'], 4), $b['lng']]);
        $number = (int) Palm::withoutGlobalScope('shown')->where('farm_id', $farm->id)->max('number');
        foreach ($toAdd as $crown) {
            $number++;
            $code = sprintf('LW-%03d-%04d', $farm->id, $number);
            Palm::create([
                'farm_id' => $farm->id,
                'number' => $number,
                'code' => $code,
                'slug' => strtolower($code),
                'variety_en' => 'Date palm',
                'variety_ar' => 'نخلة تمر',
                'lat' => round($crown['lat'], 7),
                'lng' => round($crown['lng'], 7),
                'crown_m' => $crown['crown_m'],
                'detected_at' => now(),
            ]);
        }

        return ['found' => count($found) - $hidden, 'added' => count($toAdd), 'kept' => $kept, 'removed' => $removed];
    }

    /** The satellite image with the boundary and a ring on every palm found, for checking. */
    private function preview(Farm $farm, \GdImage $image, array $found, array $boundary, int $x0, int $y0, int $z): string
    {
        $ring = imagecolorallocate($image, 255, 60, 40);
        $line = imagecolorallocate($image, 255, 255, 255);
        imagesetthickness($image, 2);
        $points = [];
        foreach ($boundary as [$lat, $lng]) {
            $points[] = (int) round(WebMercator::x($lng, $z) - $x0);
            $points[] = (int) round(WebMercator::y($lat, $z) - $y0);
        }
        imagepolygon($image, $points, $line);
        foreach ($found as $crown) {
            imageellipse($image, (int) $crown['px'], (int) $crown['py'], 12, 12, $ring);
        }

        $path = storage_path("app/scans/farm-{$farm->id}.png");
        File::ensureDirectoryExists(dirname($path));
        imagepng($image, $path);

        return $path;
    }
}
