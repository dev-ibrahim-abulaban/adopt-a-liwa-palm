<?php

namespace App\Support\Satellite;

/** Web Mercator maths for XYZ map tiles (256 px), as used by every web map. */
final class WebMercator
{
    public const TILE = 256;

    /** World pixel x at zoom $z. */
    public static function x(float $lng, int $z): float
    {
        return ($lng + 180) / 360 * self::TILE * (2 ** $z);
    }

    /** World pixel y at zoom $z. */
    public static function y(float $lat, int $z): float
    {
        $rad = deg2rad($lat);

        return (1 - log(tan($rad) + 1 / cos($rad)) / M_PI) / 2 * self::TILE * (2 ** $z);
    }

    public static function lng(float $x, int $z): float
    {
        return $x / (self::TILE * (2 ** $z)) * 360 - 180;
    }

    public static function lat(float $y, int $z): float
    {
        $n = M_PI - 2 * M_PI * $y / (self::TILE * (2 ** $z));

        return rad2deg(atan(sinh($n)));
    }

    /** Ground metres covered by one pixel at this latitude and zoom. */
    public static function metresPerPixel(float $lat, int $z): float
    {
        return 156543.03392 * cos(deg2rad($lat)) / (2 ** $z);
    }

    /** Distance in metres between two points (good enough below a few km). */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dy = ($lat2 - $lat1) * 111_320;
        $dx = ($lng2 - $lng1) * 111_320 * cos(deg2rad(($lat1 + $lat2) / 2));

        return sqrt($dx * $dx + $dy * $dy);
    }

    /**
     * Ray casting: is the point inside the polygon?
     *
     * @param  list<array{0: float, 1: float}>  $polygon  [[lat, lng], ...]
     */
    public static function inside(float $lat, float $lng, array $polygon): bool
    {
        $inside = false;
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$latI, $lngI] = $polygon[$i];
            [$latJ, $lngJ] = $polygon[$j];
            if ((($latI > $lat) !== ($latJ > $lat))
                && ($lng < ($lngJ - $lngI) * ($lat - $latI) / (($latJ - $latI) ?: 1e-12) + $lngI)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * Polygon area in square metres (shoelace on a local flat projection).
     *
     * @param  list<array{0: float, 1: float}>  $polygon
     */
    public static function area(array $polygon): float
    {
        $lat0 = array_sum(array_column($polygon, 0)) / max(count($polygon), 1);
        $k = 111_320 * cos(deg2rad($lat0));
        $sum = 0.0;
        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $sum += ($polygon[$j][1] * $k) * ($polygon[$i][0] * 111_320) - ($polygon[$i][1] * $k) * ($polygon[$j][0] * 111_320);
        }

        return abs($sum) / 2;
    }
}
