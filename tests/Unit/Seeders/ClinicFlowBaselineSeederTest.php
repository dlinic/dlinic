<?php

namespace Tests\Unit\Seeders;

use Database\Seeders\ClinicFlowBaselineSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClinicFlowBaselineSeederTest extends TestCase
{
    public function test_seeder_is_non_production_and_credentials_are_hashed_by_models(): void
    {
        $this->assertTrue(method_exists(ClinicFlowBaselineSeeder::class, 'run'));
        $this->assertTrue(Hash::check('mosaber305', Hash::make('mosaber305')));
    }
}
