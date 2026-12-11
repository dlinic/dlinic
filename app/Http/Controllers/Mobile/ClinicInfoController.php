<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicPolicy;
use Modules\Patient\Models\Patient;

class ClinicInfoController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    public function terms(Request $request): View
    {
        return $this->renderInfoPage($request, ClinicPolicy::TYPE_TERMS, 'mobile.info.policy');
    }

    public function refundPolicy(Request $request): View
    {
        return $this->renderInfoPage($request, ClinicPolicy::TYPE_REFUND, 'mobile.info.policy');
    }

    public function privacyPolicy(Request $request): View
    {
        return $this->renderInfoPage($request, ClinicPolicy::TYPE_PRIVACY, 'mobile.info.policy');
    }

    public function contactUs(Request $request): View
    {
        return $this->renderInfoPage($request, ClinicPolicy::TYPE_CONTACT, 'mobile.info.contact');
    }

    public function aboutUs(Request $request): View
    {
        return $this->renderInfoPage($request, ClinicPolicy::TYPE_ABOUT, 'mobile.info.policy');
    }

    private function renderInfoPage(Request $request, string $type, string $view): View
    {
        $clinic = $this->resolveClinicForPatient($request);

        if (! $clinic) {
            return view($view, [
                'data' => [
                    'clinic'      => null,
                    'clinic_id'   => null,
                    'clinic_name' => null,
                    'doctor_name' => null,
                    'type'        => $type,
                    'title'       => ClinicPolicy::getDefaultTitle($type, app()->getLocale()),
                    'content'     => null,
                    'meta'        => [],
                    'updated_at'  => null,
                ],
            ]);
        }

        $this->ensureTenantConnection($clinic);

        $policy = ClinicPolicy::getOrCreatePolicy((int) $clinic->id, $type, $clinic);
        $meta = is_array($policy->meta)
            ? $policy->meta
            : (ClinicPolicy::getDefaultMeta($type, $clinic) ?? []);

        // Respect stored English sibling columns when the visitor locale is English,
        // with a graceful fallback to the Arabic base content.
        $localizedTitle = $policy->localized('title');
        $localizedContent = $policy->localized('content');

        // English visitors: when the clinic never changed the built-in Arabic text and wrote no
        // English, show the built-in English text instead of the Arabic default.
        if (app()->getLocale() === 'en') {
            if (blank($policy->title_en) && $policy->title === ClinicPolicy::getDefaultTitle($type, 'ar')) {
                $localizedTitle = ClinicPolicy::getDefaultTitle($type, 'en');
            }
            if (blank($policy->content_en) && trim((string) $policy->content) === trim(ClinicPolicy::getDefaultContent($type, $clinic, 'ar'))) {
                $localizedContent = ClinicPolicy::getDefaultContent($type, $clinic, 'en');
            }
        }

        if ($type === ClinicPolicy::TYPE_CONTACT) {
            $meta['working_hours_lines'] = $this->contactWorkingHours($clinic, $meta);
        }

        return view($view, [
            'data' => [
                'clinic'      => $clinic,
                'clinic_id'   => $clinic->id,
                'clinic_name' => $clinic->name,
                'doctor_name' => $clinic->doctor_name,
                'clinic_logo' => $clinic->logo_url,
                'type'        => $policy->type,
                'title'       => $localizedTitle ?: ClinicPolicy::getDefaultTitle($type, app()->getLocale()),
                'content'     => $localizedContent,
                'meta'        => $meta,
                'updated_at'  => $policy->updated_at?->format('Y-m-d'),
            ],
        ]);
    }

    private function resolveClinicForPatient(Request $request): ?Clinic
    {
        $patient = auth('patient')->user() ?? $request->user('patient') ?? $request->user();
        if ($patient instanceof Patient || $patient instanceof \App\Models\Patient) {
            $acting = $this->resolveActingPatient($request, $patient);
            if ($acting->clinic_id) {
                $clinic = Clinic::where('id', (int) $acting->clinic_id)->where('status', 'active')->first();
                if ($clinic) {
                    return $clinic;
                }
            }
        }

        $rawClinicId = $request->query('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? $request->header('x-clinic-id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id');

        if ($rawClinicId !== null && is_scalar($rawClinicId) && preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId)) {
            $clinic = Clinic::where('id', (int) $rawClinicId)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        if ($request->filled('slug')) {
            $clinic = Clinic::where('slug', (string) $request->query('slug'))->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        if (config('clinicapps.app_mode') === 'white_label' || ! app()->environment('production')) {
            return Clinic::where('status', 'active')->first();
        }

        return null;
    }

    private function ensureTenantConnection(Clinic $clinic): void
    {
        if (app()->runningUnitTests() || ! config('tenancy.multi_database', true) || config('database.default') === 'sqlite') {
            return;
        }

        try {
            $this->tenantManager->setTenant($clinic);
            if ($clinic->getDatabaseName()) {
                $this->tenantManager->switchDatabase($clinic->getDatabaseName());
            }
        } catch (\Throwable) {
        }
    }

    /**
     * The hours shown on "contact us": what the clinic wrote, or else its real branch
     * schedules. The old built-in "Saturday to Thursday 10 AM - 10 PM" counts as unset.
     *
     * @return list<string>
     */
    private function contactWorkingHours(Clinic $clinic, array $meta): array
    {
        $written = ClinicPolicy::ownWorkingHours($meta);
        if ($written !== '') {
            return [$written];
        }

        try {
            $branches = app(\App\Services\Mobile\BookingService::class)->getAvailableBranches((int) $clinic->id);
        } catch (\Throwable) {
            return [];
        }

        $withHours = array_values(array_filter($branches, fn ($branch) => ! empty($branch['schedule_text'])));
        if (count($withHours) === 1) {
            return [$withHours[0]['schedule_text']];
        }

        return array_map(fn ($branch) => $branch['name'].': '.$branch['schedule_text'], $withHours);
    }
}
