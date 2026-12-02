<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Http\Requests\UpdateClinicPolicyRequest;
use Modules\Clinic\Models\ClinicPolicy;
use Modules\Clinic\Http\Resources\ClinicApiPayloadResource;

class ClinicPolicyController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected ActivityLogService $activityLogService,
        protected TenantManager $tenantManager
    ) {}

    // =========================================================================
    // 🩺 DOCTOR & STAFF MANAGEMENT APIS (AUTH REQUIRED)
    // =========================================================================

    /**
     * Get clinic Terms and Conditions for staff/doctor management.
     *
     * GET /api/v1/clinic/terms
     */
    public function getTerms(Request $request): JsonResponse
    {
        $clinic = $this->resolveClinicFromContext($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'تعذر العثور على بيانات العيادة.',
            ], 404);
        }

        $policy = ClinicPolicy::getOrCreatePolicy($clinic->id, ClinicPolicy::TYPE_TERMS, $clinic);
        $policy->load('updatedBy:id,name,staff_type');

        $user = $request->user();
        $canEdit = $this->userCanEdit($user);

        return $this->respond($request, [
            'success' => true,
            'message' => 'تم استرجاع الشروط والأحكام بنجاح.',
            'data'    => $this->formatManagementPolicyData($policy, $clinic, $canEdit),
        ]);
    }

    /**
     * Update clinic Terms and Conditions.
     *
     * PUT|POST /api/v1/clinic/terms
     */
    public function updateTerms(UpdateClinicPolicyRequest $request): JsonResponse
    {
        $clinic = $this->resolveClinicFromContext($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'تعذر العثور على بيانات العيادة.',
            ], 404);
        }

        $user = $request->user();
        if (!$this->userCanEdit($user)) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'ليس لديك صلاحية لإدارة وتعديل الشروط والأحكام للعيادة.',
            ], 403);
        }

        $validated = $request->validated();

        $policy = DB::transaction(function () use ($clinic, $validated, $user) {
            $policyData = [
                'title'                => $validated['title'] ?? ClinicPolicy::getDefaultTitle(ClinicPolicy::TYPE_TERMS),
                'content'              => $validated['content'],
                'updated_by_staff_id'  => $user->id,
            ];

            foreach (['title_en', 'content_en'] as $englishField) {
                if (array_key_exists($englishField, $validated)) {
                    $policyData[$englishField] = \App\Support\LocalizationSanitizer::nullableString(
                        is_scalar($validated[$englishField]) ? (string) $validated[$englishField] : null
                    );
                }
            }

            $policy = ClinicPolicy::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'type'      => ClinicPolicy::TYPE_TERMS,
                ],
                $policyData
            );

            $userName = $user->name ?? ($user->staff_type === 'doctor' ? 'طبيب العيادة' : 'طاقم العمل');
            $this->activityLogService->log(
                $clinic->id,
                'update_terms_and_conditions',
                "تم تحديث الشروط والأحكام للعيادة '{$clinic->name}' بواسطة [{$userName}].",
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
            'message' => 'تم تحديث وحفظ الشروط والأحكام للعيادة بنجاح.',
            'data'    => $this->formatManagementPolicyData($policy, $clinic, true),
        ]);
    }

    /**
     * Get clinic Privacy Policy for staff/doctor management.
     *
     * GET /api/v1/clinic/privacy-policy
     */
    public function getPrivacyPolicy(Request $request): JsonResponse
    {
        $clinic = $this->resolveClinicFromContext($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'تعذر العثور على بيانات العيادة.',
            ], 404);
        }

        $policy = ClinicPolicy::getOrCreatePolicy($clinic->id, ClinicPolicy::TYPE_PRIVACY, $clinic);
        $policy->load('updatedBy:id,name,staff_type');

        $user = $request->user();
        $canEdit = $this->userCanEdit($user);

        return $this->respond($request, [
            'success' => true,
            'message' => 'تم استرجاع سياسة الخصوصية بنجاح.',
            'data'    => $this->formatManagementPolicyData($policy, $clinic, $canEdit),
        ]);
    }

    /**
     * Update clinic Privacy Policy.
     *
     * PUT|POST /api/v1/clinic/privacy-policy
     */
    public function updatePrivacyPolicy(UpdateClinicPolicyRequest $request): JsonResponse
    {
        $clinic = $this->resolveClinicFromContext($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'تعذر العثور على بيانات العيادة.',
            ], 404);
        }

        $user = $request->user();
        if (!$this->userCanEdit($user)) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'ليس لديك صلاحية لإدارة وتعديل سياسة الخصوصية للعيادة.',
            ], 403);
        }

        $validated = $request->validated();

        $policy = DB::transaction(function () use ($clinic, $validated, $user) {
            $policyData = [
                'title'                => $validated['title'] ?? ClinicPolicy::getDefaultTitle(ClinicPolicy::TYPE_PRIVACY),
                'content'              => $validated['content'],
                'updated_by_staff_id'  => $user->id,
            ];

            foreach (['title_en', 'content_en'] as $englishField) {
                if (array_key_exists($englishField, $validated)) {
                    $policyData[$englishField] = \App\Support\LocalizationSanitizer::nullableString(
                        is_scalar($validated[$englishField]) ? (string) $validated[$englishField] : null
                    );
                }
            }

            $policy = ClinicPolicy::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'type'      => ClinicPolicy::TYPE_PRIVACY,
                ],
                $policyData
            );

            $userName = $user->name ?? ($user->staff_type === 'doctor' ? 'طبيب العيادة' : 'طاقم العمل');
            $this->activityLogService->log(
                $clinic->id,
                'update_privacy_policy',
                "تم تحديث سياسة الخصوصية للعيادة '{$clinic->name}' بواسطة [{$userName}].",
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
            'message' => 'تم تحديث وحفظ سياسة الخصوصية للعيادة بنجاح.',
            'data'    => $this->formatManagementPolicyData($policy, $clinic, true),
        ]);
    }

    // =========================================================================
    // 🌍 PUBLIC APIS FOR PATIENT (NO AUTH REQUIRED)
    // =========================================================================

    /**
     * Public view-only endpoint for clinic Terms & Conditions.
     * Accessible outside the mobile app without any authentication.
     *
     * GET /api/v1/public/terms OR /api/v1/terms
     */
    public function getPublicTerms(Request $request): JsonResponse
    {
        $clinic = $this->resolvePublicClinic($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => 'العيادة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $this->ensureTenantConnection($clinic);

        $policy = ClinicPolicy::getOrCreatePolicy($clinic->id, ClinicPolicy::TYPE_TERMS, $clinic);

        return $this->respond($request, [
            'success' => true,
            'message' => 'تم استرجاع الشروط والأحكام بنجاح.',
            'data'    => $this->formatPublicPolicyData($policy, $clinic),
        ]);
    }

    /**
     * Public view-only endpoint for clinic Privacy Policy.
     * Accessible outside the mobile app without any authentication.
     *
     * GET /api/v1/public/privacy-policy OR /api/v1/privacy-policy
     */
    public function getPublicPrivacyPolicy(Request $request): JsonResponse
    {
        $clinic = $this->resolvePublicClinic($request);

        if (!$clinic) {
            return $this->moduleApiResponse([
                'success' => false,
                'message' => 'العيادة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $this->ensureTenantConnection($clinic);

        $policy = ClinicPolicy::getOrCreatePolicy($clinic->id, ClinicPolicy::TYPE_PRIVACY, $clinic);

        return $this->moduleApiResponse([
            'success' => true,
            'message' => 'تم استرجاع سياسة الخصوصية بنجاح.',
            'data'    => $this->formatPublicPolicyData($policy, $clinic),
        ]);
    }

    // =========================================================================
    // 🛠️ PROTECTED HELPERS
    // =========================================================================

    /**
     * Resolve clinic from authenticated user / request context.
     */
    protected function resolveClinicFromContext(Request $request): ?Clinic
    {
        $user = $request->user();

        if ($user && !empty($user->clinic_id)) {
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

    /**
     * Resolve clinic from public parameters (ID, Slug, or Header).
     */
    protected function resolvePublicClinic(Request $request): ?Clinic
    {
        if ($request->filled('clinic_id')) {
            return Clinic::where('id', $request->clinic_id)->where('status', 'active')->first();
        }

        if ($request->filled('slug')) {
            return Clinic::where('slug', $request->slug)->where('status', 'active')->first();
        }

        $headerClinicId = $request->header('X-Clinic-ID');
        if ($headerClinicId) {
            return Clinic::where('id', $headerClinicId)->where('status', 'active')->first();
        }

        if ($this->tenantManager->hasTenant()) {
            return $this->tenantManager->getTenant();
        }

        // Dedicated mode fallback
        $dedicatedSlug = config('tenancy.dedicated_clinic_slug');
        if ($dedicatedSlug) {
            $dedicatedClinic = Clinic::where('slug', $dedicatedSlug)->where('status', 'active')->first();
            if ($dedicatedClinic) {
                return $dedicatedClinic;
            }
        }

        // Default active clinic
        return Clinic::where('status', 'active')->first();
    }

    /**
     * Switch tenant database connection if multi-database is used.
     */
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

    /**
     * Check if user has permission to edit clinic policies.
     */
    protected function userCanEdit($user): bool
    {
        if (!$user) {
            return false;
        }

        // Doctors have all permissions
        if ($user->staff_type === 'doctor') {
            return true;
        }

        // Check if role has manage_terms_and_policies or manage_clinic_settings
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
        return [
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
    }

    /**
     * Format lightweight policy payload for public patient view.
     */
    protected function formatPublicPolicyData(ClinicPolicy $policy, Clinic $clinic): array
    {
        return [
            'clinic_id'    => $clinic->id,
            'clinic_name'  => $clinic->localized('name'),
            'doctor_name'  => $clinic->localized('doctor_name'),
            'clinic_logo'  => $clinic->logo ? asset('storage/' . $clinic->logo) : null,
            'type'         => $policy->type,
            'title'        => $policy->localized('title'),
            'title_ar'     => $policy->title,
            'title_en'     => $policy->title_en,
            'content'      => $policy->localized('content'),
            'content_ar'   => $policy->content,
            'content_en'   => $policy->content_en,
            'updated_at'   => $policy->updated_at?->toIso8601String(),
        ];
    }
}
