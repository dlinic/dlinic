<?php

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\UpdateClinicProfileRequest;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use Modules\Clinic\Http\Resources\ClinicApiPayloadResource;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClinicProfileController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected FileUploadService $fileUploadService,
        protected ActivityLogService $activityLogService
    ) {}

    /**
     * Get Clinic Profile data including basic info, subscription status, and enabled features.
     *
     * GET /api/v1/clinic/profile
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $clinic = $this->resolveClinic($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => __('تعذر العثور على العيادة.'),
            ], 404);
        }

        $clinic->load(['activeSubscription.package', 'clinicFeatures.feature']);

        $canEdit = $this->userCanEdit($user);

        return $this->respond($request, [
            'success' => true,
            'message' => __('تم استرجاع بيانات الملف الشخصي للعيادة بنجاح.'),
            'data'    => [
                'clinic'       => $this->formatClinicData($clinic),
                'subscription' => $this->formatSubscriptionData($clinic),
                'features'     => $this->formatFeaturesData($clinic),
                'permissions'  => [
                    'can_edit' => $canEdit,
                ],
            ],
        ]);
    }

    /**
     * Update Clinic Profile basic data and branding.
     * Any major change in identity synchronizes with Master Dashboard and ClinicApp.
     *
     * POST /api/v1/clinic/profile
     */
    public function update(UpdateClinicProfileRequest $request): JsonResponse
    {
        $clinic = $this->resolveClinic($request);

        if (!$clinic) {
            return $this->respond($request, [
                'success' => false,
                'message' => __('تعذر العثور على العيادة.'),
            ], 404);
        }

        $newLogoPath = null;

        try {
            return DB::transaction(function () use ($request, $clinic, &$newLogoPath) {
                $user = $request->user();
                $validated = $request->validated();

                $changes = [];
                $identityChanged = false;
                $oldLogoPath = null;

                if ($request->has('name') && $validated['name'] !== $clinic->name) {
                    $changes[] = "تغيير الاسم من '{$clinic->name}' إلى '{$validated['name']}'";
                    $clinic->name = $validated['name'];
                    $identityChanged = true;
                }

                if ($request->has('description') && $validated['description'] !== $clinic->description) {
                    $changes[] = "تحديث الوصف التعريفي";
                    $clinic->description = $validated['description'];
                }

                foreach (['name_en', 'doctor_name_en', 'description_en'] as $englishField) {
                    if (array_key_exists($englishField, $validated)) {
                        $clinic->{$englishField} = \App\Support\LocalizationSanitizer::nullableString(
                            is_scalar($validated[$englishField]) ? (string) $validated[$englishField] : null
                        );
                    }
                }

                if ($request->has('primary_color') && $validated['primary_color'] !== $clinic->primary_color) {
                    $changes[] = "تغيير اللون الأساسي من '{$clinic->primary_color}' إلى '{$validated['primary_color']}'";
                    $clinic->primary_color = $validated['primary_color'];
                    $identityChanged = true;
                }

                if ($request->has('secondary_color') && $validated['secondary_color'] !== $clinic->secondary_color) {
                    $changes[] = "تغيير اللون الثانوي";
                    $clinic->secondary_color = $validated['secondary_color'];
                    $identityChanged = true;
                }

                // Upload replacement logo before deleting the previous one; delete old logo only after commit.
                if ($request->hasFile('logo')) {
                    $oldLogoPath = $clinic->logo;
                    $newLogoPath = $this->fileUploadService->upload($request->file('logo'), 'clinics/logos', 'public', 'avatar', 'clinic_photo', (int) $clinic->id, 96);
                    $clinic->logo = $newLogoPath;
                    $changes[] = "تحديث شعار العيادة";
                    $identityChanged = true;
                }

                // If identity changed, synchronize with ClinicApp and store publishing status
                if ($identityChanged) {
                    // Update ClinicApp build config if exists
                    $clinicApp = ClinicApp::where('clinic_id', $clinic->id)->first();
                    if ($clinicApp) {
                        $clinicApp->update([
                            'app_name'        => $clinic->name,
                            'primary_color'   => $clinic->primary_color,
                            'secondary_color' => $clinic->secondary_color,
                        ]);
                    }

                    // If app is already published on stores, mark as needs_update for Master Dashboard
                    if ($clinic->app_store_status === 'published') {
                        $clinic->app_store_status = 'needs_update';
                    }
                    if ($clinic->google_play_status === 'published') {
                        $clinic->google_play_status = 'needs_update';
                    }

                    // Invalidate cached config
                    \Modules\Clinic\Services\ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                }

                $clinic->save();

                \Modules\Clinic\Services\ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

                if ($oldLogoPath && $oldLogoPath !== $newLogoPath) {
                    DB::afterCommit(function () use ($oldLogoPath): void {
                        try {
                            $this->fileUploadService->delete($oldLogoPath);
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning('[ClinicProfileController] Failed to delete old clinic logo after commit: ' . $e->getMessage());
                        }
                    });
                }

            // Log activity for Master Dashboard
            $userName = $user->name ?? ($user->staff_type === 'doctor' ? 'طبيب العيادة' : 'طاقم العمل');
            $logDetails = !empty($changes) ? implode('، ', $changes) : 'تحديث عام لبيانات العيادة';

            $this->activityLogService->log(
                $clinic->id,
                'update_clinic_profile',
                "تم تحديث الملف الشخصي للعيادة '{$clinic->name}' بواسطة [{$userName}]. ({$logDetails}) " . ($identityChanged ? "— تمت مزامنة الهوية مع Master Dashboard." : ""),
                $clinic,
                get_class($user),
                $user->id
            );

            $clinic->load(['activeSubscription.package', 'clinicFeatures.feature']);

            return $this->respond($request, [
                'success' => true,
                'message' => __('تم تحديث بيانات الملف الشخصي للعيادة ومزامنتها بنجاح.'),
                'data'    => [
                    'clinic'       => $this->formatClinicData($clinic),
                    'subscription' => $this->formatSubscriptionData($clinic),
                    'features'     => $this->formatFeaturesData($clinic),
                    'permissions'  => [
                        'can_edit' => true,
                    ],
                    'synchronized_with_master' => $identityChanged,
                ],
            ]);
            });
        } catch (\Throwable $e) {
            if ($newLogoPath) {
                $this->fileUploadService->delete($newLogoPath);
            }

            throw $e;
        }
    }

    /**
     * Resolve current clinic from request/user context.
     */
    protected function resolveClinic(Request $request): ?Clinic
    {
        $user = $request->user();

        if ($user && $user->clinic_id) {
            return Clinic::find($user->clinic_id);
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
     * Check if user has permission to edit clinic profile.
     */
    protected function userCanEdit($user): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->staff_type === 'doctor') {
            return true;
        }

        if ($user->role && $user->role->permissions()->where('key', 'manage_clinic_settings')->where('is_active', true)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Format clinic basic data.
     */
    protected function formatClinicData(Clinic $clinic): array
    {
        return [
            'id'                 => $clinic->id,
            'name'               => $clinic->name,
            'name_en'            => $clinic->name_en,
            'slug'               => $clinic->slug,
            'doctor_name'        => $clinic->doctor_name,
            'doctor_name_en'     => $clinic->doctor_name_en,
            'doctor_phone'       => $clinic->doctor_phone,
            'doctor_email'       => $clinic->doctor_email,
            'description'        => $clinic->description,
            'description_en'     => $clinic->description_en,
            'logo'               => $clinic->logo,
            'logo_url'           => $clinic->logo_url ? (str_starts_with($clinic->logo_url, 'http') ? $clinic->logo_url : url($clinic->logo_url)) : null,
            'primary_color'      => $clinic->primary_color,
            'secondary_color'    => $clinic->secondary_color,
            'status'             => $clinic->status,
            'app_type'           => $clinic->app_type,
            'app_store_status'   => $clinic->app_store_status,
            'google_play_status' => $clinic->google_play_status,
        ];
    }

    /**
     * Format subscription data (Read-only).
     */
    protected function formatSubscriptionData(Clinic $clinic): array
    {
        $activeSub = $clinic->activeSubscription;
        $package = $activeSub?->package;

        $startsAt = $clinic->starts_at ?? $activeSub?->starts_at;
        $endsAt = $clinic->ends_at ?? $activeSub?->ends_at;

        $daysRemaining = null;
        $statusKey = 'active';
        $statusLabel = __('نشط');

        if ($endsAt) {
            $endDate = Carbon::parse($endsAt)->endOfDay();
            $now = Carbon::now();
            $daysRemaining = (int) $now->diffInDays($endDate, false);

            if ($daysRemaining < 0) {
                $statusKey = 'expired';
                $statusLabel = __('منتهي');
                $daysRemaining = 0;
            } elseif ($daysRemaining <= 7) {
                $statusKey = 'expiring_soon';
                $statusLabel = __('ينتهي قريباً');
            } else {
                $statusKey = 'active';
                $statusLabel = __('نشط');
            }
        }

        return [
            'package_name'   => $package ? $package->name : __('الباقة الأساسية'),
            'package_id'     => $package?->id,
            'billing_cycle'  => $activeSub?->billing_cycle ?? 'monthly',
            'billing_cycle_label' => ($activeSub?->billing_cycle === 'yearly') ? __('سنوي') : __('شهري'),
            'amount'         => (float) ($activeSub?->net_amount ?: ($activeSub?->amount ?: ($package?->price ?? 0))),
            'starts_at'      => $startsAt ? Carbon::parse($startsAt)->format('Y-m-d') : null,
            'ends_at'        => $endsAt ? Carbon::parse($endsAt)->format('Y-m-d') : null,
            'days_remaining' => $daysRemaining,
            'status'         => $statusKey,
            'status_label'   => $statusLabel,
            'auto_renew'     => (bool) ($activeSub?->auto_renew ?? false),
            'is_read_only'   => true,
            'notice'         => __('حالة الاشتراك مُدارة بالكامل من خلال إدارة المنصة (Master Dashboard) وقابلة للقراءة فقط داخل التطبيق.'),
        ];
    }

    /**
     * Format enabled features data (Read-only).
     */
    protected function formatFeaturesData(Clinic $clinic): array
    {
        // features (central DB) and clinic_features (tenant DB) can't be joined in one query.
        $activeFeatureIds = \Modules\Clinic\Models\Feature::query()->where('is_active', true)->pluck('id');
        $enabledClinicFeatures = $clinic->clinicFeatures()
            ->where('is_enabled', true)
            ->whereIn('feature_id', $activeFeatureIds)
            ->with('feature')
            ->get();

        return $enabledClinicFeatures->map(function ($cf) {
            $feature = $cf->feature;
            return [
                'id'          => $feature->id,
                'key'         => $feature->key,
                'name'        => $feature->name,
                'description' => $feature->description,
                'price_type'  => $feature->price_type,
                'enabled_at'  => $cf->enabled_at ? $cf->enabled_at->format('Y-m-d H:i') : null,
                'is_read_only'=> true,
            ];
        })->values()->all();
    }
}
