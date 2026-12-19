<?php

namespace App\Support\Satellite;

use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Satellite tiles from an XYZ tile server (config palm.imagery.url), kept in
 * storage/app/tiles so a farm is downloaded once. Drop tiles into that
 * folder (z/x/y.jpg) to scan from imagery you have, such as a drone map.
 */
class TileSource
{
    public function __construct(
        private readonly string $url,
        private readonly string $cacheDir,
    ) {}

    public static function fromConfig(): self
    {
        return new self(config('palm.imagery.url'), storage_path('app/tiles'));
    }

    public function tile(int $z, int $x, int $y): GdImage
    {
        $path = "{$this->cacheDir}/{$z}/{$x}/{$y}.jpg";

        if (! is_file($path)) {
            $response = Http::timeout(20)->retry(2, 500)
                ->withHeaders(['User-Agent' => 'AdoptALiwaPalm/1.0 (palm scan)'])
                ->get(strtr($this->url, ['{z}' => $z, '{x}' => $x, '{y}' => $y]));

            if (! $response->successful()) {
                throw new RuntimeException("Tile {$z}/{$x}/{$y} failed: HTTP {$response->status()}");
            }
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $response->body());
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image instanceof GdImage) {
            throw new RuntimeException("Tile {$z}/{$x}/{$y} is not an image");
        }

        return $image;
    }

    /**
     * One image covering world pixels [x0, x1) × [y0, y1) at zoom $z.
     */
    public function mosaic(int $z, int $x0, int $y0, int $x1, int $y1): GdImage
    {
        $canvas = imagecreatetruecolor($x1 - $x0, $y1 - $y0);
        $size = WebMercator::TILE;

        for ($ty = intdiv($y0, $size); $ty <= intdiv($y1 - 1, $size); $ty++) {
            for ($tx = intdiv($x0, $size); $tx <= intdiv($x1 - 1, $size); $tx++) {
                $tile = $this->tile($z, $tx, $ty);
                imagecopy($canvas, $tile, $tx * $size - $x0, $ty * $size - $y0, 0, 0, $size, $size);
            }
        }

        return $canvas;
    }
}
