<?php

namespace App\Models\Concerns;

use App\Support\NationalId;

/**
 * National ID / passport on a patient record: the number is encrypted at rest,
 * hidden from JSON, and looked up through national_id_hash.
 */
trait HasIdentityDocument
{
    public function initializeHasIdentityDocument(): void
    {
        $this->mergeFillable(['id_document_type', 'national_id', 'national_id_hash']);
        $this->mergeCasts(['national_id' => 'encrypted']);
        $this->makeHidden(['national_id', 'national_id_hash']);
    }

    public function setIdentityDocument(?string $type, ?string $number): static
    {
        $number = NationalId::normalize($number);
        if ($number === '') {
            $this->id_document_type = null;
            $this->national_id = null;
            $this->national_id_hash = null;

            return $this;
        }

        $type = $type === NationalId::TYPE_PASSPORT ? NationalId::TYPE_PASSPORT : NationalId::TYPE_NATIONAL_ID;
        $this->id_document_type = $type;
        $this->national_id = $number;
        $this->national_id_hash = NationalId::hash($type, $number);

        return $this;
    }

    public function hasIdentityDocument(): bool
    {
        return ! empty($this->national_id_hash);
    }

    public function maskedIdentityDocument(): string
    {
        try {
            return NationalId::mask($this->national_id);
        } catch (\Throwable) {
            return '';
        }
    }

    /** Attributes for create()/fill(). */
    public static function identityAttributes(?string $type, ?string $number): array
    {
        $number = NationalId::normalize($number);
        if ($number === '') {
            return [];
        }
        $type = $type === NationalId::TYPE_PASSPORT ? NationalId::TYPE_PASSPORT : NationalId::TYPE_NATIONAL_ID;

        return ['id_document_type' => $type, 'national_id' => $number, 'national_id_hash' => NationalId::hash($type, $number)];
    }
}
