<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SuperAdminManagementService
{
    public function admins(array $filters)
    {
        $query = User::select(['id', 'uuid', 'name', 'email', 'phone', 'is_suspended'])
            ->where('is_super_admin', true);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('is_suspended', $filters['status'] === 'suspended');
        }

        return $query->latest('id')->paginate(5)->withQueryString();
    }

    public function create(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $data['is_super_admin'] = true;

        return User::create($data);
    }

    public function update(User $admin, array $data): User
    {
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        unset($data['old_password']);
        $admin->update($data);

        return $admin;
    }

    public function delete(User $admin): void
    {
        $admin->delete();
    }
}
