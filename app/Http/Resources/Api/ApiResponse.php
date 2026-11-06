<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        $payload = ['success' => true, 'data' => $data, 'message' => $message];
        if ($meta !== []) $payload['meta'] = $meta;
        return response()->json($payload, $status);
    }

    public static function error(int $status, string $message, ?string $errorCode = null, array $errors = [], mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => $data,
            'message' => $message,
            'error_code' => $errorCode ?: match ($status) {
                401 => 'AUTHENTICATION_REQUIRED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND',
                409 => 'CONFLICT', 422 => 'VALIDATION_ERROR', 429 => 'RATE_LIMITED',
                default => 'REQUEST_FAILED',
            },
            'errors' => $errors,
        ], $status);
    }
}
