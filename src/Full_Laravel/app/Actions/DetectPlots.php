<?php

namespace App\Actions;

use App\Models\Farm;
use App\Support\Satellite\PlotDetector;
use App\Support\Satellite\TileSource;
use App\Support\Satellite\WebMercator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

/**
 * Finds every farm plot in an area of the satellite image and keeps the
 * plot list in step: a plot found again keeps its number, a new one gets
 * the next number, and a plot is never deleted (it may have an owner).
 * Plots that overlap a farm that is not a plot (the sample farms, or a farm
 * an owner drew) are left out, so a farm is never on the map twice.
 */
class DetectPlots
{
    /** New plots are numbered in rows this tall (degrees, about 220 m), north to south, then west to east. */
    public const ROW_DEG = 0.002;

    /** Pieces of about 2.5 km, overlapping by about 500 m. */
    public const CHUNK_DEG = 0.025;

    public const OVERLAP_DEG = 0.005;

    public function __construct(
        private readonly TileSource $tiles,
        private readonly PlotDetector $detector,
    ) {}

    public static function make(): self
    {
        return app(self::class);
    }

    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bbox  south, west, north, east
     * @return array{found: int, added: int, kept: int, skipped: int, preview: string}
     */
    public function __invoke(array $bbox, ?int $zoom = null): array
    {
        [$south, $west, $north, $east] = $bbox;
        if ($south >= $north || $west >= $east) {
            throw new InvalidArgumentException('The box must be south,west,north,east.');
        }

        $z = $zoom ?? (int) config('palm.plots.zoom');

        // The area in overlapping pieces small enough to hold in memory. The
        // overlap is wider than a farm, so every farm is whole in some piece.
        $found = [];
        for ($s = $south; $s < $north; $s += self::CHUNK_DEG - self::OVERLAP_DEG) {
            for ($w = $west; $w < $east; $w += self::CHUNK_DEG - self::OVERLAP_DEG) {
                array_push($found, ...$this->detectIn([$s, $w, min($north, $s + self::CHUNK_DEG), min($east, $w + self::CHUNK_DEG)], $z));
                if ($w + self::CHUNK_DEG >= $east) {
                    break;
                }
            }
            if ($s + self::CHUNK_DEG >= $north) {
                break;
            }
        }

        // A farm found in two pieces: keep the larger outline (the other may be cut off at a piece's edge).
        usort($found, fn ($a, $b) => $b['area_m2'] <=> $a['area_m2']);
        $plots = [];
        foreach ($found as $plot) {
            foreach ($plots as $kept) {
                if (self::overlaps($kept['boundary'], $plot['boundary'])) {
                    continue 2;
                }
            }
            $plots[] = $plot;
        }

        $result = $this->save($plots);
        $result['preview'] = $this->preview($bbox, max(1, $z - 1));

        return $result;
    }

    /**
     * The plots in one piece of the area.
     *
     * @return list<array{boundary: list<array{0: float, 1: float}>, area_m2: float}>
     */
    private function detectIn(array $bbox, int $z): array
    {
        [$south, $west, $north, $east] = $bbox;
        $x0 = (int) floor(WebMercator::x($west, $z));
        $x1 = (int) ceil(WebMercator::x($east, $z));
        $y0 = (int) floor(WebMercator::y($north, $z));
        $y1 = (int) ceil(WebMercator::y($south, $z));
        if (($x1 - $x0) * ($y1 - $y0) > 6_000_000) {
            throw new RuntimeException('Zoom too high for plot detection; use 16 or less.');
        }

        $image = $this->tiles->mosaic($z, $x0, $y0, $x1, $y1);
        $lat = ($south + $north) / 2;
        $blocks = $this->detector->blocks($image, WebMercator::metresPerPixel($lat, $z));
        imagedestroy($image);

        // Each block of farms, split into plots on the sharper image.
        $plots = [];
        $zs = $z + 1;
        foreach ($blocks as $block) {
            $outline = array_map(fn ($p) => [WebMercator::lat($y0 + $p[1], $z), WebMercator::lng($x0 + $p[0], $z)], $block);
            $bx = array_map(fn ($p) => WebMercator::x($p[1], $zs), $outline);
            $by = array_map(fn ($p) => WebMercator::y($p[0], $zs), $outline);
            $sx0 = (int) floor(min($bx)) - 4;
            $sy0 = (int) floor(min($by)) - 4;
            $sharp = $this->tiles->mosaic($zs, $sx0, $sy0, (int) ceil(max($bx)) + 4, (int) ceil(max($by)) + 4);
            $local = array_map(fn ($x, $y) => [$x - $sx0, $y - $sy0], $bx, $by);

            foreach ($this->detector->split($sharp, WebMercator::metresPerPixel($lat, $zs), $local) as $plot) {
                $plots[] = [
                    'boundary' => array_map(fn ($p) => [
                        round(WebMercator::lat($sy0 + $p[1], $zs), 7),
                        round(WebMercator::lng($sx0 + $p[0], $zs), 7),
                    ], $plot['polygon']),
                    'area_m2' => $plot['area_m2'],
                ];
            }
            imagedestroy($sharp);
        }

        return $plots;
    }

    /**
     * Keep the plot list in step with the plots just found.
     *
     * @param  list<array{boundary: list<array{0: float, 1: float}>}>  $plots
     * @return array{found: int, added: int, kept: int, skipped: int}
     */
    public function save(array $plots): array
    {
        return DB::transaction(function () use ($plots) {
            $farms = Farm::query()->whereNull('plot_number')->whereNotNull('boundary')->get(['id', 'boundary']);
            $existing = Farm::query()->whereNotNull('plot_number')->get();
            $kept = $skipped = 0;
            $new = [];

            foreach ($plots as $plot) {
                $boundary = $plot['boundary'];
                if ($farms->contains(fn (Farm $f) => self::overlaps($f->boundary, $boundary))) {
                    $skipped++;

                    continue;
                }

                $match = $existing->first(fn (Farm $f) => self::overlaps($f->boundary, $boundary));
                if ($match) {
                    // A plot with an owner keeps the boundary that was approved.
                    if ($match->owner_id === null) {
                        $match->update(['boundary' => $boundary, ...self::centre($boundary)]);
                    }
                    $kept++;

                    continue;
                }
                $new[] = $boundary;
            }

            // Stable order for new numbers: rows from north to south, west to east in a row.
            usort($new, function ($a, $b) {
                [$latA, $lngA] = array_values(self::centre($a));
                [$latB, $lngB] = array_values(self::centre($b));

                return [-floor($latA / self::ROW_DEG), $lngA] <=> [-floor($latB / self::ROW_DEG), $lngB];
            });

            $number = (int) Farm::max('plot_number');
            foreach ($new as $boundary) {
                $number++;
                Farm::create([
                    'plot_number' => $number,
                    'slug' => "plot-{$number}",
                    'name_en' => "Plot {$number}",
                    'name_ar' => "أرض رقم {$number}",
                    'location' => 'Liwa, Al Dhafra, Abu Dhabi',
                    'boundary' => $boundary,
                    ...self::centre($boundary),
                    'is_sample' => false,
                ]);
            }

            return ['found' => count($plots), 'added' => count($new), 'kept' => $kept, 'skipped' => $skipped];
        });
    }

    /** @return array{lat: float, lng: float} */
    public static function centre(array $boundary): array
    {
        return [
            'lat' => round(array_sum(array_column($boundary, 0)) / count($boundary), 7),
            'lng' => round(array_sum(array_column($boundary, 1)) / count($boundary), 7),
        ];
    }

    /**
     * Two outlines overlap when the centre of one lies inside the other, or
     * when a fair share of one's area lies inside the other. Farms that only
     * share an edge do not overlap.
     *
     * @param  list<array{0: float, 1: float}>|null  $a
     * @param  list<array{0: float, 1: float}>  $b
     */
    public static function overlaps(?array $a, array $b): bool
    {
        if (! $a || count($a) < 3) {
            return false;
        }
        foreach ([[$a, $b], [$b, $a]] as [$p, $q]) {
            $c = self::centre($p);
            if (WebMercator::inside($c['lat'], $c['lng'], $q)) {
                return true;
            }
            // Sample points spread over p, between its centre and its corners.
            $inside = $total = 0;
            foreach ($p as [$lat, $lng]) {
                foreach ([0.25, 0.5, 0.75] as $t) {
                    $total++;
                    $inside += WebMercator::inside($c['lat'] + ($lat - $c['lat']) * $t, $c['lng'] + ($lng - $c['lng']) * $t, $q) ? 1 : 0;
                }
            }
            if ($inside >= 0.3 * $total) {
                return true;
            }
        }

        return false;
    }

    /**
     * The whole area with every plot outlined and numbered, for checking.
     *
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bbox
     */
    private function preview(array $bbox, int $z): string
    {
        [$south, $west, $north, $east] = $bbox;
        $x0 = (int) floor(WebMercator::x($west, $z));
        $y0 = (int) floor(WebMercator::y($north, $z));
        $image = $this->tiles->mosaic($z, $x0, $y0, (int) ceil(WebMercator::x($east, $z)), (int) ceil(WebMercator::y($south, $z)));
        $line = imagecolorallocate($image, 255, 230, 40);
        $taken = imagecolorallocate($image, 60, 200, 255);
        $text = imagecolorallocate($image, 255, 255, 255);
        $shadow = imagecolorallocate($image, 0, 0, 0);
        imagesetthickness($image, 2);
        $w = imagesx($image);
        $h = imagesy($image);

        foreach (Farm::query()->whereNotNull('boundary')->get() as $farm) {
            $cx = (int) round(WebMercator::x($farm->lng, $z) - $x0);
            $cy = (int) round(WebMercator::y($farm->lat, $z) - $y0);
            if ($cx < 0 || $cy < 0 || $cx > $w || $cy > $h) {
                continue;
            }
            $points = [];
            foreach ($farm->boundary as [$lat, $lng]) {
                $points[] = (int) round(WebMercator::x($lng, $z) - $x0);
                $points[] = (int) round(WebMercator::y($lat, $z) - $y0);
            }
            imagepolygon($image, $points, $farm->plot_number ? $line : $taken);
            $label = $farm->plot_number ? (string) $farm->plot_number : 'S';
            imagestring($image, 2, $cx - 3 * strlen($label) + 1, $cy - 5, $label, $shadow);
            imagestring($image, 2, $cx - 3 * strlen($label), $cy - 6, $label, $text);
        }

        $path = config('palm.plots.preview') ?: storage_path('app/scans/plots.png');
        File::ensureDirectoryExists(dirname($path));
        imagepng($image, $path);

        return $path;
    }
}
