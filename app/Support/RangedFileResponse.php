<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * A stored file sent with support for "Range" requests (206 Partial Content). Phone players
 * (Android WebView / iOS) ask for voice notes and videos in pieces and refuse to play or seek
 * when the server only sends the whole file. Requests without a Range get the file as before.
 */
final class RangedFileResponse
{
    private const CHUNK = 262144;

    public static function make(Request $request, string $disk, string $path, string $fileName, array $headers, string $disposition): Response
    {
        $headers['Accept-Ranges'] = 'bytes';
        $range = (string) $request->headers->get('Range', '');
        $fs = Storage::disk($disk);

        if ($range === '' || ! preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m) || ($m[1] === '' && $m[2] === '')) {
            return $fs->response($path, $fileName, $headers, $disposition);
        }

        $size = (int) $fs->size($path);
        if ($m[1] === '') {
            $start = max(0, $size - (int) $m[2]);
            $end = $size - 1;
        } else {
            $start = (int) $m[1];
            $end = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
        }
        if ($size === 0 || $start > $end || $start >= $size) {
            return response('', 416, ['Content-Range' => "bytes */{$size}"]);
        }
        $length = $end - $start + 1;

        $driver = (string) config("filesystems.disks.{$disk}.driver", '');
        if ($driver === 's3') {
            // Only the asked-for bytes are fetched from R2.
            $object = $fs->getClient()->getObject([
                'Bucket' => config("filesystems.disks.{$disk}.bucket"),
                'Key' => $fs->path($path),
                'Range' => "bytes={$start}-{$end}",
            ]);
            $body = $object['Body'];
            $read = static fn (int $n) => $body->read($n);
            $eof = static fn () => $body->eof();
        } elseif ($driver === 'local') {
            $handle = $fs->readStream($path);
            if (! is_resource($handle) || fseek($handle, $start) !== 0) {
                return $fs->response($path, $fileName, $headers, $disposition);
            }
            $read = static fn (int $n) => (string) fread($handle, $n);
            $eof = static fn () => feof($handle);
        } else {
            return $fs->response($path, $fileName, $headers, $disposition);
        }

        $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        $headers['Content-Length'] = (string) $length;
        $headers['Content-Disposition'] = HeaderUtils::makeDisposition(
            $disposition,
            $fileName,
            Str::ascii($fileName) !== '' ? str_replace(['/', '\\', '%'], '_', Str::ascii($fileName)) : 'file'
        );

        return response()->stream(static function () use ($read, $eof, $length): void {
            $left = $length;
            while ($left > 0 && ! $eof()) {
                $chunk = $read(min(self::CHUNK, $left));
                if ($chunk === '') {
                    break;
                }
                $left -= strlen($chunk);
                echo $chunk;
                flush();
            }
        }, 206, $headers);
    }
}
