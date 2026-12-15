<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Models\ClinicStaff;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Chat\Models\ChatMessage;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Patient;
use Modules\Patient\Models\Prescription;

/**
 * Writes one row to medical_access_logs each time someone opens or downloads
 * a patient's medical data. A failure to log never blocks the request.
 */
class MedicalAccessLogger
{
    public const SUBJECTS = ['emr', 'prescription', 'lab_report', 'chat_attachment', 'family_file', 'medical_history'];

    public function record(Request $request, string $action, string $subject, ?int $subjectId = null): void
    {
        try {
            [$actorType, $actor] = $this->actor($request);
            [$clinicId, $patientId] = $this->owner($subject, $subjectId, $actor, $request);

            // Same clinic database as the prescriptions; a missing table only lands in the catch below.
            (new Prescription)->getConnection()->table('medical_access_logs')->insert([
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'action' => $action,
                'subject_type' => $subject,
                'subject_id' => $subjectId,
                'actor_type' => $actorType,
                'actor_id' => $actor?->getAuthIdentifier(),
                'route' => Str::limit((string) $request->route()?->getName(), 120, ''),
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                'request_id' => Str::limit((string) ($request->headers->get('X-Request-Id') ?: $request->attributes->get('request_id', '')), 64, '') ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('medical_access_log_failed', ['subject' => $subject, 'error' => $e->getMessage()]);
        }
    }

    /** @return array{0: ?string, 1: ?Authenticatable} */
    private function actor(Request $request): array
    {
        $user = $request->user();
        if (! $user) {
            foreach (['staff', 'patient', 'web'] as $guard) {
                if ($found = Auth::guard($guard)->user()) {
                    $user = $found;
                    break;
                }
            }
        }

        return match (true) {
            $user instanceof ClinicStaff => ['staff', $user],
            $user instanceof Patient => ['patient', $user],
            $user !== null => ['admin', $user],
            default => [null, null],
        };
    }

    /** @return array{0: ?int, 1: ?int} clinic id and patient id */
    private function owner(string $subject, ?int $subjectId, ?Authenticatable $actor, Request $request): array
    {
        $actorClinic = $actor?->clinic_id ?? $request->session()?->get('active_clinic_id');
        $actorClinic = $actorClinic ? (int) $actorClinic : null;

        $row = match ($subject) {
            'prescription' => $subjectId ? Prescription::query()->select(['clinic_id', 'patient_id'])->find($subjectId) : null,
            'lab_report' => $subjectId ? LabReport::query()->select(['clinic_id', 'patient_id'])->find($subjectId) : null,
            'chat_attachment' => $subjectId ? ChatMessage::query()->with('conversation:id,clinic_id,patient_id')->find($subjectId)?->conversation : null,
            default => null,
        };
        if ($row) {
            return [(int) $row->clinic_id ?: $actorClinic, $row->patient_id ? (int) $row->patient_id : null];
        }

        if ($subject === 'emr') {
            return [$actorClinic, $subjectId];
        }

        // The patient's own screens: the patient is the actor.
        if ($actor instanceof Patient && $subject === 'medical_history') {
            return [$actorClinic ?? (int) $actor->clinic_id, (int) $actor->getKey()];
        }

        // A guardian opening a family member's file: the subject is the family link, and the
        // record names the member's file in this clinic (whose data was read), not the guardian's.
        if ($subject === 'family_file' && $subjectId) {
            $clinicId = $actorClinic ?? ($actor instanceof Patient ? (int) $actor->clinic_id : null);
            $memberProfileId = \App\Models\Family\PatientFamilyLink::query()->whereKey($subjectId)->value('member_profile_id');
            $memberFileId = ($memberProfileId && $clinicId)
                ? Patient::withoutGlobalScopes()->where('clinic_id', $clinicId)->where('global_profile_id', $memberProfileId)->value('id')
                : null;

            return [$clinicId, $memberFileId ? (int) $memberFileId : null];
        }

        return [$actorClinic, null];
    }
}
