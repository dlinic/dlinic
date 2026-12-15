<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MedicalDocumentAuditService
{
    public function record(string $documentType, Model $document, string $action): void
    {
        if (! in_array($documentType, ['prescription', 'lab_report'], true)
            || ! in_array($action, ['created', 'delete_requested', 'deleted'], true)) {
            throw new \InvalidArgumentException('Unsupported medical document audit event.');
        }

        // Staff and patients sign in on their own guards; the default guard alone misses them.
        $actor = request()?->user();
        foreach (['staff', 'patient', 'web'] as $guard) {
            $actor ??= Auth::guard($guard)->user();
        }
        $filePath = (string) $document->getAttribute('file_path');
        $fileHash = $filePath !== '' && Storage::disk('local')->exists($filePath)
            ? hash_file('sha256', Storage::disk('local')->path($filePath))
            : null;

        DB::table('medical_document_audits')->insert([
            'clinic_id' => (int) $document->getAttribute('clinic_id'),
            'document_type' => $documentType,
            'document_id' => (int) $document->getKey(),
            'patient_id' => (int) $document->getAttribute('patient_id'),
            'action' => $action,
            'source' => (string) ($document->getAttribute('source') ?: 'legacy'),
            'actor_type' => $actor ? get_class($actor) : null,
            'actor_id' => $actor?->getAuthIdentifier(),
            'file_sha256' => $fileHash,
            'created_at' => now(),
        ]);
    }
}
