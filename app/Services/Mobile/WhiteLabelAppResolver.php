<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use App\Support\NativeShellIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Clinic\Models\ClinicApp;

/**
 * Maps an installed clinic (white-label) app to its clinic and app record.
 *
 * The app reports its package and clinic slug; both must belong to the same
 * clinic app record, so a package from one clinic can never unlock another.
 */
class WhiteLabelAppResolver
{
    private const CACHE_TTL_SECONDS = 300;

    private const ATTRIBUTE = '_white_label_app';

    public function __construct(protected TenantManager $tenantManager) {}

    /**
     * @return array{clinic_id:int, clinic_slug:string, app_id:int, app_name:string, version:?string, build_number:?int, status:?string, google_play_url:?string, app_store_url:?string, icon:?string}|null
     */
    public function forRequest(Request $request): ?array
    {
        if ($request->attributes->has(self::ATTRIBUTE)) {
            return $request->attributes->get(self::ATTRIBUTE);
        }

        $identity = NativeShellIdentity::fromRequest($request);
        $app = $identity && $identity->clinicSlug !== null
            ? $this->resolve($identity->package, $identity->clinicSlug)
            : null;
        $request->attributes->set(self::ATTRIBUTE, $app);

        return $app;
    }

    /**
     * Name and logo to show instead of the Dlinic brand inside a clinic's own app.
     *
     * @return array{name:string, logo_url:?string}|null
     */
    public function brandingForRequest(Request $request): ?array
    {
        if ($request->attributes->has(self::ATTRIBUTE.'_branding')) {
            return $request->attributes->get(self::ATTRIBUTE.'_branding');
        }

        $app = $this->forRequest($request);
        $branding = null;
        if ($app !== null) {
            $clinic = Clinic::query()->select(['id', 'name', 'name_en', 'logo'])->find($app['clinic_id']);
            $logoUrl = null;
            if ($clinic && $clinic->logo) {
                $logoUrl = asset('storage/'.$clinic->logo);
            } elseif ($app['icon']) {
                $logoUrl = app(\App\Services\Storage\StorageConfigService::class)->resolvePublicAssetUrl($app['icon']);
            }
            $branding = ['name' => (string) ($clinic?->name ?: $app['app_name']), 'logo_url' => $logoUrl ?: null];
        }
        $request->attributes->set(self::ATTRIBUTE.'_branding', $branding);

        return $branding;
    }

    public function resolve(string $package, string $clinicSlug): ?array
    {
        $key = 'white_label_app:v1:'.sha1(strtolower($package).'|'.strtolower($clinicSlug));

        // Unknown pairs are cached too, so a flood of made-up identities stays cheap.
        $cached = Cache::remember($key, self::CACHE_TTL_SECONDS, fn (): array => ['app' => $this->lookup($package, $clinicSlug)]);

        return $cached['app'] ?? null;
    }

    public static function forget(string $package, string $clinicSlug): void
    {
        Cache::forget('white_label_app:v1:'.sha1(strtolower($package).'|'.strtolower($clinicSlug)));
    }

    private function lookup(string $package, string $clinicSlug): ?array
    {
        $clinic = Clinic::query()->select(['id', 'slug', 'database_name', 'app_type'])->where('slug', $clinicSlug)->first();
        if (! $clinic || ($clinic->app_type ?? 'white_label') !== 'white_label') {
            return null;
        }

        try {
            $app = $this->tenantManager->runForRequiredClinicReadOnly((int) $clinic->id, fn () => ClinicApp::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where(fn ($query) => $query->where('android_package_name', $package)->orWhere('ios_bundle_id', $package))
                ->first(['id', 'clinic_id', 'app_name', 'app_mode', 'version', 'min_supported_version', 'build_number', 'status',
                    'google_play_url', 'app_store_url', 'icon']));
        } catch (\Throwable $exception) {
            Log::warning('White-label app lookup failed.', ['clinic_id' => $clinic->id, 'error' => $exception->getMessage()]);

            return null;
        }

        if (! $app || ($app->app_mode ?: 'white_label') !== 'white_label') {
            return null;
        }

        return [
            'clinic_id' => (int) $clinic->id,
            'clinic_slug' => (string) $clinic->slug,
            'app_id' => (int) $app->id,
            'app_name' => (string) $app->app_name,
            'version' => $app->version !== null ? (string) $app->version : null,
            'min_supported_version' => $app->min_supported_version ? (string) $app->min_supported_version : null,
            'build_number' => $app->build_number !== null ? (int) $app->build_number : null,
            'status' => $app->status !== null ? (string) $app->status : null,
            'google_play_url' => $app->google_play_url ?: null,
            'app_store_url' => $app->app_store_url ?: null,
            'icon' => $app->icon ?: null,
        ];
    }
}
