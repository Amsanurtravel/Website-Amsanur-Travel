<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * WebP copies of an uploaded photo at a few widths, next to the original on
 * the public disk: "gallery/abc.jpg" gets "gallery/abc-480.webp" and so on.
 * Phones then download a small file instead of the 4 MB original.
 */
class ResponsiveImage
{
    /**
     * Writes the missing variants. Returns the original's width and height.
     *
     * @param  list<int>  $widths
     * @return array{0: int, 1: int}|null
     */
    public static function generate(string $path, array $widths): ?array
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $source = static::load($disk->path($path));

        if (! $source) {
            return null;
        }

        [$width, $height] = [imagesx($source), imagesy($source)];

        foreach ($widths as $target) {
            $variant = static::variantPath($path, $target);

            if ($disk->exists($variant)) {
                continue;
            }

            // Never upscale: a small original keeps its own size.
            $w = min($target, $width);
            $h = (int) round($height * $w / $width);
            $resized = imagecreatetruecolor($w, $h);
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $w, $h, $width, $height);
            imagewebp($resized, $disk->path($variant), 80);
            unset($resized); // Frees the bitmap now; a 2400 px photo holds about 15 MB.
        }

        unset($source);

        return [$width, $height];
    }

    /**
     * @param  list<int>  $widths
     */
    public static function delete(?string $path, array $widths): void
    {
        if (! $path) {
            return;
        }

        Storage::disk('public')->delete([$path, ...array_map(fn (int $w) => static::variantPath($path, $w), $widths)]);
    }

    public static function url(string $path, int $width): string
    {
        $disk = Storage::disk('public');
        $variant = static::variantPath($path, $width);

        return $disk->url($disk->exists($variant) ? $variant : $path);
    }

    /**
     * Only the variants that exist, each described by its real width (a
     * small original was not upscaled, so its "1600" copy may be 1200 wide).
     *
     * @param  list<int>  $widths
     */
    public static function srcset(string $path, array $widths, ?int $originalWidth = null): string
    {
        $disk = Storage::disk('public');

        return collect($widths)
            ->filter(fn (int $w) => $disk->exists(static::variantPath($path, $w)))
            ->mapWithKeys(fn (int $w) => [min($w, $originalWidth ?: $w) => $disk->url(static::variantPath($path, $w))])
            ->map(fn (string $url, int $w) => $url.' '.$w.'w')
            ->implode(', ');
    }

    public static function variantPath(string $path, int $width): string
    {
        return preg_replace('/\.[a-z0-9]+$/i', '', $path).'-'.$width.'.webp';
    }

    private static function load(string $file): ?GdImage
    {
        try {
            $image = match (@getimagesize($file)[2] ?? null) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($file),
                IMAGETYPE_PNG => imagecreatefrompng($file),
                IMAGETYPE_WEBP => imagecreatefromwebp($file),
                default => null,
            };
        } catch (Throwable) {
            return null;
        }

        if (! $image) {
            return null;
        }

        // Phone photos are often stored sideways with a rotation flag.
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file)['Orientation'] ?? 1) : 1;
        $rotated = match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        return $rotated ?: $image;
    }
}
