<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;

/**
 * The phone of a doctor whose ended trial was deleted, kept only as a hash so that number cannot
 * start a second free trial. Nothing else about the clinic is kept.
 */
class TrialPhoneBlock extends Model
{
    use BelongsToCentral;

    public const UPDATED_AT = null;

    protected $fillable = ['phone_hash'];

    public static function hashFor(string $phone): string
    {
        return hash_hmac('sha256', PhoneNormalizer::normalize($phone), (string) config('app.key'));
    }

    public static function remember(?string $phone): void
    {
        if (PhoneNormalizer::normalize((string) $phone) === '') {
            return;
        }
        static::query()->firstOrCreate(['phone_hash' => static::hashFor((string) $phone)]);
    }

    public static function isBlocked(?string $phone): bool
    {
        return PhoneNormalizer::normalize((string) $phone) !== ''
            && static::query()->where('phone_hash', static::hashFor((string) $phone))->exists();
    }
}
