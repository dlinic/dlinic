<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Hash;

class SuperAdminProfileService
{
    public function __construct(
        private readonly ?ActivityLogService $activityLogService = null,
    ) {}

    public function update(User $admin, array $data): void
    {
        $passwordChanged = ! empty($data['password']);
        if (! $passwordChanged) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        unset($data['old_password']);

        $trackedFields = array_values(array_diff(array_keys($data), ['password']));
        $oldValues = $admin->only($trackedFields);

        $admin->fill($data);
        if ($admin->isDirty('email')) {
            $admin->email_verified_at = null;
        }
        $admin->save();

        $newValues = $admin->only($trackedFields);

        ($this->activityLogService ?? app(ActivityLogService::class))->log(
            clinicId: null,
            action: 'admin.profile.updated',
            description: "Admin profile updated for {$admin->email}",
            subject: $admin,
            causerType: auth()->check() ? get_class(auth()->user()) : get_class($admin),
            causerId: auth()->id() ?? $admin->id,
            result: 'success',
            metadata: [
                'password_changed' => $passwordChanged,
                'email_verification_reset' => $admin->wasChanged('email'),
            ],
            oldValues: $oldValues,
            newValues: $newValues,
        );
    }
}
