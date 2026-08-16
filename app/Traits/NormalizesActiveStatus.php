<?php

namespace App\Traits;

trait NormalizesActiveStatus
{
    /**
     * Normalize the is_active field to boolean true/false before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? true : false,
        ]);
    }
}
