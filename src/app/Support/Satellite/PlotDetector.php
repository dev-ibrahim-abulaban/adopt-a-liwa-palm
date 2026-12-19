<?php

namespace App\Support\Satellite;

use GdImage;

/**
 * Finds farm plots in satellite images of Liwa, in two steps.
 *
 * 1. blocks(): on a coarse image (zoom 16), every pixel that is planted
 *    (palm crowns, windbreaks and their shadows: darker than the sand and
 *    not sand-coloured) is smoothed and closed into solid blocks. A block is
 *    one farm, or a group of farms laid out side by side.
 * 2. split(): on a sharper image of one block (zoom 17), the block is
 *    turned to line up with its grid of tracks. Bare lines much longer than
 *    they are wide are the sand tracks between farms; together with open
 *    sand they cut the block into pieces, and each piece is a plot.
 *
 * Liwa farms are laid out on grids of straight tracks, which is what makes
 * this work. Odd shapes come out as their outer rectangle, and farms with
 * no track between them come out as one plot.
 */
class PlotDetector
{
    /**
     * @param  float  $blockCloseM  gaps inside a group of farms narrower than about twice this are closed
     * @param  float  $minBlockM2  smaller blocks are lone trees or gardens
     * @param  float  $minCutM  narrowest track that separates two farms
     * @param  float  $maxCutM  a wider bare strip is open ground, not a track
     * @param  float  $minSideM  a farm is at least this wide
     * @param  float  $minPlanted  share of a plot that must be planted
     * @param  float  $maxPlotM2  a bigger box is a village or farms that were not split
     * @param  float  $minPlotM2  a smaller box is a garden or a row of roadside trees
     * @param  float  $maxAspect  a longer, thinner box is a tree line along a road
     */
    public function __construct(
        public readonly float $blockCloseM = 25.0,
        public readonly float $minBlockM2 = 6_000.0,
        public readonly float $minCutM = 4.5,
        public readonly float $maxCutM = 30.0,
        public readonly float $minSideM = 35.0,
        public readonly float $minPlanted = 0.12,
        public readonly float $maxPlotM2 = 250_000.0,
        public readonly float $minPlotM2 = 3_000.0,
        public readonly float $maxAspect = 4.0,
    ) {}

    /** The turned raster and cuts of the last split(), for checking a block by eye. */
    public ?array $last = null;

    public static function fromConfig(): self
    {
        $c = config('palm.plots');

        return new self($c['block_close_m'], $c['min_block_m2'], $c['min_cut_m'], $c['max_cut_m'], $c['min_side_m'], $c['min_planted'], $c['max_plot_m2'],
            $c['min_plot_m2'] ?? 3000, $c['max_aspect'] ?? 4);
    }

    /**
     * Step 1: blocks of farmland.
     *
     * @return list<list<array{0: float, 1: float}>> outlines in pixels [x, y]
     */
    public function blocks(GdImage $image, float $metresPerPixel): array
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $px = fn (float $m) => max(1, (int) round($m / $metresPerPixel));

        $planted = self::plantedMask($image, $w, $h);
        $density = self::boxMean($planted, $w, $h, $px(5));
        $mask = array_map(fn ($d) => $d >= 0.2 ? 1 : 0, $density);
        unset($density, $planted);

        $r = $px($this->blockCloseM);
        $mask = self::erode(self::dilate($mask, $w, $h, $r), $w, $h, $r);
        // Drop thin lines of trees along roads and across the dunes.
        $mask = self::dilate(self::erode($mask, $w, $h, $px(8)), $w, $h, $px(8));

        $blocks = [];
        foreach (self::components($mask, $w, $h) as $component) {
            if ($this->minBlockM2 > $component['count'] * $metresPerPixel ** 2) {
                continue;
            }
            $hull = self::convexHull($component['edge']);
            if (count($hull) >= 3) {
                $blocks[] = self::simplify($hull, 1.5);
            }
        }

        return $blocks;
    }

    /**
     * Step 2: the plots in one block.
     *
     * @param  list<array{0: float, 1: float}>  $block  the block's outline in this image's pixels
     * @return list<array{polygon: list<array{0: float, 1: float}>, area_m2: float, planted: float}>
     */
    public function split(GdImage $image, float $metresPerPixel, array $block): array
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $planted = self::plantedMask($image, $w, $h);
        $angle = self::gridAngle($planted, $w, $h, $block);
        [$cos, $sin] = [cos($angle), sin($angle)];

        // A raster turned by the grid angle: u along the tracks one way, v the other.
        $us = $vs = [];
        foreach ($block as [$x, $y]) {
            $us[] = $x * $cos + $y * $sin;
            $vs[] = -$x * $sin + $y * $cos;
        }
        $u0 = (int) floor(min($us));
        $v0 = (int) floor(min($vs));
        $W = (int) ceil(max($us)) - $u0 + 1;
        $H = (int) ceil(max($vs)) - $v0 + 1;

        $P = array_fill(0, $W * $H, 0);
        $B = array_fill(0, $W * $H, 0);
        for ($iv = 0; $iv < $H; $iv++) {
            $v = $v0 + $iv + 0.5;
            for ($iu = 0; $iu < $W; $iu++) {
                $u = $u0 + $iu + 0.5;
                $x = $u * $cos - $v * $sin;
                $y = $u * $sin + $v * $cos;
                $xi = (int) $x;
                $yi = (int) $y;
                if ($xi < 0 || $yi < 0 || $xi >= $w || $yi >= $h || ! self::contains($block, $x, $y)) {
                    continue;
                }
                $i = $iv * $W + $iu;
                $B[$i] = 1;
                $P[$i] = $planted[$yi * $w + $xi];
            }
        }
        unset($planted);

        // Tracks: bare lines much longer than they are wide, in either direction.
        $bare = [];
        foreach ($B as $i => $in) {
            $bare[$i] = $in && ! $P[$i] ? 1 : 0;
        }
        $along = self::runLengths($bare, $W, $H, true);
        $across = self::runLengths($bare, $W, $H, false);
        $minLong = (int) round(3 * $this->minSideM / 2 / $metresPerPixel);
        $minCut = max(2, (int) round($this->minCutM / $metresPerPixel));
        $maxCut = (int) round($this->maxCutM / $metresPerPixel);
        $alongTrack = $acrossTrack = $open = [];
        foreach ($bare as $i => $b) {
            $alongTrack[$i] = $b && $along[$i] >= $minLong && $across[$i] >= $minCut && $across[$i] <= $maxCut ? 1 : 0;
            $acrossTrack[$i] = $b && $across[$i] >= $minLong && $along[$i] >= $minCut && $along[$i] <= $maxCut ? 1 : 0;
            // Open sand (bare far in both directions) also separates farms.
            $open[$i] = $b && $along[$i] > $maxCut && $across[$i] > $maxCut ? 1 : 0;
        }
        // A tree leaning over a track breaks it for a few metres: bridge such gaps along the track.
        $gap = (int) round(15 / $metresPerPixel);
        $alongTrack = self::bridge($alongTrack, $W, $H, true, $gap);
        $acrossTrack = self::bridge($acrossTrack, $W, $H, false, $gap);
        $track = [];
        foreach ($bare as $i => $b) {
            $track[$i] = $alongTrack[$i] || $acrossTrack[$i] || $open[$i] ? 1 : 0;
        }
        unset($alongTrack, $acrossTrack, $open);
        unset($along, $across, $bare);
        // Widen the tracks a little so farms on both sides never touch.
        $track = array_map(fn ($m) => $m > 0 ? 1 : 0, self::boxMean($track, $W, $H, 1));

        $cells = [];
        foreach ($B as $i => $in) {
            $cells[$i] = $in && ! $track[$i] ? 1 : 0;
        }
        unset($track);

        $plots = [];
        $pixelArea = $metresPerPixel ** 2;
        $boxes = [];
        foreach (self::components($cells, $W, $H) as $component) {
            if ($this->minBlockM2 / 6 > $component['count'] * $pixelArea) {
                continue;
            }
            $us2 = array_column($component['edge'], 0);
            $vs2 = array_column($component['edge'], 1);
            $boxes[] = [$component['count'], min($us2), max($us2), min($vs2), max($vs2)];
        }
        // Biggest first; a box mostly inside one already taken is a piece of that farm.
        usort($boxes, fn ($a, $b) => $b[0] <=> $a[0]);
        $leaves = [];
        foreach ($boxes as [, $a0, $a1, $b0, $b1]) {
            $area = ($a1 - $a0) * ($b1 - $b0) * $pixelArea;
            $side = min($a1 - $a0, $b1 - $b0) * $metresPerPixel;
            // Too big for one farm: a village or several farms the tracks did not split.
            if ($side < $this->minSideM * 0.8 || $area > $this->maxPlotM2) {
                continue;
            }
            // A garden, or a line of trees along a road: not a farm.
            $long = max($a1 - $a0, $b1 - $b0) * $metresPerPixel;
            if ($area < $this->minPlotM2 || $long > $this->maxAspect * $side) {
                continue;
            }
            foreach ($leaves as [$c0, $c1, $d0, $d1]) {
                $overlap = max(0, min($a1, $c1) - max($a0, $c0)) * max(0, min($b1, $d1) - max($b0, $d0));
                if ($overlap > 0.3 * ($a1 - $a0) * ($b1 - $b0)) {
                    continue 2;
                }
            }
            $leaves[] = [$a0, $a1, $b0, $b1];
            $share = self::share($P, $W, $a0, $a1, $b0, $b1);
            if ($share < $this->minPlanted) {
                continue;
            }
            $corner = fn ($iu, $iv) => [
                round(($u0 + $iu) * $cos - ($v0 + $iv) * $sin, 2),
                round(($u0 + $iu) * $sin + ($v0 + $iv) * $cos, 2),
            ];
            $plots[] = [
                'polygon' => [$corner($a0, $b0), $corner($a1, $b0), $corner($a1, $b1), $corner($a0, $b1)],
                'area_m2' => round($area),
                'planted' => round($share, 3),
            ];
        }
        $this->last = ['C' => $cells, 'P' => $P, 'B' => $B, 'W' => $W, 'H' => $H, 'leaves' => $leaves, 'angle' => rad2deg($angle)];

        return $plots;
    }

    /**
     * For each pixel of a mask, the length of the run of 1s it sits in, along
     * rows ($rows) or along columns.
     *
     * @param  list<int>  $mask
     * @return list<int>
     */
    private static function runLengths(array $mask, int $W, int $H, bool $rows): array
    {
        $out = array_fill(0, $W * $H, 0);
        [$lines, $len] = $rows ? [$H, $W] : [$W, $H];
        for ($l = 0; $l < $lines; $l++) {
            $k = 0;
            while ($k < $len) {
                $i = $rows ? $l * $W + $k : $k * $W + $l;
                if (! $mask[$i]) {
                    $k++;

                    continue;
                }
                $start = $k;
                while ($k < $len && $mask[$rows ? $l * $W + $k : $k * $W + $l]) {
                    $k++;
                }
                for ($j = $start; $j < $k; $j++) {
                    $out[$rows ? $l * $W + $j : $j * $W + $l] = $k - $start;
                }
            }
        }

        return $out;
    }

    /**
     * Fill runs of 0s no longer than $gap between two 1s, along rows or columns.
     *
     * @param  list<int>  $mask
     * @return list<int>
     */
    private static function bridge(array $mask, int $W, int $H, bool $rows, int $gap): array
    {
        [$lines, $len] = $rows ? [$H, $W] : [$W, $H];
        for ($l = 0; $l < $lines; $l++) {
            $last = -1;
            for ($k = 0; $k < $len; $k++) {
                $i = $rows ? $l * $W + $k : $k * $W + $l;
                if (! $mask[$i]) {
                    continue;
                }
                if ($last >= 0 && $k - $last > 1 && $k - $last - 1 <= $gap) {
                    for ($j = $last + 1; $j < $k; $j++) {
                        $mask[$rows ? $l * $W + $j : $j * $W + $l] = 1;
                    }
                }
                $last = $k;
            }
        }

        return $mask;
    }

    private static function share(array $P, int $W, int $a0, int $a1, int $b0, int $b1): float
    {
        $sum = 0;
        for ($v = $b0; $v < $b1; $v++) {
            $sum += array_sum(array_slice($P, $v * $W + $a0, $a1 - $a0));
        }

        return $sum / max(1, ($a1 - $a0) * ($b1 - $b0));
    }

    /**
     * The angle (0 to 90°) of the block's grid of tracks and tree rows: the
     * one at which the planted pixels, projected on both axes, pile up into
     * the sharpest bands (tracks are empty bands, farms full ones).
     */
    private static function gridAngle(array $planted, int $w, int $h, array $block): float
    {
        $xs = array_column($block, 0);
        $ys = array_column($block, 1);
        // Every other planted pixel, nudged by a fixed pseudo-random jitter so the
        // pixel grid itself does not show up as a preferred angle.
        $points = [];
        $seed = 12345;
        for ($y = max(0, (int) min($ys)); $y < min($h, (int) max($ys)); $y += 2) {
            for ($x = max(0, (int) min($xs)); $x < min($w, (int) max($xs)); $x += 2) {
                if ($planted[$y * $w + $x] && self::contains($block, $x, $y)) {
                    $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
                    $jx = ($seed % 2000) / 1000;
                    $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
                    $jy = ($seed % 2000) / 1000;
                    $points[] = [$x + $jx, $y + $jy];
                }
            }
        }
        if (count($points) < 200) {
            return 0.0;
        }
        if (count($points) > 120_000) {
            $points = array_values(array_filter($points, fn ($k) => $k % (int) ceil(count($points) / 120_000) === 0, ARRAY_FILTER_USE_KEY));
        }

        $score = function (float $deg) use ($points): float {
            $a = deg2rad($deg);
            [$c, $s] = [cos($a), sin($a)];
            $hu = $hv = [];
            foreach ($points as [$x, $y]) {
                $u = (int) floor(($x * $c + $y * $s) / 3);
                $v = (int) floor((-$x * $s + $y * $c) / 3);
                $hu[$u] = ($hu[$u] ?? 0) + 1;
                $hv[$v] = ($hv[$v] ?? 0) + 1;
            }
            // Fine structure only: each bin against the mean of its neighbours,
            // so the block's overall shape does not count, only sharp bands.
            $sum = 0.0;
            foreach ([$hu, $hv] as $hist) {
                for ($k = min(array_keys($hist)); $k <= max(array_keys($hist)); $k++) {
                    $mean = 0;
                    for ($j = -4; $j <= 4; $j++) {
                        $mean += $hist[$k + $j] ?? 0;
                    }
                    $sum += (($hist[$k] ?? 0) - $mean / 9) ** 2;
                }
            }

            return $sum;
        };

        // Every degree, then a quarter of a degree around the best.
        $best = 0.0;
        $bestScore = -1.0;
        for ($deg = 0; $deg < 90; $deg++) {
            $s = $score($deg);
            if ($s > $bestScore) {
                [$best, $bestScore] = [$deg, $s];
            }
        }
        $coarse = $best;
        foreach ([-0.75, -0.5, -0.25, 0.25, 0.5, 0.75] as $step) {
            $s = $score($coarse + $step);
            if ($s > $bestScore) {
                [$best, $bestScore] = [$coarse + $step, $s];
            }
        }

        return deg2rad(fmod($best + 90, 90));
    }

    /**
     * 1 where the pixel is planted: darker than the sand and not sand-coloured
     * (green crowns, windbreaks and the grey shadows under them).
     *
     * @return list<int>
     */
    public static function plantedMask(GdImage $image, int $w, int $h): array
    {
        $mask = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                $mask[] = ($r - $g < 4 && $lum < 108 && $lum > 12) ? 1 : 0;
            }
        }

        return $mask;
    }

    /**
     * Mean over a (2r+1)² square, with a summed-area table.
     *
     * @param  list<int|float>  $values
     * @return list<float>
     */
    public static function boxMean(array $values, int $w, int $h, int $r): array
    {
        $W = $w + 1;
        $sat = array_fill(0, $W * ($h + 1), 0);
        for ($y = 0; $y < $h; $y++) {
            $row = 0;
            $base = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $row += $values[$base + $x];
                $sat[($y + 1) * $W + $x + 1] = $sat[$y * $W + $x + 1] + $row;
            }
        }

        $out = [];
        for ($y = 0; $y < $h; $y++) {
            $y0 = max(0, $y - $r);
            $y1 = min($h, $y + $r + 1);
            for ($x = 0; $x < $w; $x++) {
                $x0 = max(0, $x - $r);
                $x1 = min($w, $x + $r + 1);
                $out[] = ($sat[$y1 * $W + $x1] - $sat[$y0 * $W + $x1] - $sat[$y1 * $W + $x0] + $sat[$y0 * $W + $x0])
                    / (($x1 - $x0) * ($y1 - $y0));
            }
        }

        return $out;
    }

    /** @param list<int> $mask */
    private static function dilate(array $mask, int $w, int $h, int $r): array
    {
        return array_map(fn ($m) => $m > 0 ? 1 : 0, self::boxMean($mask, $w, $h, $r));
    }

    /** @param list<int> $mask */
    private static function erode(array $mask, int $w, int $h, int $r): array
    {
        return array_map(fn ($m) => $m >= 0.9999 ? 1 : 0, self::boxMean($mask, $w, $h, $r));
    }

    /**
     * Connected blocks of 1s (4-neighbours), with their pixel count and the
     * corners of their edge pixels (enough for the outline).
     *
     * @param  list<int>  $mask
     * @return iterable<array{count: int, edge: list<array{0: int, 1: int}>}>
     */
    private static function components(array $mask, int $w, int $h): iterable
    {
        $seen = array_fill(0, $w * $h, false);
        for ($start = 0; $start < $w * $h; $start++) {
            if ($mask[$start] !== 1 || $seen[$start]) {
                continue;
            }
            $stack = [$start];
            $seen[$start] = true;
            $count = 0;
            $edge = [];
            while ($stack) {
                $i = array_pop($stack);
                $count++;
                $x = $i % $w;
                $y = intdiv($i, $w);
                $isEdge = false;
                foreach ([[$x - 1, $y], [$x + 1, $y], [$x, $y - 1], [$x, $y + 1]] as [$nx, $ny]) {
                    if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
                        $isEdge = true;

                        continue;
                    }
                    $j = $ny * $w + $nx;
                    if ($mask[$j] !== 1) {
                        $isEdge = true;
                    } elseif (! $seen[$j]) {
                        $seen[$j] = true;
                        $stack[] = $j;
                    }
                }
                if ($isEdge) {
                    array_push($edge, [$x, $y], [$x + 1, $y], [$x, $y + 1], [$x + 1, $y + 1]);
                }
            }

            yield ['count' => $count, 'edge' => $edge];
        }
    }

    /**
     * Andrew's monotone chain.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<array{0: float, 1: float}>
     */
    public static function convexHull(array $points): array
    {
        $unique = [];
        foreach ($points as $p) {
            $unique[$p[0].','.$p[1]] = $p;
        }
        $points = array_values($unique);
        if (count($points) < 3) {
            return $points;
        }
        usort($points, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $cross = fn ($o, $a, $b) => ($a[0] - $o[0]) * ($b[1] - $o[1]) - ($a[1] - $o[1]) * ($b[0] - $o[0]);

        $lower = [];
        foreach ($points as $p) {
            while (count($lower) >= 2 && $cross($lower[count($lower) - 2], $lower[count($lower) - 1], $p) <= 0) {
                array_pop($lower);
            }
            $lower[] = $p;
        }
        $upper = [];
        foreach (array_reverse($points) as $p) {
            while (count($upper) >= 2 && $cross($upper[count($upper) - 2], $upper[count($upper) - 1], $p) <= 0) {
                array_pop($upper);
            }
            $upper[] = $p;
        }
        array_pop($lower);
        array_pop($upper);

        return array_merge($lower, $upper);
    }

    /**
     * Ramer-Douglas-Peucker on a closed outline.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<array{0: float, 1: float}>
     */
    public static function simplify(array $points, float $tolerance): array
    {
        if (count($points) <= 4) {
            return $points;
        }
        $far = 0;
        $farD = -1;
        foreach ($points as $i => $p) {
            $d = ($p[0] - $points[0][0]) ** 2 + ($p[1] - $points[0][1]) ** 2;
            if ($d > $farD) {
                $farD = $d;
                $far = $i;
            }
        }
        $first = self::rdp(array_slice($points, 0, $far + 1), $tolerance);
        $second = self::rdp([...array_slice($points, $far), $points[0]], $tolerance);

        return [...array_slice($first, 0, -1), ...array_slice($second, 0, -1)];
    }

    /** @param list<array{0: float, 1: float}> $points */
    private static function rdp(array $points, float $tolerance): array
    {
        $n = count($points);
        if ($n < 3) {
            return $points;
        }
        [$ax, $ay] = $points[0];
        [$bx, $by] = $points[$n - 1];
        $len = hypot($bx - $ax, $by - $ay) ?: 1e-9;
        $index = 0;
        $max = 0;
        for ($i = 1; $i < $n - 1; $i++) {
            $d = abs(($by - $ay) * $points[$i][0] - ($bx - $ax) * $points[$i][1] + $bx * $ay - $by * $ax) / $len;
            if ($d > $max) {
                $max = $d;
                $index = $i;
            }
        }
        if ($max <= $tolerance) {
            return [$points[0], $points[$n - 1]];
        }

        return [...array_slice(self::rdp(array_slice($points, 0, $index + 1), $tolerance), 0, -1), ...self::rdp(array_slice($points, $index), $tolerance)];
    }

    /** @param list<array{0: float, 1: float}> $polygon */
    public static function contains(array $polygon, float $x, float $y): bool
    {
        $inside = false;
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $polygon[$i];
            [$xj, $yj] = $polygon[$j];
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
