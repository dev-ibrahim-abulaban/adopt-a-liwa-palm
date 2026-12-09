<?php

namespace Tests\Unit;

use App\Support\Satellite\PalmDetector;
use App\Support\Satellite\WebMercator;
use PHPUnit\Framework\TestCase;

class PalmDetectorTest extends TestCase
{
    /** A sand image with dark green crowns and grey shadows, like a Liwa orchard. */
    public static function orchard(int $w, int $h, array $centres, bool $shadows = true): \GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 222, 188, 140));
        mt_srand(5);
        for ($i = 0; $i < 3000; $i++) {
            // Sand texture
            $c = mt_rand(-12, 12);
            imagesetpixel($img, mt_rand(0, $w - 1), mt_rand(0, $h - 1), imagecolorallocate($img, 222 + $c, 188 + $c, 140 + $c));
        }
        $shadow = imagecolorallocate($img, 128, 116, 100);
        $crown = imagecolorallocate($img, 70, 86, 52);
        $core = imagecolorallocate($img, 52, 66, 38);
        foreach ($centres as [$x, $y]) {
            if ($shadows) {
                imagefilledellipse($img, $x + 7, $y + 5, 12, 10, $shadow);
            }
            imagefilledellipse($img, $x, $y, 13, 13, $crown);
            imagefilledellipse($img, $x, $y, 5, 5, $core);
        }

        return $img;
    }

    public function test_it_finds_each_crown_once_and_ignores_shadows(): void
    {
        $centres = [];
        for ($row = 0; $row < 4; $row++) {
            for ($col = 0; $col < 5; $col++) {
                $centres[] = [30 + $col * 22 + ($row % 2) * 4, 30 + $row * 22];
            }
        }
        $found = (new PalmDetector)->detect(self::orchard(180, 140, $centres), 0.55);

        $this->assertCount(count($centres), $found);
        foreach ($centres as [$x, $y]) {
            $nearest = min(array_map(fn ($p) => hypot($p['x'] - $x - 0.5, $p['y'] - $y - 0.5), $found));
            $this->assertLessThan(2.0, $nearest, "crown at {$x},{$y}");
        }
    }

    public function test_empty_sand_has_no_palms(): void
    {
        $this->assertSame([], (new PalmDetector)->detect(self::orchard(120, 120, []), 0.55));
    }

    public function test_web_mercator_round_trip_and_polygon(): void
    {
        $x = WebMercator::x(53.7868, 18);
        $y = WebMercator::y(23.1412, 18);
        $this->assertEqualsWithDelta(53.7868, WebMercator::lng($x, 18), 1e-9);
        $this->assertEqualsWithDelta(23.1412, WebMercator::lat($y, 18), 1e-9);
        $this->assertEqualsWithDelta(0.5496, WebMercator::metresPerPixel(23.1412, 18), 0.001);

        $square = [[23.0, 53.0], [23.0, 53.001], [23.001, 53.001], [23.001, 53.0]];
        $this->assertTrue(WebMercator::inside(23.0005, 53.0005, $square));
        $this->assertFalse(WebMercator::inside(23.002, 53.0005, $square));
        $this->assertEqualsWithDelta(111.32 * 102.4, WebMercator::area($square), 300);
    }
}
