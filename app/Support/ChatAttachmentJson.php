<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Chat attachments the app loads as JSON (base64) are held whole in the server's memory,
 * so only small files go that way. A larger file gets this reply, and the app downloads
 * the raw file from the same address instead (streamed, without "format=json").
 */
final class ChatAttachmentJson
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    public static function tooLarge(int $bytes): bool
    {
        return $bytes > self::MAX_BYTES;
    }

    public static function useRawDownload(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'raw' => true,
            'message' => __('الملف أكبر من أن يُحمَّل بهذه الطريقة.'),
        ], 413, ['Cache-Control' => 'private, no-store']);
    }
}
