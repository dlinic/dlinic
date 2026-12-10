<?php

declare(strict_types=1);

namespace App\Services\Storage;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * MediaCompressionService
 * -----------------------
 * Compresses uploaded images to WebP (preserving medical legibility for prescriptions/labs)
 * and enforces Super Admin size limits for videos and PDFs.
 */
class MediaCompressionService
{
    public const FFMPEG_CACHE_KEY = 'media_ffmpeg_available_v1';

    private static ?bool $ffmpegAvailableMemo = null;

    private const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'pht',
        'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz',
        'js', 'mjs', 'cjs', 'exe', 'dll', 'sh', 'bash',
        'bat', 'cmd', 'vbs', 'ps1', 'cgi', 'pl', 'py', 'asp', 'aspx', 'jsp',
        // Less common web-active formats still served as text/html or script
        // by some server configurations (SSI, XSLT, MHTML, XML/XHTML variants).
        'shtm', 'stm', 'xht', 'xml', 'xsl', 'xslt', 'mht', 'mhtml',
        // Windows script/help payloads and Java archives.
        'wsf', 'wsh', 'hta', 'jar', 'class', 'scr', 'com', 'msi', 'reg',
    ];

    private const DANGEROUS_MIMES = [
        'text/html',
        'application/xhtml+xml',
        'image/svg+xml',
        'text/javascript',
        'application/javascript',
        'application/x-javascript',
        'text/x-php',
        'application/x-php',
        'application/x-httpd-php',
        'application/x-sh',
        'application/x-executable',
        'application/x-msdownload',
    ];

    public function __construct(
        protected StorageConfigService $storageConfig
    ) {}

    /**
     * Sanitize a file extension and neutralize dangerous executable/script extensions.
     */
    public function sanitizeExtension(string $extension, string $fallback = 'bin'): string
    {
        $clean = strtolower((string) preg_replace('/[^a-z0-9]/i', '', ltrim($extension, '.')));
        if ($clean === '' || in_array($clean, self::DANGEROUS_EXTENSIONS, true)) {
            return $fallback;
        }

        return $clean;
    }

    /**
     * Detect actual MIME type from raw binary content using finfo.
     */
    public function detectActualMime(string $rawBytes, string $fallbackMime = 'application/octet-stream'): string
    {
        if ($rawBytes === '' || ! class_exists(\finfo::class)) {
            return strtolower($fallbackMime);
        }

        try {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($rawBytes);
            if (is_string($detected) && $detected !== '') {
                return strtolower(trim(explode(';', $detected)[0]));
            }
        } catch (\Throwable) {
        }

        return strtolower($fallbackMime);
    }

    /**
     * Content-sniff an upload (the final bytes when available, otherwise the head of the
     * uploaded temp file), reject active content (HTML/SVG/JS/PHP/executables) and return
     * the MIME type that should be used as the stored object's Content-Type.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function assertSafeUploadAndDetectMime(UploadedFile $file, ?string $bytes, string $fallbackMime): string
    {
        if ($bytes === null) {
            $realPath = $file->getRealPath();
            $bytes = ($realPath && is_file($realPath))
                ? (string) @file_get_contents($realPath, false, null, 0, 1024 * 1024)
                : '';
        }

        $fallbackMime = strtolower(trim($fallbackMime)) ?: 'application/octet-stream';
        $detected = $this->detectActualMime($bytes, $fallbackMime);

        if ($this->isDangerousMime($detected) || $this->isDangerousMime($fallbackMime)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => __('نوع الملف المرفوع غير مسموح به لأسباب أمنية.'),
            ]);
        }

        // finfo reports octet-stream for content it cannot classify; keep the server-side
        // guessed type in that case (already checked as non-dangerous above).
        return $detected === 'application/octet-stream' ? $fallbackMime : $detected;
    }

    /**
     * Check whether a MIME type represents active script/HTML/executable content.
     */
    public function isDangerousMime(string $mimeType): bool
    {
        $clean = strtolower(trim(explode(';', $mimeType)[0]));

        return in_array($clean, self::DANGEROUS_MIMES, true);
    }

    /**
     * Check whether a MIME type is safe to render inline in a browser or WebView.
     */
    public function isSafeInlineMime(string $mimeType): bool
    {
        $clean = strtolower(trim(explode(';', $mimeType)[0]));
        if ($this->isDangerousMime($clean)) {
            return false;
        }

        if (in_array($clean, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'], true)) {
            return true;
        }

        return str_starts_with($clean, 'audio/') || str_starts_with($clean, 'video/');
    }

    /**
     * Validate file size against Super Admin thresholds for videos and PDFs.
     *
     * @return array{valid: bool, message: ?string}
     */
    public function validateSizeLimits(int $bytes, string $mimeType, string $extension = ''): array
    {
        $mime = strtolower($mimeType);
        $ext = strtolower($extension);

        if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'mov', 'avi', 'mkv', '3gp', '3gpp', 'webm'], true)) {
            $maxBytes = $this->storageConfig->maxVideoBytes();
            if ($bytes > $maxBytes) {
                $maxMb = (int) round($maxBytes / (1024 * 1024));

                return [
                    'valid' => false,
                    'message' => __('حجم الفيديو يتجاوز الحد الأقصى المسموح به (:max ميجابايت).', ['max' => $maxMb]),
                ];
            }
        }

        if ($mime === 'application/pdf' || $ext === 'pdf') {
            $maxBytes = $this->storageConfig->maxPdfBytes();
            if ($bytes > $maxBytes) {
                $maxMb = (int) round($maxBytes / (1024 * 1024));

                return [
                    'valid' => false,
                    'message' => __('حجم ملف الـ PDF يتجاوز الحد الأقصى المسموح به (:max ميجابايت).', ['max' => $maxMb]),
                ];
            }
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Compress an UploadedFile if it is a supported raster image, returning normalized payload.
     * Non-image files (such as videos and PDFs) are NOT read into PHP memory; callers should stream them.
     *
     * @return array{
     *     bytes: ?string,
     *     extension: string,
     *     mime_type: string,
     *     file_name: string,
     *     original_size: int,
     *     stored_size: int,
     *     compressed: bool
     * }
     */
    public function processUploadedFile(UploadedFile $file, string $profile = 'standard'): array
    {
        $originalName = basename(trim((string) $file->getClientOriginalName())) ?: 'file';
        $clientExt = $this->sanitizeExtension((string) $file->getClientOriginalExtension(), '');
        $guessedExt = $this->sanitizeExtension((string) ($file->guessExtension() ?: ''), '');
        $extension = $clientExt !== '' ? $clientExt : ($guessedExt !== '' ? $guessedExt : 'bin');
        $mimeType = strtolower((string) ($file->getMimeType() ?: 'application/octet-stream'));
        $realPath = $file->getRealPath();
        $reportedSize = (int) ($file->getSize() ?: 0);
        $actualDiskSize = ($realPath && is_file($realPath)) ? (int) (@filesize($realPath) ?: 0) : 0;
        $effectiveSize = $actualDiskSize > 0 ? $actualDiskSize : $reportedSize;

        $isRasterCandidate = $this->isSupportedRasterImage($extension, $mimeType);

        // Avoid loading large non-image files (e.g. 20 MB videos or PDFs) into PHP memory.
        if (! $isRasterCandidate || $actualDiskSize === 0 || $actualDiskSize > 25 * 1024 * 1024) {
            return [
                'bytes' => null,
                'extension' => $extension,
                'mime_type' => $mimeType,
                'file_name' => $originalName,
                'original_size' => $effectiveSize,
                'stored_size' => $effectiveSize,
                'compressed' => false,
            ];
        }

        $rawBytes = (string) @file_get_contents($realPath);
        $result = $this->processBytes($rawBytes, $originalName, $extension, $mimeType, $profile);
        if (! $result['compressed'] && $result['stored_size'] === 0 && $reportedSize > 0) {
            $result['original_size'] = $reportedSize;
            $result['stored_size'] = $reportedSize;
        }

        return $result;
    }

    /**
     * Compress raw binary bytes if they represent a supported raster image,
     * guaranteeing EXIF/GPS/XMP metadata stripping for all valid raster images.
     *
     * @return array{
     *     bytes: string,
     *     extension: string,
     *     mime_type: string,
     *     file_name: string,
     *     original_size: int,
     *     stored_size: int,
     *     compressed: bool
     * }
     */
    public function processBytes(
        string $rawBytes,
        string $fileName,
        string $extension,
        string $mimeType,
        string $profile = 'standard'
    ): array {
        $originalSize = strlen($rawBytes);
        $cleanExt = $this->sanitizeExtension($extension, 'bin');
        $cleanMime = strtolower($mimeType);

        if ($rawBytes === '' || ! $this->isSupportedRasterImage($cleanExt, $cleanMime)) {
            return [
                'bytes' => $rawBytes,
                'extension' => $cleanExt,
                'mime_type' => $cleanMime,
                'file_name' => $fileName,
                'original_size' => $originalSize,
                'stored_size' => $originalSize,
                'compressed' => false,
            ];
        }

        $preserveOriginalFormat = $profile === 'store_asset'
            || ! $this->storageConfig->isImageCompressionEnabled()
            || ! function_exists('imagewebp');

        if ($preserveOriginalFormat) {
            // Preserve native PNG/JPG format and full store dimensions (e.g. 1024x1024 / 2732x2732)
            // while still applying EXIF orientation and stripping all EXIF/GPS/XMP metadata via GD.
            $quality = $profile === 'store_asset' ? 95 : 92;
            $strippedBytes = $this->reencodeWithoutMetadata($rawBytes, $cleanExt, $quality, null);
            if ($strippedBytes !== null && strlen($strippedBytes) > 0) {
                $storedSize = strlen($strippedBytes);

                return [
                    'bytes' => $strippedBytes,
                    'extension' => $cleanExt,
                    'mime_type' => $cleanMime,
                    'file_name' => $fileName,
                    'original_size' => $originalSize,
                    'stored_size' => $storedSize,
                    'compressed' => $storedSize < $originalSize,
                ];
            }

            return [
                'bytes' => $rawBytes,
                'extension' => $cleanExt,
                'mime_type' => $cleanMime,
                'file_name' => $fileName,
                'original_size' => $originalSize,
                'stored_size' => $originalSize,
                'compressed' => false,
            ];
        }

        $profileConfig = $this->storageConfig->compressionProfile($profile);
        $webpBytes = $this->convertToWebp($rawBytes, $cleanMime, $profile);
        $baseName = pathinfo($fileName, PATHINFO_FILENAME) ?: 'image';

        if ($webpBytes !== null && strlen($webpBytes) > 0) {
            if (strlen($webpBytes) < $originalSize) {
                return [
                    'bytes' => $webpBytes,
                    'extension' => 'webp',
                    'mime_type' => 'image/webp',
                    'file_name' => $baseName.'.webp',
                    'original_size' => $originalSize,
                    'stored_size' => strlen($webpBytes),
                    'compressed' => true,
                ];
            }

            // Never fall back to unstripped $rawBytes: re-encode in the original format via GD
            // so EXIF/GPS/XMP metadata is always stripped, and keep whichever clean output is smaller.
            $strippedOriginal = $this->reencodeWithoutMetadata(
                $rawBytes,
                $cleanExt,
                $profileConfig['quality'],
                $profileConfig['max_px']
            );

            if ($strippedOriginal !== null && strlen($strippedOriginal) > 0 && strlen($strippedOriginal) <= strlen($webpBytes)) {
                $storedSize = strlen($strippedOriginal);

                return [
                    'bytes' => $strippedOriginal,
                    'extension' => $cleanExt,
                    'mime_type' => $cleanMime,
                    'file_name' => $fileName,
                    'original_size' => $originalSize,
                    'stored_size' => $storedSize,
                    'compressed' => $storedSize < $originalSize,
                ];
            }

            return [
                'bytes' => $webpBytes,
                'extension' => 'webp',
                'mime_type' => 'image/webp',
                'file_name' => $baseName.'.webp',
                'original_size' => $originalSize,
                'stored_size' => strlen($webpBytes),
                'compressed' => false,
            ];
        }

        return [
            'bytes' => $rawBytes,
            'extension' => $cleanExt,
            'mime_type' => $cleanMime,
            'file_name' => $fileName,
            'original_size' => $originalSize,
            'stored_size' => $originalSize,
            'compressed' => false,
        ];
    }

    /**
     * Derive the deterministic WebP thumbnail path for a stored raster image path.
     */
    public static function thumbnailPathFor(?string $originalPath): ?string
    {
        if (! is_string($originalPath) || trim($originalPath) === '') {
            return null;
        }

        $clean = ltrim(trim($originalPath), '/');
        if (str_contains($clean, '/thumbs/') || str_starts_with($clean, 'thumbs/')) {
            return null;
        }

        $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $dir = pathinfo($clean, PATHINFO_DIRNAME);
        $baseName = pathinfo($clean, PATHINFO_FILENAME);
        if ($baseName === '') {
            return null;
        }

        $prefix = ($dir !== '' && $dir !== '.') ? $dir.'/thumbs/' : 'thumbs/';

        return $prefix.$baseName.'.webp';
    }

    /**
     * Generate a lightweight WebP thumbnail from raw image bytes.
     */
    public function generateThumbnail(string $rawBytes, int $maxPx = 160, int $quality = 78): ?string
    {
        if ($rawBytes === '' || $maxPx <= 0 || ! function_exists('imagewebp')) {
            return null;
        }

        return $this->encodeViaGd($rawBytes, IMAGETYPE_WEBP, $maxPx, $quality);
    }

    /**
     * Check whether the file is a supported raster image (JPG/PNG/WebP), excluding SVG/GIF/BMP.
     */
    public function isSupportedRasterImage(string $extension, string $mimeType): bool
    {
        $cleanExt = strtolower($extension);
        $cleanMime = strtolower($mimeType);
        $rasterMimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $rasterExts = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($cleanMime, ['image/svg+xml', 'image/gif', 'image/bmp', 'image/x-ms-bmp'], true)
            || in_array($cleanExt, ['svg', 'gif', 'bmp'], true)) {
            return false;
        }

        return in_array($cleanMime, $rasterMimes, true) || in_array($cleanExt, $rasterExts, true);
    }

    public static function resetFfmpegCache(): void
    {
        self::$ffmpegAvailableMemo = null;
    }

    /**
     * Detect whether the FFmpeg binary is available on this host (memoized + cached).
     */
    public function isFfmpegAvailable(): bool
    {
        if (self::$ffmpegAvailableMemo !== null) {
            return self::$ffmpegAvailableMemo;
        }

        $cached = Cache::get(self::FFMPEG_CACHE_KEY);
        if (is_bool($cached)) {
            self::$ffmpegAvailableMemo = $cached;

            return $cached;
        }

        $available = false;
        if (function_exists('exec')) {
            try {
                $command = PHP_OS_FAMILY === 'Windows' ? 'where ffmpeg 2>NUL' : 'command -v ffmpeg 2>/dev/null';
                $output = [];
                $exitCode = 1;
                @exec($command, $output, $exitCode);
                $available = $exitCode === 0 && ! empty($output);
            } catch (\Throwable) {
                $available = false;
            }
        }

        Cache::put(self::FFMPEG_CACHE_KEY, $available, 600);
        self::$ffmpegAvailableMemo = $available;

        return $available;
    }

    private function convertToWebp(string $rawBytes, string $mimeType, string $profile): ?string
    {
        $profileConfig = $this->storageConfig->compressionProfile($profile);

        return $this->encodeViaGd(
            $rawBytes,
            IMAGETYPE_WEBP,
            $profileConfig['max_px'],
            $profileConfig['quality']
        );
    }

    private function reencodeWithoutMetadata(string $rawBytes, string $extension, int $quality, ?int $maxPx): ?string
    {
        $info = @getimagesizefromstring($rawBytes);
        $detectedType = is_array($info) ? (int) ($info[2] ?? 0) : 0;

        $targetType = match ($detectedType) {
            IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP => $detectedType,
            default => match (strtolower($extension)) {
                'jpg', 'jpeg' => IMAGETYPE_JPEG,
                'png' => IMAGETYPE_PNG,
                'webp' => IMAGETYPE_WEBP,
                default => 0,
            },
        };

        if ($targetType === 0) {
            return null;
        }

        return $this->encodeViaGd($rawBytes, $targetType, $maxPx, $quality);
    }

    private function encodeViaGd(string $rawBytes, int $targetImageType, ?int $maxPx, int $quality): ?string
    {
        try {
            $info = @getimagesizefromstring($rawBytes);
            if (! is_array($info) || ($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0) {
                return null;
            }

            [$width, $height] = [(int) $info[0], (int) $info[1]];
            $sourceType = (int) ($info[2] ?? 0);

            // Guard against decompression bombs that would exhaust PHP memory.
            if ($width > 12000 || $height > 12000 || ($width * $height * 5) > 134217728) {
                return null;
            }

            $source = @imagecreatefromstring($rawBytes);
            if (! $source) {
                return null;
            }

            if ($sourceType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $source = $this->applyExifOrientation($source, $rawBytes);
                $width = imagesx($source);
                $height = imagesy($source);
            }

            if (! imageistruecolor($source)) {
                imagepalettetotruecolor($source);
            }
            imagealphablending($source, false);
            imagesavealpha($source, true);

            $target = $source;
            if ($maxPx !== null && $maxPx > 0 && max($width, $height) > $maxPx) {
                $ratio = $maxPx / max($width, $height);
                $newW = max(1, (int) round($width * $ratio));
                $newH = max(1, (int) round($height * $ratio));

                $resized = imagecreatetruecolor($newW, $newH);
                if ($resized) {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                    imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
                    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $width, $height);
                    $target = $resized;
                }
            }

            ob_start();
            $encoded = match ($targetImageType) {
                IMAGETYPE_WEBP => function_exists('imagewebp') ? @imagewebp($target, null, $quality) : false,
                IMAGETYPE_PNG => function_exists('imagepng') ? @imagepng($target, null, 6) : false,
                IMAGETYPE_JPEG => function_exists('imagejpeg') ? @imagejpeg($target, null, $quality) : false,
                default => false,
            };
            $encodedBytes = ob_get_clean();

            unset($target, $source);

            if (! $encoded || ! is_string($encodedBytes) || $encodedBytes === '') {
                return null;
            }

            return $encodedBytes;
        } catch (\Throwable $e) {
            Log::debug('MediaCompressionService::encodeViaGd fallback to original: '.$e->getMessage());

            return null;
        }
    }

    private function applyExifOrientation(\GdImage $image, string $rawBytes): \GdImage
    {
        try {
            $stream = @fopen('php://memory', 'rb+');
            if (! $stream) {
                return $image;
            }
            fwrite($stream, $rawBytes);
            rewind($stream);
            $exif = @exif_read_data($stream);
            fclose($stream);

            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => @imagerotate($image, 180, 0),
                6 => @imagerotate($image, -90, 0),
                8 => @imagerotate($image, 90, 0),
                default => false,
            };

            return $rotated instanceof \GdImage ? $rotated : $image;
        } catch (\Throwable) {
            return $image;
        }
    }
}
