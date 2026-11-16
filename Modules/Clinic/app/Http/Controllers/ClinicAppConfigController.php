<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use Modules\Clinic\Models\ClinicAppCrashLog;
use Modules\Clinic\Services\ClinicFeatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Clinic\Http\Requests\GetClinicAppConfigRequest;

class ClinicAppConfigController extends Controller
{
    public function __construct(
        protected ClinicFeatureService $clinicFeatureService
    ) {}

    /**
     * Get Clinic App Config & Active Features Flags for Client Mobile App / Web App.
     * Cached for high-speed response with automatic invalidation upon updates.
     *
     * GET /api/v1/clinic-app/config?clinic_id={id} OR ?slug={slug}
     */
    public function getConfig(GetClinicAppConfigRequest $request): JsonResponse
    {
        $payload = $this->clinicFeatureService->getClinicAppConfigPayload(
            $request->getClinicId(),
            $request->getSlug()
        );

        if (! $payload) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة غير موجودة أو غير نشطة.',
            ], 404);
        }

        return response()->json($payload);
    }

    /**
     * Report mobile app identity (app_version and build_id) and heartbeat telemetry.
     * Links running client installations with the clinic app build records.
     *
     * POST /api/v1/clinic-app/telemetry
     */
    public function reportTelemetry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'app_version' => ['required', 'string', 'max:50'],
            'build_id'    => ['required', 'string', 'max:50'],
            'clinic_id'   => ['nullable', 'integer'],
            'slug'        => ['nullable', 'string', 'max:100'],
            'platform'    => ['nullable', 'string', 'in:android,ios,web'],
            'device_info' => ['nullable', 'array'],
        ]);

        $clinic = $this->resolveClinic($request);
        $app = null;

        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
            $app = ClinicApp::where('clinic_id', $clinic->id)->first();
        }

        if (! $app && \Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
            $app = ClinicApp::first();
        }

        if ($app) {
            $platform = $validated['platform'] ?? 'android';
            $logEntry = sprintf(
                "[%s] Telemetry Ping: App v%s (Build #%s) active on platform %s.\n",
                now()->format('Y-m-d H:i:s'),
                $validated['app_version'],
                $validated['build_id'],
                $platform
            );

            $updates = [
                'last_reported_version'  => $validated['app_version'],
                'last_reported_build_id' => (string) $validated['build_id'],
                'last_telemetry_ping_at' => now(),
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('clinic_apps', 'build_logs')) {
                $updates['build_logs'] = trim(($app->build_logs ?? '')."\n".$logEntry);
            }

            $app->update($updates);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم استلام تقرير الإصدار بنجاح.',
            'data'    => [
                'app_version' => $validated['app_version'],
                'build_id'    => $validated['build_id'],
                'recorded'    => (bool) $app,
            ],
        ]);
    }

    /**
     * Report mobile app crash logs and exceptions (Crash Telemetry).
     * Accepts real-time crash reports from patient and doctor mobile apps,
     * logs stack traces, captures device and reporter identity, and updates telemetry.
     *
     * POST /api/v1/telemetry/crash OR POST /api/v1/clinic-app/crash-report
     */
    public function reportCrash(Request $request): JsonResponse
    {
        // Normalize error message if passed under different payload keys
        if (! $request->filled('error_message')) {
            $fallbackMessage = $request->input('message')
                ?? $request->input('exception')
                ?? $request->input('error')
                ?? 'Unhandled Mobile Exception';
            $request->merge(['error_message' => (string) $fallbackMessage]);
        }

        $validated = $request->validate([
            'error_message' => ['required', 'string', 'max:5000'],
            'app_version'   => ['nullable', 'string', 'max:50'],
            'build_id'      => ['nullable', 'string', 'max:50'],
            'clinic_id'     => ['nullable', 'integer'],
            'slug'          => ['nullable', 'string', 'max:100'],
            'platform'      => ['nullable', 'string', 'in:android,ios,web'],
            'stack_trace'   => ['nullable', 'string'],
            'device_info'   => ['nullable'],
            'user_type'     => ['nullable', 'string', 'in:patient,doctor,guest,staff'],
            'user_id'       => ['nullable', 'integer'],
        ]);

        $appVersion = $validated['app_version'] ?? '1.0.0';

        // Parse device_info whether provided as array or JSON string
        $rawDeviceInfo = $request->input('device_info');
        if (is_string($rawDeviceInfo)) {
            $decoded = json_decode($rawDeviceInfo, true);
            $deviceInfo = is_array($decoded) ? $decoded : ['raw' => $rawDeviceInfo];
        } elseif (is_array($rawDeviceInfo)) {
            $deviceInfo = $rawDeviceInfo;
        } else {
            $deviceInfo = [];
        }

        // Detect authenticated user (Doctor or Patient) if available
        $authUser = auth('sanctum')->user()
            ?? auth('patient')->user()
            ?? auth('web')->user()
            ?? $request->user();

        $userType = $request->input('user_type');
        $userId = $request->input('user_id');
        $userName = null;
        $userPhone = null;

        if ($authUser) {
            $userId = $userId ?? $authUser->id;
            $userName = $authUser->name ?? null;
            $userPhone = $authUser->phone ?? null;
            if (! $userType) {
                if ($authUser instanceof \Modules\Clinic\Models\ClinicStaff || $authUser instanceof \Modules\Clinic\Models\ClinicStaff) {
                    $userType = 'doctor';
                } elseif ($authUser instanceof \Modules\Patient\Models\Patient) {
                    $userType = 'patient';
                } else {
                    $userType = 'staff';
                }
            }
        }

        if ($userType || $userId || $userPhone || $userName) {
            $deviceInfo['reporter'] = array_filter([
                'type'  => $userType ?? 'guest',
                'id'    => $userId,
                'name'  => $userName,
                'phone' => $userPhone,
            ]);
        }

        $clinic = $this->resolveClinic($request);

        // Fallback to doctor's clinic if authenticated as ClinicStaff
        if (! $clinic && $authUser && isset($authUser->clinic_id) && $authUser->clinic_id) {
            $clinic = Clinic::find($authUser->clinic_id);
        }

        $app = null;

        if ($clinic && \Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
            $app = ClinicApp::where('clinic_id', $clinic->id)->first();
        }

        if (! $app && \Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
            $app = ClinicApp::first();
        }

        $crashId = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_app_crash_logs')) {
            $crash = ClinicAppCrashLog::create([
                'clinic_app_id' => $app?->id,
                'clinic_id'     => $clinic?->id,
                'app_version'   => $appVersion,
                'build_id'      => $validated['build_id'] ?? null,
                'platform'      => $validated['platform'] ?? 'android',
                'error_message' => $validated['error_message'],
                'stack_trace'   => $validated['stack_trace'] ?? null,
                'device_info'   => $deviceInfo,
                'status'        => 'open',
            ]);
            $crashId = $crash->id;
        }

        if ($app) {
            $crashSnippet = sprintf(
                "[%s] ⚠️ CRASH REPORT: App v%s (Build #%s) - %s\n",
                now()->format('Y-m-d H:i:s'),
                $appVersion,
                $validated['build_id'] ?? '-',
                Str::limit($validated['error_message'], 150)
            );

            $updates = [];
            if (\Illuminate\Support\Facades\Schema::hasColumn('clinic_apps', 'build_logs')) {
                $updates['build_logs'] = trim(($app->build_logs ?? '')."\n".$crashSnippet);
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('clinic_apps', 'crash_reports_count')) {
                $updates['crash_reports_count'] = ($app->crash_reports_count ?? 0) + 1;
            }

            if (! empty($updates)) {
                $app->update($updates);
            }
        }

        return response()->json([
            'success'  => true,
            'message'  => 'تم تسجيل تقرير الخطأ بنجاح وربطه بسجل البناء.',
            'crash_id' => $crashId,
        ]);
    }

    /**
     * Helper to resolve target clinic from request inputs or headers.
     */
    protected function resolveClinic(Request $request): ?Clinic
    {
        $clinicId = $request->input('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id');

        if ($clinicId && is_numeric($clinicId)) {
            return Clinic::find((int) $clinicId);
        }

        $slug = $request->input('slug');
        if ($slug && is_string($slug)) {
            return Clinic::where('slug', $slug)->first();
        }

        return null;
    }
}
