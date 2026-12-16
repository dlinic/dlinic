<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\PersonalAccessToken;
use Illuminate\Http\Request;

/**
 * The API token a clinic web dashboard session hands to its pages. It must die with the
 * session: otherwise every sign-in leaves a year-long token behind.
 */
final class ClinicWebApiToken
{
    public const SESSION_KEY = 'clinic_web_api_token';

    public static function revoke(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $plain = $request->session()->pull(self::SESSION_KEY);
        if (! is_string($plain) || $plain === '') {
            return;
        }

        try {
            PersonalAccessToken::findToken($plain)?->delete();
        } catch (\Throwable) {
            // The session is being closed anyway; a token left here still expires on its own.
        }
    }
}
