<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Modules\Patient\Models\Patient;

class PatientMedicalHistoryService
{
    public function index(Patient $patient, string $filter): array
    {
        $notes = $this->normalizedNotes($patient);
        $chronicConditions = $notes['chronic_conditions'] ?? [];
        $allergies = $this->allergiesList($notes['allergies'] ?? []);
        $counts = [
            'all' => count($chronicConditions) + count($allergies),
            'chronic_conditions' => count($chronicConditions),
            'allergies' => count($allergies),
        ];

        $data = [
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'age' => $patient->age,
                'gender' => $patient->gender,
                'blood_type' => $notes['blood_type'] ?? null,
            ],
            'emergency_contact' => $notes['emergency_contact'] ?? null,
            'updated_at' => $notes['updated_at'] ?? null,
            'counts' => $counts,
        ];

        if (in_array($filter, ['chronic', 'chronic_conditions'], true)) {
            $data['chronic_conditions'] = $chronicConditions;
        } elseif (in_array($filter, ['allergies', 'allergy'], true)) {
            $data['allergies'] = $allergies;
        } else {
            $data['chronic_conditions'] = $chronicConditions;
            $data['allergies'] = $allergies;
        }

        return ['filter' => $filter, 'data' => $data];
    }

    public function addRecord(Patient $patient, string $type, string $name): array
    {
        $notes = $this->normalizedNotes($patient);
        $isChronic = in_array($type, ['chronic_conditions', 'chronic'], true);
        $key = $isChronic ? 'chronic_conditions' : 'allergies';
        $existing = $isChronic
            ? (is_array($notes[$key] ?? null) ? $notes[$key] : [])
            : $this->allergiesList($notes[$key] ?? []);

        if (! in_array($name, $existing, true)) {
            $existing[] = $name;
        }
        $notes[$key] = array_values(array_unique($existing));
        $notes = $this->save($patient, $notes);

        return [
            'message' => $isChronic
                ? __('تمت إضافة (:name) كـ مرض مزمن بنجاح إلى ملفك الطبي.', ['name' => $name])
                : __('تمت إضافة (:name) كـ حساسية بنجاح إلى ملفك الطبي.', ['name' => $name]),
            'record' => ['type' => $key, 'name' => $name],
            'notes' => $notes,
        ];
    }

    public function removeRecord(Patient $patient, string $type, string $name): array
    {
        $notes = $this->normalizedNotes($patient);
        $isChronic = in_array($type, ['chronic_conditions', 'chronic'], true);
        $key = $isChronic ? 'chronic_conditions' : 'allergies';
        $existing = $isChronic
            ? (is_array($notes[$key] ?? null) ? $notes[$key] : [])
            : $this->allergiesList($notes[$key] ?? []);
        $notes[$key] = array_values(array_filter($existing, fn ($item) => trim((string) $item) !== $name));
        $notes = $this->save($patient, $notes);

        return ['message' => "تم حذف ({$name}) من سجلك الطبي بنجاح.", 'notes' => $notes];
    }

    public function update(Patient $patient, array $data): array
    {
        $notes = $this->normalizedNotes($patient);
        if (array_key_exists('blood_type', $data)) {
            $notes['blood_type'] = $data['blood_type'];
        }
        if (array_key_exists('chronic_conditions', $data)) {
            $notes['chronic_conditions'] = is_array($data['chronic_conditions'])
                ? array_values(array_unique(array_filter(array_map('trim', $data['chronic_conditions']))))
                : [];
        }
        if (array_key_exists('allergies', $data)) {
            $notes['allergies'] = is_array($data['allergies'])
                ? array_values(array_unique(array_filter(array_map('trim', $data['allergies']))))
                : (is_string($data['allergies']) ? trim($data['allergies']) : null);
        }
        if (array_key_exists('emergency_contact', $data)) {
            $notes['emergency_contact'] = $data['emergency_contact'];
        }

        return $this->save($patient, $notes);
    }

    private function normalizedNotes(Patient $patient): array
    {
        $notes = $patient->notes;
        if (is_string($notes)) {
            $decoded = json_decode($notes, true);
            return is_array($decoded) ? $decoded : [];
        }

        return is_array($notes) ? $notes : [];
    }

    private function allergiesList(mixed $allergies): array
    {
        if (is_array($allergies)) {
            return array_values(array_filter(array_map('trim', $allergies)));
        }
        if (is_string($allergies) && trim($allergies) !== '') {
            $parts = preg_split('/[,،]+/u', $allergies);
            return array_values(array_filter(array_map('trim', $parts ?: [$allergies])));
        }

        return [];
    }

    private function save(Patient $patient, array $notes): array
    {
        $notes['updated_at'] = now()->format('Y-m-d H:i:s');
        $patient->notes = $notes;
        $patient->save();

        return $notes;
    }
}
