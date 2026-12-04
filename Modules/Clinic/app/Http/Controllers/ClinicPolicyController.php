<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Concerns\SerializesModuleApiPayload;
use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest;
use Modules\Clinic\Http\Resources\ClinicApiPayloadResource;
use Modules\Clinic\Models\ClinicPolicy;

class ClinicPolicyController extends Controller
{
    use ResolvesActingClinicContext;
    use SerializesModuleApiPayload;

    private const POLICY_META = [
        ClinicPolicy::TYPE_TERMS => [
            'action'          => 'update_terms_and_conditions',
            'get_message'     => 'تم استرجاع الشروط والأحكام بنجاح.',
            'update_message'  => 'تم تحديث وحفظ الشروط والأحكام للعيادة بنجاح.',
            'denied_message'  => 'ليس لديك صلاحية لإدارة وتعديل الشروط والأحكام للعيادة.',
            'log_label'       => 'الشروط والأحكام',
        ],
        ClinicPolicy::TYPE_REFUND => [
            'action'          => 'update_refund_policy',
            'get_message'     => 'تم استرجاع سياسة الاسترداد بنجاح.',
            'update_message'  => 'تم تحديث وحفظ سياسة الاسترداد للعيادة بنجاح.',
            'denied_message'  => 'ليس لديك صلاحية لإدارة وتعديل سياسة الاسترداد للعيادة.',
            'log_label'       => 'سياسة الاسترداد',
        ],
        ClinicPolicy::TYPE_PRIVACY => [
            'action'          => 'update_privacy_policy',
            'get_message'     => 'تم استرجاع سياسة الخصوصية بنجاح.',
            'update_message'  => 'تم تحديث وحفظ سياسة الخصوصية للعيادة بنجاح.',
            'denied_message'  => 'ليس لديك صلاحية لإدارة وتعديل سياسة الخصوصية للعيادة.',
            'log_label'       => 'سياسة الخصوصية',
        ],
        ClinicPolicy::TYPE_CONTACT => [
            'action'          => 'update_contact_us',
            'get_message'     => 'تم استرجاع بيانات تواصل معنا بنجاح.',
            'update_message'  => 'تم تحديث وحفظ بيانات تواصل معنا بنجاح.',
            'denied_message'  => 'ليس لديك صلاحية لإدارة وتعديل بيانات تواصل معنا للعيادة.',
            'log_label'       => 'بيانات تواصل معنا',
        ],
        ClinicPolicy::TYPE_ABOUT => [
            'action'          => 'update_about_us',
            'get_message'     => 'تم استرجاع صفحة من نحن بنجاح.',
            'update_message'  => 'تم تحديث وحفظ صفحة من نحن للعيادة بنجاح.',
            'denied_message'  => 'ليس لديك صلاحية لإدارة وتعديل صفحة من نحن للعيادة.',
            'log_label'       => 'صفحة من نحن',
        ],
    ];

    public function __construct(
        protected ActivityLogService $activityLogService,
        protected TenantManager $tenantManager
    ) {}

    // =========================================================================
    // DOCTOR & STAFF MANAGEMENT APIS (AUTH + PERMISSION REQUIRED)
    // =========================================================================

    public function getTerms(Request $request): JsonResponse
    {
        return $this->showManagementPolicy($request, ClinicPolicy::TYPE_TERMS);
    }

    public function updateTerms(UpdateClinicPolicyRequest $request): JsonResponse
    {
        return $this->updateManagementPolicy($request, ClinicPolicy::TYPE_TERMS);
    }

    public function getRefundPolicy(Request $request): JsonResponse
    {
        return $this->showManagementPolicy($request, ClinicPolicy::TYPE_REFUND);
    }

    public function updateRefundPolicy(UpdateClinicPolicyRequest $request): JsonResponse
    {
        return $this->updateManagementPolicy($request, ClinicPolicy::TYPE_REFUND);
    }

    public function getPrivacyPolicy(Request $request): JsonResponse
    {
        return $this->showManagementPolicy($request, ClinicPolicy::TYPE_PRIVACY);
    }

    public function updatePrivacyPolicy(UpdateClinicPolicyRequest $request): JsonResponse
    {
        return $this->updateManagementPolicy($request, ClinicPolicy::TYPE_PRIVACY);
    }

    public function getContactUs(Request $request): JsonResponse
    {
        return $this->showManagementPolicy($request, ClinicPolicy::TYPE_CONTACT);
    }

    public function updateContactUs(UpdateClinicPolicyRequest $request): JsonResponse
    {
        return $this->updateManagementPolicy($request, ClinicPolicy::TYPE_CONTACT);
    }

    public function getAboutUs(Request $request): JsonResponse
    {
        return $this->showManagementPolicy($request, ClinicPolicy::TYPE_ABOUT);
    }

    public function updateAboutUs(UpdateClinicPolicyRequest $request): JsonResponse
    {
        return $this->updateManagementPolicy($request, ClinicPolicy::TYPE_ABOUT);
    }

    // =========================================================================
    // PUBLIC & PATIENT READ-ONLY APIS
    // =========================================================================

    public function getPublicTerms(Request $request): JsonResponse
    {
        return $this->showPublicPolicy($request, ClinicPolicy::TYPE_TERMS);
    }

    public function getPublicRefundPolicy(Request $request): JsonResponse
    {
        return $this->showPublicPolicy($request, ClinicPolicy::TYPE_REFUND);
    }

    public function getPublicPrivacyPolicy(Request $request): JsonResponse
    {
        return $this->showPublicPolicy($request, ClinicPolicy::TYPE_PRIVACY);
    }

    public function getPublicContactUs(Request $request): JsonResponse
    {
        return $this->showPublicPolicy($request, ClinicPolicy::TYPE_CONTACT);
    }

    public function getPublicAboutUs(Request $request): JsonResponse
    {
        return $this->showPublicPolicy($request, ClinicPolicy::TYPE_ABOUT);
    }

    // =========================================================================
    // SHARED MANAGEMENT & PUBLIC HANDLERS
    // =========================================================================

    protected function showManagementPolicy(Request $request, string $type): JsonResponse
    {
        $clinic = $this->resolveClinicFromContext($request);
        if (! $clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'تعذر العثور على بيانات العيادة.',
            ], 404);
        }

        $this->ensureTenantConnection($clinic);

        $policy = ClinicPolicy::getOrCreatePolicy((int) $clinic->id, $type, $clinic);
        $policy->load('updatedBy:id,name,staff_type');

        $canEdit = $this->userCanEdit($request->user());

        return $this->respond($request, [
            'success' => true,
            'message' => self::POLICY_META[$type]['get_message'],
            'data'    => $this->formatManagementPolicyData($policy, $clinic, $canEdit),
        ]);
    }

    protected function updateManagementPolicy(UpdateClinicPolicyRequest $request, string $type): JsonResponse
    {
        $clinic = $this->resolveClinicFromContext($request);
        if (! $clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'تعذر العثور على بيانات العيادة.',
            ], 404);
        }

        $user = $request->user();
        if (! $this->userCanEdit($user)) {
            return $this->respond($request, [
                'success' => false,
                'message' => self::POLICY_META[$type]['denied_message'],
            ], 403);
        }

        $this->ensureTenantConnection($clinic);

        $validated = $request->validated();
        $metaConfig = self::POLICY_META[$type];

        $policy = DB::transaction(function () use ($clinic, $type, $validated, $user, $metaConfig) {
            $existing = ClinicPolicy::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('type', $type)
                ->first();

            $attributes = [
                'title'               => ! empty($validated['title']) ? $validated['title'] : ($existing?->title ?? ClinicPolicy::getDefaultTitle($type)),
                'updated_by_staff_id' => $user->id,
            ];

            if ($type === ClinicPolicy::TYPE_CONTACT) {
                $existingMeta = is_array($existing?->meta) ? $existing->meta : [];
                $attributes['meta'] = array_merge($existingMeta, [
                    'email'           => trim((string) ($validated['email'] ?? '')),
                    'phone'           => trim((string) ($validated['phone'] ?? '')),
                    'address'         => trim((string) ($validated['address'] ?? '')),
                    'whatsapp'        => isset($validated['whatsapp']) ? trim((string) $validated['whatsapp']) : ($existingMeta['whatsapp'] ?? ''),
                    'working_hours'   => isset($validated['working_hours']) ? trim((string) $validated['working_hours']) : ($existingMeta['working_hours'] ?? ''),
                    'google_maps_url' => isset($validated['google_maps_url']) ? trim((string) $validated['google_maps_url']) : ($existingMeta['google_maps_url'] ?? ''),
                ]);
                $attributes['content'] = isset($validated['content']) && trim((string) $validated['content']) !== ''
                    ? trim((string) $validated['content'])
                    : ($existing?->content ?? ClinicPolicy::getDefaultContent($type, $clinic));
            } else {
                $attributes['content'] = $validated['content'];
            }

            foreach (['title_en', 'content_en'] as $englishField) {
                if (array_key_exists($englishField, $validated)) {
                    $attributes[$englishField] = \App\Support\LocalizationSanitizer::nullableString(
                        is_scalar($validated[$englishField]) ? (string) $validated[$englishField] : null
                    );
                }
            }

            $policy = ClinicPolicy::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'type'      => $type,
                ],
                $attributes
            );

            $userName = $user->name ?? ($user->staff_type === 'doctor' ? 'طبيب العيادة' : 'طاقم العمل');
            $this->activityLogService->log(
                $clinic->id,
                $metaConfig['action'],
                "تم تحديث {$metaConfig['log_label']} للعيادة '{$clinic->name}' بواسطة [{$userName}].",
                $policy,
                get_class($user),
                $user->id
            );

            return $policy;
        });

        $policy->load('updatedBy:id,name,staff_type');

        \Modules\Clinic\Services\ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        return $this->respond($request, [
            'success' => true,
            'message' => $metaConfig['update_message'],
            'data'    => $this->formatManagementPolicyData($policy, $clinic, true),
        ]);
    }

    protected function showPublicPolicy(Request $request, string $type): JsonResponse
    {
        $clinic = $this->resolvePublicClinic($request);
        if (! $clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'العيادة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $this->ensureTenantConnection($clinic);

        $policy = ClinicPolicy::getOrCreatePolicy((int) $clinic->id, $type, $clinic);

        return $this->respond($request, [
            'success' => true,
            'message' => self::POLICY_META[$type]['get_message'],
            'data'    => $this->formatPublicPolicyData($policy, $clinic),
        ]);
    }

    // =========================================================================
    // PROTECTED HELPERS
    // =========================================================================

    protected function resolveClinicFromContext(Request $request): ?Clinic
    {
        $user = $request->user();

        if ($user && ! empty($user->clinic_id)) {
            return Clinic::find($user->clinic_id);
        }

        $tenant = $this->tenantManager->getTenant();
        if ($tenant) {
            return $tenant;
        }

        $clinicId = $request->route('clinic_id') ?? $request->header('X-Clinic-ID') ?? $request->input('clinic_id');
        if ($clinicId) {
            return Clinic::find($clinicId);
        }

        return Clinic::where('status', 'active')->first();
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new ClinicApiPayloadResource($payload))->resolve($request), $status);
    }

    protected function resolvePublicClinic(Request $request): ?Clinic
    {
        if ($request->filled('clinic_id')) {
            return Clinic::where('id', (int) $request->clinic_id)->where('status', 'active')->first();
        }

        if ($request->filled('slug')) {
            return Clinic::where('slug', $request->slug)->where('status', 'active')->first();
        }

        $headerClinicId = $request->header('X-Clinic-ID') ?? $request->header('x-clinic-id');
        if ($headerClinicId && is_numeric($headerClinicId)) {
            return Clinic::where('id', (int) $headerClinicId)->where('status', 'active')->first();
        }

        $user = $request->user('sanctum') ?? $request->user();
        if ($user instanceof \Modules\Patient\Models\Patient || $user instanceof \App\Models\Patient) {
            $actingClinicId = $this->resolveActingClinicId($request, $user);
            if ($actingClinicId > 0) {
                return Clinic::where('id', $actingClinicId)->where('status', 'active')->first();
            }
        }

        if ($this->tenantManager->hasTenant()) {
            $tenant = $this->tenantManager->getTenant();

            // The tenant fallback may come from an unsigned client-controlled
            // cookie; suspended clinics must stay unreachable on public routes.
            if ($tenant instanceof \App\Models\Clinic && $tenant->status === 'active') {
                return $tenant;
            }
        }

        $dedicatedSlug = config('tenancy.dedicated_clinic_slug');
        if ($dedicatedSlug) {
            $dedicatedClinic = Clinic::where('slug', $dedicatedSlug)->where('status', 'active')->first();
            if ($dedicatedClinic) {
                return $dedicatedClinic;
            }
        }

        return Clinic::where('status', 'active')->first();
    }

    protected function ensureTenantConnection(Clinic $clinic): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if ($clinic->getDatabaseName()) {
            $this->tenantManager->setTenant($clinic);
            $this->tenantManager->switchDatabase($clinic->getDatabaseName());
        }
    }

    protected function userCanEdit($user): bool
    {
        if (! $user) {
            return false;
        }

        if (($user->staff_type ?? null) === 'doctor') {
            return true;
        }

        if (method_exists($user, 'hasPermission')) {
            return $user->hasPermission('manage_terms_and_policies') || $user->hasPermission('manage_clinic_settings');
        }

        return false;
    }

    /**
     * Format policy payload for doctor & staff management.
     */
    protected function formatManagementPolicyData(ClinicPolicy $policy, Clinic $clinic, bool $canEdit): array
    {
        $data = [
            'id'          => $policy->id,
            'clinic_id'   => $clinic->id,
            'clinic_name' => $clinic->localized('name'),
            'type'        => $policy->type,
            'title'       => $policy->localized('title'),
            'title_ar'    => $policy->title,
            'title_en'    => $policy->title_en,
            'content'     => $policy->localized('content'),
            'content_ar'  => $policy->content,
            'content_en'  => $policy->content_en,
            'meta'        => $policy->meta ?? [],
            'updated_at'  => $policy->updated_at?->toIso8601String(),
            'updated_by'  => $policy->updatedBy ? [
                'id'         => $policy->updatedBy->id,
                'name'       => $policy->updatedBy->name,
                'staff_type' => $policy->updatedBy->staff_type,
            ] : null,
            'permissions' => [
                'can_edit' => $canEdit,
            ],
        ];

        if ($policy->type === ClinicPolicy::TYPE_CONTACT) {
            $meta = is_array($policy->meta) ? $policy->meta : [];
            $data['contact'] = [
                'email'           => (string) ($meta['email'] ?? ''),
                'phone'           => (string) ($meta['phone'] ?? ''),
                'address'         => (string) ($meta['address'] ?? ''),
                'whatsapp'        => (string) ($meta['whatsapp'] ?? ''),
                'working_hours'   => (string) ($meta['working_hours'] ?? ''),
                'google_maps_url' => (string) ($meta['google_maps_url'] ?? ''),
            ];
        }

        return $data;
    }

    /**
     * Format lightweight read-only policy payload for patient/public view.
     */
    protected function formatPublicPolicyData(ClinicPolicy $policy, Clinic $clinic): array
    {
        $data = [
            'clinic_id'   => $clinic->id,
            'clinic_name' => $clinic->localized('name'),
            'doctor_name' => $clinic->localized('doctor_name'),
            'clinic_logo' => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
            'type'        => $policy->type,
            'title'       => $policy->localized('title'),
            'title_ar'    => $policy->title,
            'title_en'    => $policy->title_en,
            'content'     => $policy->localized('content'),
            'content_ar'  => $policy->content,
            'content_en'  => $policy->content_en,
            'meta'        => $policy->meta ?? [],
            'updated_at'  => $policy->updated_at?->toIso8601String(),
        ];

        if ($policy->type === ClinicPolicy::TYPE_CONTACT) {
            $meta = is_array($policy->meta) ? $policy->meta : [];
            $data['contact'] = [
                'email'           => (string) ($meta['email'] ?? ''),
                'phone'           => (string) ($meta['phone'] ?? ''),
                'address'         => (string) ($meta['address'] ?? ''),
                'whatsapp'        => (string) ($meta['whatsapp'] ?? ''),
                'working_hours'   => (string) ($meta['working_hours'] ?? ''),
                'google_maps_url' => (string) ($meta['google_maps_url'] ?? ''),
            ];
        }

        return $data;
    }
}
