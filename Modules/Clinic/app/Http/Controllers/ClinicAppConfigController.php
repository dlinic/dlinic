<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Services\Admin\ClinicFeatureService;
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
     * Automatically attaches stack trace to build history in web admin.
     *
     * POST /api/v1/clinic-app/crash-report
     */
    public function reportCrash(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'error_message' => ['required', 'string', 'max:2000'],
            'app_version'   => ['nullable', 'string', 'max:50'],
            'build_id'      => ['nullable', 'string', 'max:50'],
            'clinic_id'     => ['nullable', 'integer'],
            'slug'          => ['nullable', 'string', 'max:100'],
            'platform'      => ['nullable', 'string', 'in:android,ios,web'],
            'stack_trace'   => ['nullable', 'string'],
            'device_info'   => ['nullable', 'array'],
        ]);

        $appVersion = $validated['app_version'] ?? '1.0.0';

        $clinic = $this->resolveClinic($request);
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
                'device_info'   => $validated['device_info'] ?? null,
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
