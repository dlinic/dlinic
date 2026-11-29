<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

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
        return DB::transaction(function () use ($data): User {
            $admin = new User();
            $admin->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
            ]);
            // Privilege and suspension state are assigned explicitly, never via mass assignment.
            $admin->is_super_admin = true;
            $admin->suspended = (bool) ($data['suspended'] ?? false);
            $admin->save();

            return $admin;
        });
    }

    public function update(User $admin, array $data, ?User $actor = null): User
    {
        return DB::transaction(function () use ($admin, $data, $actor): User {
            $lockedAdmin = User::whereKey($admin->id)->lockForUpdate()->firstOrFail();

            if (! $lockedAdmin->isSuperAdmin()) {
                abort(404);
            }

            $hasSuspendedInput = array_key_exists('suspended', $data);
            $wantsSuspended = $hasSuspendedInput && (bool) $data['suspended'];

            if ($wantsSuspended && $actor && $actor->id === $lockedAdmin->id) {
                throw ValidationException::withMessages([
                    'suspended' => __('admins.cannot_suspend_self'),
                ]);
            }

            if ($wantsSuspended && ! $lockedAdmin->is_suspended) {
                $activeSuperAdminsCount = User::where('is_super_admin', true)
                    ->where('is_suspended', false)
                    ->lockForUpdate()
                    ->count();

                if ($activeSuperAdminsCount <= 1) {
                    throw ValidationException::withMessages([
                        'suspended' => __('admins.cannot_suspend_last_super_admin'),
                    ]);
                }
            }

            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ];

            if (! empty($data['password'])) {
                $attributes['password'] = Hash::make($data['password']);
            }

            $lockedAdmin->fill($attributes);

            if ($hasSuspendedInput) {
                $lockedAdmin->suspended = (bool) $data['suspended'];
            }

            $lockedAdmin->save();

            return $lockedAdmin->fresh();
        });
    }

    public function delete(User $admin, ?User $actor = null): void
    {
        DB::transaction(function () use ($admin, $actor): void {
            $lockedAdmin = User::whereKey($admin->id)->lockForUpdate()->firstOrFail();

            if (! $lockedAdmin->isSuperAdmin()) {
                abort(404);
            }

            if ($actor && $actor->id === $lockedAdmin->id) {
                throw ValidationException::withMessages([
                    'admin' => __('admins.cannot_delete_self'),
                ]);
            }

            $superAdmins = User::where('is_super_admin', true)
                ->lockForUpdate()
                ->get(['id', 'is_suspended']);

            if ($superAdmins->count() <= 1) {
                throw ValidationException::withMessages([
                    'admin' => __('admins.cannot_delete_last_super_admin'),
                ]);
            }

            $activeCount = $superAdmins->where('is_suspended', false)->count();
            if (! $lockedAdmin->is_suspended && $activeCount <= 1) {
                throw ValidationException::withMessages([
                    'admin' => __('admins.cannot_delete_last_super_admin'),
                ]);
            }

            $lockedAdmin->delete();
        });
    }
}
