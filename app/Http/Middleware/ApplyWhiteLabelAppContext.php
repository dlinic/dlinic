<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Mobile\WhiteLabelAppResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A clinic's own (white-label) app loads the shared backend in its WebView.
 * When the request comes from such an app, run this request exactly as the
 * dedicated build of that clinic would: locked to the clinic, white-label UI.
 * The shared Dlinic (workspace) app and the website are left untouched.
 */
class ApplyWhiteLabelAppContext
{
    public function __construct(protected WhiteLabelAppResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $app = $this->resolver->forRequest($request);

        if ($app === null) {
            return $next($request);
        }

        $overrides = [
            'clinicapps.app_mode' => 'white_label',
            'tenancy.mode' => 'dedicated',
            'tenancy.dedicated_clinic_slug' => $app['clinic_slug'],
        ];
        $previous = [];
        foreach (array_keys($overrides) as $key) {
            $previous[$key] = config($key);
        }

        config($overrides);
        try {
            return $next($request);
        } finally {
            // Never let one app's clinic lock outlive its request (long-lived workers, tests).
            config($previous);
        }
    }
}
