<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Medical text stored encrypted with the app key. Rows written before
 * encryption was switched on are still read as plain text, so the switch
 * and the data migration do not have to happen at the same instant.
 */
class EncryptedText implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::decrypt((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Crypt::encryptString((string) $value);
    }

    public static function decrypt(string $stored): string
    {
        if (! self::looksEncrypted($stored)) {
            return $stored;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return $stored;
        }
    }

    /** Laravel's payload is base64 JSON holding iv, value and mac. */
    public static function looksEncrypted(string $stored): bool
    {
        if ($stored === '' || ! str_starts_with($stored, 'eyJ')) {
            return false;
        }
        $json = json_decode((string) base64_decode($stored, true), true);

        return is_array($json) && isset($json['iv'], $json['value'], $json['mac']);
    }
}
