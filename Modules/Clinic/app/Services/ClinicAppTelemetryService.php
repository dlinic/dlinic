<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Clinic\Models\ClinicApp;
use Modules\Clinic\Models\ClinicAppCrashLog;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class ClinicAppTelemetryService
{
    public function reportTelemetry(array $data): array
    {
        $clinic = $this->resolveClinic($data);
        $app = $clinic && Schema::hasTable('clinic_apps')
            ? ClinicApp::where('clinic_id', $clinic->id)->first()
            : null;

        if (! $app && Schema::hasTable('clinic_apps')) {
            $app = ClinicApp::first();
        }

        if ($app) {
            $platform = $data['platform'] ?? 'android';
            $logEntry = sprintf(
                "[%s] Telemetry Ping: App v%s (Build #%s) active on platform %s.\n",
                now()->format('Y-m-d H:i:s'),
                $data['app_version'],
                $data['build_id'],
                $platform
            );

            $updates = [
                'last_reported_version' => $data['app_version'],
                'last_reported_build_id' => (string) $data['build_id'],
                'last_telemetry_ping_at' => now(),
            ];

            if (Schema::hasColumn('clinic_apps', 'build_logs')) {
                $updates['build_logs'] = trim(($app->build_logs ?? '')."\n".$logEntry);
            }

            $app->update($updates);
        }

        return [
            'app_version' => $data['app_version'],
            'build_id' => $data['build_id'],
            'recorded' => (bool) $app,
        ];
    }

    public function reportCrash(array $data, mixed $authUser): array
    {
        $appVersion = $data['app_version'] ?? '1.0.0';
        $deviceInfo = $this->normalizeDeviceInfo($data['device_info'] ?? null);
        $userType = $data['user_type'] ?? null;
        $userId = $data['user_id'] ?? null;
        $userName = null;
        $userPhone = null;

        if ($authUser) {
            $userId = $userId ?? $authUser->id;
            $userName = $authUser->name ?? null;
            $userPhone = $authUser->phone ?? null;
            if (! $userType) {
                if ($authUser instanceof ClinicStaff) {
                    $userType = 'doctor';
                } elseif ($authUser instanceof Patient) {
                    $userType = 'patient';
                } else {
                    $userType = 'staff';
                }
            }
        }

        if ($userType || $userId || $userPhone || $userName) {
            $deviceInfo['reporter'] = array_filter([
                'type' => $userType ?? 'guest',
                'id' => $userId,
                'name' => $userName,
                'phone' => $userPhone,
            ]);
        }

        $clinic = $this->resolveClinic($data);
        if (! $clinic && $authUser && ! empty($authUser->clinic_id)) {
            $clinic = Clinic::find($authUser->clinic_id);
        }

        $app = $clinic && Schema::hasTable('clinic_apps')
            ? ClinicApp::where('clinic_id', $clinic->id)->first()
            : null;
        if (! $app && Schema::hasTable('clinic_apps')) {
            $app = ClinicApp::first();
        }

        $crashId = null;
        if (Schema::hasTable('clinic_app_crash_logs')) {
            $crash = ClinicAppCrashLog::create([
                'clinic_app_id' => $app?->id,
                'clinic_id' => $clinic?->id,
                'app_version' => $appVersion,
                'build_id' => $data['build_id'] ?? null,
                'platform' => $data['platform'] ?? 'android',
                'error_message' => $data['error_message'],
                'stack_trace' => $data['stack_trace'] ?? null,
                'device_info' => $deviceInfo,
                'status' => 'open',
            ]);
            $crashId = $crash->id;
        }

        if ($app) {
            $snippet = sprintf(
                "[%s] ⚠️ CRASH REPORT: App v%s (Build #%s) - %s\n",
                now()->format('Y-m-d H:i:s'),
                $appVersion,
                $data['build_id'] ?? '-',
                Str::limit($data['error_message'], 150)
            );

            $updates = [];
            if (Schema::hasColumn('clinic_apps', 'build_logs')) {
                $updates['build_logs'] = trim(($app->build_logs ?? '')."\n".$snippet);
            }
            if (Schema::hasColumn('clinic_apps', 'crash_reports_count')) {
                $updates['crash_reports_count'] = ($app->crash_reports_count ?? 0) + 1;
            }
            if ($updates !== []) {
                $app->update($updates);
            }
        }

        return ['crash_id' => $crashId];
    }

    private function resolveClinic(array $data): ?Clinic
    {
        $clinicId = $data['clinic_id'] ?? $data['header_clinic_id'] ?? $data['session_clinic_id'] ?? $data['cookie_clinic_id'] ?? null;
        if ($clinicId && is_numeric($clinicId)) {
            return Clinic::find((int) $clinicId);
        }

        $slug = $data['slug'] ?? null;
        return $slug && is_string($slug) ? Clinic::where('slug', $slug)->first() : null;
    }

    private function normalizeDeviceInfo(mixed $deviceInfo): array
    {
        if (is_string($deviceInfo)) {
            $decoded = json_decode($deviceInfo, true);
            return is_array($decoded) ? $decoded : ['raw' => $deviceInfo];
        }

        return is_array($deviceInfo) ? $deviceInfo : [];
    }
}
