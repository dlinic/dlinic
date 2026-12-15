<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Same as Laravel's "array" cast (any value is JSON-encoded, and read back as it
 * was written, a plain string included), but stored encrypted. Old plain JSON rows
 * still read.
 */
class EncryptedJsonArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        return json_decode(EncryptedText::decrypt((string) $value), true);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return Crypt::encryptString((string) json_encode($value, JSON_UNESCAPED_UNICODE));
    }
}
