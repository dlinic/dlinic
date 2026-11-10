<?php

namespace App\Models;

class ClinicStaff extends \Modules\Clinic\Models\ClinicStaff
{
    public function getAvatarUrlAttribute(): string
    {
        if (!empty($this->avatar) && !str_contains($this->avatar, 'default-doctor.svg')) {
            return str_starts_with($this->avatar, 'http') ? $this->avatar : asset(ltrim($this->avatar, '/'));
        }

        if ($this->staff_type === 'doctor') {
            return asset('images/doctors/dr_sara_portrait.png');
        }

        return 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=120&auto=format&fit=crop&q=80';
    }
}
