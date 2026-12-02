<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use App\Services\Admin\ClinicService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Specialty;
use Tests\TestCase;

class DoctorKycDocumentSecurityTest extends TestCase
{
    use \Tests\Support\AuthenticatesWebSessions, RefreshDatabase;

    protected User $superAdmin;

    protected Specialty $specialty;

    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->superAdmin = User::factory()->rootAdmin()->create([
            'email' => 'kyc-admin@platform.test',
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $this->specialty = Specialty::create([
            'name' => 'طب عام',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'باقة أساسية',
            'price' => 500,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_kyc_documents_are_stored_on_private_disk_and_cleaned_up_on_update_and_delete(): void
    {
        $this->actingAs($this->superAdmin, 'web');

        /** @var ClinicService $clinicService */
        $clinicService = app(ClinicService::class);

        $clinic = $clinicService->store([
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01000001111',
            'doctor_email' => 'ahmed@clinic.test',
            'name' => 'عيادة الأمل',
            'specialty_id' => $this->specialty->id,
            'primary_color' => '#0284c7',
            'app_type' => 'workspace',
            'package_id' => $this->package->id,
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'kyc_status' => 'pending',
        ], null, [
            'syndicate_card' => UploadedFile::fake()->image('syndicate.png', 200, 200),
            'medical_license' => UploadedFile::fake()->create('license.pdf', 120, 'application/pdf'),
            'facility_license' => UploadedFile::fake()->image('facility.jpg', 200, 200),
        ]);

        $doctor = $clinic->doctorOwner();
        $this->assertNotNull($doctor);
        $this->assertNotNull($doctor->syndicate_card_path);
        $this->assertNotNull($doctor->medical_license_path);
        $this->assertNotNull($doctor->facility_license_path);

        foreach ([$doctor->syndicate_card_path, $doctor->medical_license_path, $doctor->facility_license_path] as $path) {
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
        }

        // Simulate a legacy unmigrated public file before replacing it on update.
        $oldSyndicatePath = $doctor->syndicate_card_path;
        Storage::disk('public')->put($oldSyndicatePath, 'legacy-copy');

        $clinicService->update($clinic, [
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01000001111',
            'doctor_email' => 'ahmed@clinic.test',
            'name' => 'عيادة الأمل',
            'specialty_id' => $this->specialty->id,
            'primary_color' => '#0284c7',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
        ], null, [
            'syndicate_card' => UploadedFile::fake()->image('syndicate-v2.png', 200, 200),
        ]);

        $doctor->refresh();
        $this->assertNotEquals($oldSyndicatePath, $doctor->syndicate_card_path);
        Storage::disk('local')->assertMissing($oldSyndicatePath);
        Storage::disk('public')->assertMissing($oldSyndicatePath);
        Storage::disk('local')->assertExists($doctor->syndicate_card_path);
        Storage::disk('public')->assertMissing($doctor->syndicate_card_path);

        $remainingPaths = [
            $doctor->syndicate_card_path,
            $doctor->medical_license_path,
            $doctor->facility_license_path,
        ];

        $this->assertTrue($clinicService->delete($clinic));

        foreach ($remainingPaths as $path) {
            Storage::disk('local')->assertMissing($path);
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_unauthenticated_and_unauthorized_users_cannot_access_kyc_documents(): void
    {
        $doctor = $this->createDoctorWithKycFiles();

        // Guest browser & API/JSON requests
        $this->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id]))
            ->assertRedirect();

        $this->getJson(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id]))
            ->assertUnauthorized();

        // Authenticated regular user (not super admin)
        $regularUser = User::factory()->create([
            'email' => 'regular@platform.test',
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $this->actingAs($regularUser, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'clinic_id' => $doctor->clinic_id]))
            ->assertForbidden();

        // Suspended super admin
        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'email' => 'suspended@platform.test',
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        $this->actingAs($suspendedAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility', 'clinic_id' => $doctor->clinic_id]))
            ->assertRedirect(route('admin.login'));
    }

    public function test_super_admin_can_stream_and_download_kyc_documents_with_cloudflare_no_cache_headers(): void
    {
        $doctor = $this->createDoctorWithKycFiles();

        $response = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id]));

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-store', $response->headers->get('Cloudflare-CDN-Cache-Control'));
        $this->assertSame('no-store', $response->headers->get('CDN-Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertStringContainsString('Cookie', (string) $response->headers->get('Vary'));
        $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));

        // Explicit download forces attachment
        $downloadResponse = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'clinic_id' => $doctor->clinic_id, 'download' => 1]));

        $downloadResponse->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));
    }

    public function test_unsafe_or_traversal_kyc_paths_are_hardened(): void
    {
        $doctor = $this->createDoctorWithKycFiles();

        // Plant an HTML payload pretending to be a stored KYC document; controller must force attachment + octet-stream.
        $xssPath = 'dlinic/kyc/facilities/evil.html';
        Storage::disk('local')->put($xssPath, '<script>alert(1)</script>');
        $doctor->update(['facility_license_path' => $xssPath]);

        $response = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility', 'clinic_id' => $doctor->clinic_id]));

        $response->assertOk();
        $this->assertSame('application/octet-stream', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('attachment;', (string) $response->headers->get('Content-Disposition'));

        // Path traversal in DB must return 404
        $doctor->update(['syndicate_card_path' => '../../.env']);
        $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id]))
            ->assertNotFound();

        // Invalid document type must return 404
        $this->actingAs($this->superAdmin, 'web')
            ->get('/admin/doctor-kyc/'.$doctor->id.'/document/avatar?clinic_id='.$doctor->clinic_id)
            ->assertNotFound();
    }

    public function test_admin_views_use_protected_routes_instead_of_public_storage_urls(): void
    {
        $doctor = $this->createDoctorWithKycFiles();

        $showResponse = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.show', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]));

        $showResponse->assertOk()
            ->assertSee(e(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id])), false)
            ->assertSee(e(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'clinic_id' => $doctor->clinic_id])), false)
            ->assertSee(e(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'facility', 'clinic_id' => $doctor->clinic_id])), false)
            ->assertDontSee('/storage/dlinic/kyc/', false);

        $editResponse = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.clinics.edit', $doctor->clinic));

        $editResponse->assertOk()
            ->assertSee(e(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id])), false)
            ->assertDontSee('/storage/dlinic/kyc/', false);
    }

    public function test_kyc_secure_files_command_moves_legacy_public_files_to_private_storage(): void
    {
        $doctor = $this->createDoctorWithKycFiles(onPublicLegacyDisk: true);

        $paths = [
            $doctor->syndicate_card_path,
            $doctor->medical_license_path,
            $doctor->facility_license_path,
        ];

        // Dry run keeps files on public
        $this->artisan('kyc:secure-files')->assertExitCode(0);
        foreach ($paths as $path) {
            Storage::disk('public')->assertExists($path);
            Storage::disk('local')->assertMissing($path);
        }

        // Apply moves files to local and deletes public copies
        $this->artisan('kyc:secure-files', ['--apply' => true])->assertExitCode(0);
        foreach ($paths as $path) {
            Storage::disk('local')->assertExists($path);
            Storage::disk('public')->assertMissing($path);
        }

        // Admin can still view the migrated document
        $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'syndicate', 'clinic_id' => $doctor->clinic_id]))
            ->assertOk();
    }

    public function test_clinic_controller_store_and_update_keep_kyc_documents_private(): void
    {
        $storeResponse = $this->actingAs($this->superAdmin, 'web')
            ->post(route('admin.clinics.store'), [
                'doctor_name' => 'د. سلمى حسن',
                'doctor_phone' => '01055556666',
                'doctor_email' => 'salma@clinic.test',
                'name' => 'عيادة الرحمة',
                'specialty_id' => $this->specialty->id,
                'primary_color' => '#009688',
                'app_type' => 'workspace',
                'package_id' => $this->package->id,
                'status' => 'active',
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'kyc_status' => 'pending',
                'syndicate_card' => UploadedFile::fake()->image('syndicate.jpg', 150, 150),
                'medical_license' => UploadedFile::fake()->create('license.pdf', 50, 'application/pdf'),
                'facility_license' => UploadedFile::fake()->image('facility.webp', 150, 150),
            ]);

        $storeResponse->assertRedirect(route('admin.clinics.index'));

        $clinic = Clinic::where('doctor_phone', '01055556666')->firstOrFail();
        $doctor = $clinic->doctorOwner();
        $this->assertNotNull($doctor);

        Storage::disk('local')->assertExists($doctor->syndicate_card_path);
        Storage::disk('public')->assertMissing($doctor->syndicate_card_path);
        Storage::disk('local')->assertExists($doctor->medical_license_path);
        Storage::disk('public')->assertMissing($doctor->medical_license_path);
        Storage::disk('local')->assertExists($doctor->facility_license_path);
        Storage::disk('public')->assertMissing($doctor->facility_license_path);

        $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.doctor-kyc.document', ['doctor' => $doctor->id, 'type' => 'license', 'clinic_id' => $doctor->clinic_id]))
            ->assertOk();

        $oldLicensePath = $doctor->medical_license_path;

        $updateResponse = $this->actingAs($this->superAdmin, 'web')
            ->put(route('admin.clinics.update', $clinic), [
                'doctor_name' => 'د. سلمى حسن',
                'doctor_phone' => '01055556666',
                'doctor_email' => 'salma@clinic.test',
                'name' => 'عيادة الرحمة المحدثة',
                'specialty_id' => $this->specialty->id,
                'primary_color' => '#009688',
                'status' => 'active',
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'medical_license' => UploadedFile::fake()->image('license-v2.png', 150, 150),
            ]);

        $updateResponse->assertRedirect(route('admin.clinics.index'));
        $doctor->refresh();
        $this->assertNotEquals($oldLicensePath, $doctor->medical_license_path);
        Storage::disk('local')->assertMissing($oldLicensePath);
        Storage::disk('local')->assertExists($doctor->medical_license_path);
        Storage::disk('public')->assertMissing($doctor->medical_license_path);
    }

    private function createDoctorWithKycFiles(bool $onPublicLegacyDisk = false): ClinicStaff
    {
        $clinic = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. كريم نصر',
            'doctor_phone' => '01012345678',
            'primary_color' => '#0284c7',
            'slug' => 'shifa-kyc-'.uniqid(),
            'status' => 'active',
        ]);

        $roleId = DB::table('roles')->insertGetId([
            'clinic_id' => $clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $targetDisk = $onPublicLegacyDisk ? 'public' : 'local';

        $syndicatePath = UploadedFile::fake()->image('syndicate.png', 120, 120)->store('dlinic/kyc/syndicate', $targetDisk);
        $licensePath = UploadedFile::fake()->create('license.pdf', 80, 'application/pdf')->store('dlinic/kyc/licenses', $targetDisk);
        $facilityPath = UploadedFile::fake()->image('facility.jpg', 120, 120)->store('dlinic/kyc/facilities', $targetDisk);

        return ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $roleId,
            'staff_type' => 'doctor',
            'name' => 'د. كريم نصر',
            'phone' => '01012345678',
            'password' => bcrypt('password'),
            'syndicate_card_path' => $syndicatePath,
            'medical_license_path' => $licensePath,
            'facility_license_path' => $facilityPath,
            'kyc_status' => 'pending',
            'is_active' => false,
        ]);
    }
}
