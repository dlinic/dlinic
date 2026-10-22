<?php

namespace App\Models;

class ClinicStaff extends \Modules\Clinic\Models\ClinicStaff
{
    public function getAvatarUrlAttribute(): string
    {
        if (!empty($this->avatar) && !str_contains($this->avatar, 'default-doctor.svg')) {
            return str_starts_with($this->avatar, 'http') ? $this->avatar : asset(ltrim($this->avatar, '/'));
        }

        return asset('images/doctors/dr_sara_portrait.png');
    }
}
