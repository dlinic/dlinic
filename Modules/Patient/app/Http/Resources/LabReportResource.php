<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'clinic_id'           => $this->clinic_id,
            'patient_id'          => $this->patient_id,
            'doctor_id'           => $this->doctor_id,
            'source'              => $this->source ?? 'legacy',
            'title'               => $this->title,
            'lab_name'            => $this->lab_name,
            'report_date'         => $this->report_date ? (is_string($this->report_date) ? $this->report_date : $this->report_date->format('Y-m-d')) : null,
            'status'              => $this->status,
            'notes'               => $this->notes,
            'file_path'           => $this->file_path,
            'file_name'           => $this->file_name,
            'file_type'           => $this->file_type,
            'file_size'           => $this->file_size,
            'file_url'            => $this->file_url,
            'formatted_file_size' => $this->formatted_file_size,
            'created_at'          => $this->created_at?->toIso8601String(),
            'doctor'              => $this->whenLoaded('doctor', function () {
                return $this->doctor ? [
                    'id'    => $this->doctor->id,
                    'name'  => $this->doctor->name,
                    'title' => $this->doctor->title,
                ] : null;
            }),
            'patient'             => $this->whenLoaded('patient', function () {
                return $this->patient ? [
                    'id'    => $this->patient->id,
                    'name'  => $this->patient->name,
                    'phone' => $this->patient->phone,
                ] : null;
            }),
            'clinic'              => $this->whenLoaded('clinic', function () {
                return $this->clinic ? [
                    'id'   => $this->clinic->id,
                    'name' => $this->clinic->name,
                ] : null;
            }),
        ];
    }
}
