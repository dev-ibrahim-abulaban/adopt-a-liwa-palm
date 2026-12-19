<?php

namespace App\Support\Satellite;

use GdImage;

/**
 * Finds date-palm crowns in an RGB satellite image of a Liwa farm.
 *
 * A palm crown is a dark, slightly green disc on bright sand. Each pixel gets
 * a score: how much darker it is than the sand, plus a bonus for green. The
 * score is smoothed to crown size, and every local peak far enough from a
 * stronger one is a palm. Grey shadows get no green bonus, which keeps a
 * crown's shadow from counting as a second palm.
 */
class PalmDetector
{
    /**
     * @param  float  $crownM  typical crown diameter in metres
     * @param  float  $minSpacingM  two palms are never closer than this
     * @param  float  $minScore  weakest peak that still counts (0-255 scale)
     * @param  float  $greenWeight  how much greenness adds to darkness
     * @param  float  $minGreen  peaks with less mean greenness are shadows or buildings
     * @param  float  $shadowWeight  how much a dark pixel that is greyer than the sand counts:
     *                               1 (default) counts them fully: in dense farms the median green is canopy, not sand
     * @param  float  $minContrast  a peak must stand this much (as a share of its score) above the
     *                              ring around it, which drops peaks in the gaps between crowns
     */
    public function __construct(
        public readonly float $crownM = 5.5,
        public readonly float $minSpacingM = 4.5,
        public readonly float $minScore = 30.0,
        public readonly float $greenWeight = 2.0,
        public readonly float $minGreen = -6.0,
        public readonly float $shadowWeight = 1.0,
        public readonly float $minContrast = 0.08,
    ) {}

    public static function fromConfig(): self
    {
        $c = config('palm.detect');

        return new self($c['crown_m'], $c['min_spacing_m'], $c['min_score'], $c['green_weight'], $c['min_green'],
            $c['shadow_weight'] ?? 1.0, $c['min_contrast'] ?? 0.08);
    }

    /**
     * @return list<array{x: float, y: float, score: float, crown_m: float}> pixel centres
     */
    public function detect(GdImage $image, float $metresPerPixel): array
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $n = $w * $h;
        $lum = [];
        $green = [];

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $lum[] = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                // Excess green: sand is red-yellow, palm fronds are green.
                $green[] = 2 * $g - $r - $b;
            }
        }

        // The sand: a bright percentile of the whole image.
        $sorted = $lum;
        sort($sorted);
        $sand = $sorted[(int) floor(0.85 * ($n - 1))];
        $sortedGreen = $green;
        sort($sortedGreen);
        $sandGreen = $sortedGreen[(int) floor(0.5 * ($n - 1))];

        $score = [];
        for ($i = 0; $i < $n; $i++) {
            $g = $green[$i] - $sandGreen;
            // A dark pixel greyer than the sand is most likely a shadow: it counts less.
            $dark = max(0.0, $sand - $lum[$i]) * ($g < 0 ? $this->shadowWeight : 1.0);
            $score[] = $dark + $this->greenWeight * max(0.0, $g);
        }

        $crownPx = max(2.0, $this->crownM / $metresPerPixel);
        $smooth = $this->boxBlur($score, $w, $h, max(1, (int) round($crownPx * 0.3)));
        $greenSmooth = $this->boxBlur($green, $w, $h, max(1, (int) round($crownPx * 0.3)));

        $spacingPx = max(2, (int) round($this->minSpacingM / $metresPerPixel));
        $peakRadius = max(1, intdiv($spacingPx, 2));
        $maxed = $this->maxFilter($smooth, $w, $h, $peakRadius);

        // The ring a crown's radius away: on a crown it falls on the edge or the gaps, and in a
        // gap between crowns it falls on the crowns themselves.
        $ringR = max(2.0, $crownPx * 0.7);
        $ring = [];
        for ($k = 0; $k < 12; $k++) {
            $ring[] = [(int) round($ringR * cos($k * M_PI / 6)), (int) round($ringR * sin($k * M_PI / 6))];
        }

        $peaks = [];
        for ($y = 1; $y < $h - 1; $y++) {
            for ($x = 1; $x < $w - 1; $x++) {
                $i = $y * $w + $x;
                if ($smooth[$i] >= $this->minScore && $smooth[$i] >= $maxed[$i]
                    && $this->minGreen <= $greenSmooth[$i] - $sandGreen) {
                    $around = 0.0;
                    foreach ($ring as [$dx, $dy]) {
                        $around += $smooth[min($h - 1, max(0, $y + $dy)) * $w + min($w - 1, max(0, $x + $dx))];
                    }
                    if ($this->minContrast * $smooth[$i] > $smooth[$i] - $around / 12) {
                        continue;
                    }
                    $peaks[] = [$x, $y, $smooth[$i]];
                }
            }
        }

        // Strongest first; drop any peak too close to a stronger one.
        usort($peaks, fn ($a, $b) => $b[2] <=> $a[2]);
        $kept = [];
        $minDist2 = $spacingPx * $spacingPx;
        foreach ($peaks as $peak) {
            foreach ($kept as $k) {
                if (($k[0] - $peak[0]) ** 2 + ($k[1] - $peak[1]) ** 2 < $minDist2) {
                    continue 2;
                }
            }
            $kept[] = $peak;
        }

        $radius = max(1, (int) round($crownPx / 2));

        return array_map(function (array $peak) use ($score, $w, $h, $radius, $metresPerPixel) {
            [$px, $py, $s] = $peak;
            // Centre of mass of the score around the peak, and the crown size.
            $sum = $sx = $sy = 0.0;
            $covered = 0;
            for ($y = max(0, $py - $radius); $y <= min($h - 1, $py + $radius); $y++) {
                for ($x = max(0, $px - $radius); $x <= min($w - 1, $px + $radius); $x++) {
                    if (($x - $px) ** 2 + ($y - $py) ** 2 > $radius * $radius) {
                        continue;
                    }
                    $v = $score[$y * $w + $x];
                    if ($v >= $this->minScore / 2) {
                        $covered++;
                    }
                    $sum += $v;
                    $sx += $v * $x;
                    $sy += $v * $y;
                }
            }

            return [
                'x' => $sum > 0 ? $sx / $sum + 0.5 : $px + 0.5,
                'y' => $sum > 0 ? $sy / $sum + 0.5 : $py + 0.5,
                'score' => round($s, 1),
                'crown_m' => round(2 * sqrt($covered / M_PI) * $metresPerPixel, 1),
            ];
        }, $kept);
    }

    /**
     * Mean over a (2r+1)² square, with a summed-area table.
     *
     * @param  list<float|int>  $values
     * @return list<float>
     */
    private function boxBlur(array $values, int $w, int $h, int $r): array
    {
        $sat = array_fill(0, ($w + 1) * ($h + 1), 0.0);
        $W = $w + 1;
        for ($y = 0; $y < $h; $y++) {
            $row = 0.0;
            for ($x = 0; $x < $w; $x++) {
                $row += $values[$y * $w + $x];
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
                $sum = $sat[$y1 * $W + $x1] - $sat[$y0 * $W + $x1] - $sat[$y1 * $W + $x0] + $sat[$y0 * $W + $x0];
                $out[] = $sum / (($x1 - $x0) * ($y1 - $y0));
            }
        }

        return $out;
    }

    /**
     * Largest value over a (2r+1)² square: rows, then columns.
     *
     * @param  list<float>  $values
     * @return list<float>
     */
    private function maxFilter(array $values, int $w, int $h, int $r): array
    {
        $rows = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $m = -INF;
                for ($k = max(0, $x - $r); $k <= min($w - 1, $x + $r); $k++) {
                    $m = max($m, $values[$y * $w + $k]);
                }
                $rows[$y * $w + $x] = $m;
            }
        }

        $out = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $m = -INF;
                for ($k = max(0, $y - $r); $k <= min($h - 1, $y + $r); $k++) {
                    $m = max($m, $rows[$k * $w + $x]);
                }
                $out[$y * $w + $x] = $m;
            }
        }

        return $out;
    }
}
