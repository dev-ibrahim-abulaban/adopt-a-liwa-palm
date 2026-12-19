<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves an uploaded photo on the public disk, no wider or taller than
 * 1600 px, so pages stay light on a phone at the farm.
 */
class Photo
{
    public const MAX = 1600;

    public static function store(UploadedFile $file, string $dir): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $image) {
            return $file->store($dir, 'public');
        }

        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX / max($w, $h));
        if ($scale < 1) {
            $resized = imagescale($image, (int) round($w * $scale), (int) round($h * $scale));
            imagedestroy($image);
            $image = $resized;
        }

        ob_start();
        imagejpeg($image, null, 82);
        imagedestroy($image);
        $path = $dir.'/'.Str::random(32).'.jpg';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
