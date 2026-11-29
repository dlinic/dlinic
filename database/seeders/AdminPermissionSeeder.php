<?php

namespace Database\Seeders;

use App\Services\Admin\AdminPermissionSetupService;
use Illuminate\Database\Seeder;

class AdminPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(AdminPermissionSetupService::class)->syncCatalog();
    }
}
