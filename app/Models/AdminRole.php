<?php

namespace App\Models;

use App\Services\Admin\SuperAdminManagementService;
use App\Traits\BelongsToCentral;
use Spatie\Permission\Models\Role;

class AdminRole extends Role
{
    use BelongsToCentral;

    protected static function booted(): void
    {
        static::saved(static function (): void {
            SuperAdminManagementService::forgetRolesCache();
        });

        static::deleted(static function (): void {
            SuperAdminManagementService::forgetRolesCache();
        });
    }
}
