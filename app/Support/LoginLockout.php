<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Five wrong passwords for one account lock its sign-in for 15 minutes, wherever they were typed
 * (the app or the clinic web dashboard, from any address). Only wrong passwords count, and a
 * successful sign-in or a password reset starts the count again.
 */
final class LoginLockout
{
    public const MAX_FAILURES = 5;

    public const LOCK_MINUTES = 15;

    /** The account a sign-in is for: its phone (normalized) or, failing that, its email. */
    public static function account(string $login): string
    {
        $login = trim($login);
        $phone = PhoneNormalizer::normalize($login);

        return $phone !== '' && ! str_contains($login, '@') ? 'phone:'.$phone : 'login:'.mb_strtolower($login);
    }

    public static function secondsLeft(string $account): int
    {
        return max(0, (int) Cache::get(self::key($account).':until', 0) - now()->getTimestamp());
    }

    public static function minutesLeft(string $account): int
    {
        return max(1, (int) ceil(self::secondsLeft($account) / 60));
    }

    public static function failed(string $account): void
    {
        $key = self::key($account);
        Cache::add($key.':count', 0, now()->addMinutes(self::LOCK_MINUTES));
        $count = (int) Cache::increment($key.':count');

        if ($count >= self::MAX_FAILURES) {
            $until = now()->addMinutes(self::LOCK_MINUTES);
            Cache::put($key.':until', $until->getTimestamp(), $until);
            Cache::forget($key.':count');
        }
    }

    public static function clear(string $account): void
    {
        $key = self::key($account);
        Cache::forget($key.':count');
        Cache::forget($key.':until');
    }

    public static function messageAr(string $account): string
    {
        return __('تم إيقاف الدخول لهذا الحساب مؤقتاً بعد 5 محاولات بكلمة مرور خاطئة. حاول مرة أخرى بعد :minutes دقيقة، أو استخدم «نسيت كلمة المرور».', ['minutes' => self::minutesLeft($account)], 'ar');
    }

    public static function messageEn(string $account): string
    {
        return __('تم إيقاف الدخول لهذا الحساب مؤقتاً بعد 5 محاولات بكلمة مرور خاطئة. حاول مرة أخرى بعد :minutes دقيقة، أو استخدم «نسيت كلمة المرور».', ['minutes' => self::minutesLeft($account)], 'en');
    }

    private static function key(string $account): string
    {
        return 'login-lockout:'.sha1($account);
    }
}
