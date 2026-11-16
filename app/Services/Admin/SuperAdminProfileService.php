<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SuperAdminProfileService
{
    public function update(User $admin, array $data): void
    {
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        unset($data['old_password']);
        $admin->update($data);
    }
}
