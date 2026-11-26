<?php

declare(strict_types=1);

namespace Tests\Unit\Seeders;

use Database\Seeders\AdminTableSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\ClinicStoreSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\PackageSeeder;
use Database\Seeders\PaymentSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlatformSettingSeeder;
use Database\Seeders\QaCategoriesSeeder;
use Database\Seeders\SpecialtyTableSeeder;
use Database\Seeders\StorySeeder;
use Database\Seeders\UserTableSeeder;
use Tests\TestCase;

class ComprehensiveSeedersAuditTest extends TestCase
{
    /**
     * Test that all seeders exist and define a callable run method.
     */
    public function test_all_seeders_exist_and_define_run_method(): void
    {
        $seeders = [
            AdminTableSeeder::class,
            UserTableSeeder::class,
            SpecialtyTableSeeder::class,
            FeatureSeeder::class,
            PermissionSeeder::class,
            PackageSeeder::class,
            PlatformSettingSeeder::class,
            ClinicSeeder::class,
            StorySeeder::class,
            QaCategoriesSeeder::class,
            ClinicStoreSeeder::class,
            PaymentSeeder::class,
        ];

        foreach ($seeders as $seederClass) {
            $this->assertTrue(class_exists($seederClass), "Seeder class {$seederClass} must exist.");
            $this->assertTrue(method_exists($seederClass, 'run'), "Seeder class {$seederClass} must have run() method.");
        }
    }

    /**
     * Test that DatabaseSeeder registers all core and newly introduced seeders.
     */
    public function test_database_seeder_registers_complete_pipeline(): void
    {
        $seederFile = file_get_contents(database_path('seeders/DatabaseSeeder.php'));

        $expectedSeeders = [
            'AdminTableSeeder::class',
            'UserTableSeeder::class',
            'SpecialtyTableSeeder::class',
            'FeatureSeeder::class',
            'PermissionSeeder::class',
            'PackageSeeder::class',
            'PlatformSettingSeeder::class',
            'ClinicSeeder::class',
            'StorySeeder::class',
            'QaCategoriesSeeder::class',
            'ClinicStoreSeeder::class',
        ];

        foreach ($expectedSeeders as $expected) {
            $this->assertStringContainsString(
                $expected,
                $seederFile,
                "DatabaseSeeder must call {$expected}."
            );
        }
    }

    /**
     * Test that PlatformSettingSeeder covers all newly audited tables.
     */
    public function test_platform_setting_seeder_covers_audited_platform_tables(): void
    {
        $seederFile = file_get_contents(database_path('seeders/PlatformSettingSeeder.php'));

        $this->assertStringContainsString('PlatformSetting::updateOrCreate', $seederFile);
        $this->assertStringContainsString('PlatformPaymentGateway::firstOrCreate', $seederFile);
        $this->assertStringNotContainsString("'api_key'", $seederFile);
        $this->assertStringNotContainsString("'integration_id_card'", $seederFile);
        $this->assertStringNotContainsString("'hmac_secret'", $seederFile);
        $this->assertStringContainsString('AppVersion::updateOrCreate', $seederFile);
        $this->assertStringContainsString('InAppBanner::updateOrCreate', $seederFile);
        $this->assertStringContainsString('PushNotificationTemplate::seedDefaultTemplates', $seederFile);
        $this->assertStringContainsString('PlatformBroadcast::updateOrCreate', $seederFile);
        $this->assertStringContainsString('BlockedPhone::updateOrCreate', $seederFile);
    }

    /**
     * Test that ClinicSeeder contains all missing clinical columns and tables.
     */
    public function test_clinic_seeder_contains_clinical_domain_integrity(): void
    {
        $seederFile = file_get_contents(database_path('seeders/ClinicSeeder.php'));

        // Columns added to ClinicStaff
        $this->assertStringContainsString('medical_syndicate_number', $seederFile);
        $this->assertStringContainsString('medical_license_number', $seederFile);
        $this->assertStringContainsString('kyc_status', $seederFile);
        $this->assertStringContainsString('kyc_verified_at', $seederFile);
        $this->assertStringContainsString('memberships', $seederFile);

        // Columns added to Appointments
        $this->assertStringContainsString('consultation_type', $seederFile);
        $this->assertStringContainsString('queue_number', $seederFile);
        $this->assertStringContainsString('queue_status', $seederFile);
        $this->assertStringContainsString('checked_in_at', $seederFile);
        $this->assertStringContainsString('called_in_at', $seederFile);
        $this->assertStringContainsString('served_at', $seederFile);
        $this->assertStringContainsString('payment_method', $seederFile);
        $this->assertStringContainsString('payment_status', $seederFile);

        // Additional tenant tables now seeded
        $this->assertStringContainsString('VideoCategory::create', $seederFile);
        $this->assertStringContainsString('ClinicPaymentGateway::firstOrCreate', $seederFile);
        $this->assertStringNotContainsString('ClinicPaymentGateway::create', $seederFile);
        $this->assertStringNotContainsString("'api_key'", $seederFile);
        $this->assertStringNotContainsString("'hmac_secret'", $seederFile);
        $this->assertStringContainsString('ClinicCoupon::create', $seederFile);
        $this->assertStringContainsString('Prescription::create', $seederFile);
        $this->assertStringContainsString('LabReport::create', $seederFile);
        $this->assertStringContainsString('PatientDependent::create', $seederFile);
        $this->assertStringContainsString('MedicationRefillRequest::create', $seederFile);
        $this->assertStringContainsString('MobilePatientNotification::create', $seederFile);
        $this->assertStringContainsString('DoctorPayoutRequest::create', $seederFile);
        $this->assertStringContainsString('PatientDispute::create', $seederFile);
        $this->assertStringContainsString('AccountDeletionRequest::create', $seederFile);
    }
}
