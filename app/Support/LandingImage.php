<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Landing page images: a WebP copy is made next to each PNG/JPG (same name, .webp)
 * and the page links to it whenever it exists. The original stays as the source.
 */
class LandingImage
{
    private const QUALITY = 82;

    /** @var array<string, string> */
    private static array $resolved = [];

    /** The WebP copy's path when there is one, otherwise the path itself. */
    public static function webp(?string $relativePath): string
    {
        $relativePath = (string) $relativePath;
        if ($relativePath === '' || preg_match('#^(https?:)?//#i', $relativePath)) {
            return $relativePath;
        }

        return self::$resolved[$relativePath] ??= (function () use ($relativePath) {
            $candidate = self::webpPathFor($relativePath);

            return $candidate !== null && is_file(public_path($candidate)) ? $candidate : $relativePath;
        })();
    }

    /**
     * Writes the WebP copy of a PNG/JPG under public/ (kept if already newer).
     * Returns its path, or null when the file cannot be converted.
     */
    public static function makeWebp(string $relativePath): ?string
    {
        $target = self::webpPathFor($relativePath);
        $source = public_path(ltrim($relativePath, '/'));
        if ($target === null || ! is_file($source) || ! function_exists('imagewebp')) {
            return null;
        }
        $targetFull = public_path($target);
        if (is_file($targetFull) && filemtime($targetFull) >= filemtime($source)) {
            return $target;
        }

        $info = @getimagesize($source);
        // Very large images are left alone (memory), as are odd types.
        if (! $info || ($info[0] * $info[1]) > 40_000_000) {
            return null;
        }
        $image = match ($info[2]) {
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            default => false,
        };
        if (! $image) {
            return null;
        }
        if ($info[2] === IMAGETYPE_PNG) {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }
        $ok = imagewebp($image, $targetFull, self::QUALITY);
        imagedestroy($image);
        unset(self::$resolved[$relativePath]);

        return $ok ? $target : null;
    }

    /** Removes the WebP copy that belongs to an image being deleted. */
    public static function deleteWebp(string $relativePath): void
    {
        $target = self::webpPathFor($relativePath);
        if ($target !== null && File::exists(public_path($target))) {
            File::delete(public_path($target));
        }
        unset(self::$resolved[$relativePath]);
    }

    private static function webpPathFor(string $relativePath): ?string
    {
        $relativePath = ltrim($relativePath, '/');

        return preg_match('/\.(png|jpe?g)$/i', $relativePath)
            ? preg_replace('/\.(png|jpe?g)$/i', '.webp', $relativePath)
            : null;
    }
}
