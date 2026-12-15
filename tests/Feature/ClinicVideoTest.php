<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\ClinicVideo;
use App\Models\Feature;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClinicVideoTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected Feature $videoFeature;
    protected Permission $mediaPermission;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretary;
    protected Role $secretaryRole;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $specialty = Specialty::create([
            'name'      => 'طب القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الحياة للقلب',
            'doctor_name'   => 'د. أحمد خليل',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#2563eb',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع المعادي الرئيسي',
            'phone'     => '01011113333',
            'address'   => 'شارع النصر، المعادي',
            'status'    => 'active',
        ]);

        // Setup Feature: clinic-stories-video
        $this->videoFeature = Feature::create([
            'name'        => 'الفيديوهات التعريفية القصيرة',
            'key'         => 'clinic-stories-video',
            'description' => 'رفع وإدارة الفيديوهات التعريفية',
            'price'       => 150.00,
            'price_type'  => 'monthly',
            'is_active'   => true,
        ]);

        // Enable feature for this clinic by default
        ClinicFeature::create([
            'clinic_id'   => $this->clinic->id,
            'feature_id'  => $this->videoFeature->id,
            'is_enabled'  => true,
            'price'       => 150.00,
        ]);

        // Setup Permission: manage_media
        $this->mediaPermission = Permission::create([
            'key'         => 'manage_media',
            'name'        => 'إدارة وسائط وفيديوهات العيادة',
            'description' => 'رفع وإدارة الفيديوهات',
            'feature_id'  => $this->videoFeature->id,
            'is_active'   => true,
        ]);

        // Setup Doctor
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'دكتور مالك',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. أحمد خليل',
            'phone'      => '01011112222',
            'email'      => 'doctor@clinic.com',
            'password'   => 'password123',
            'staff_type' => 'doctor',
            'status'     => 'active',
        ]);

        // Setup Secretary with Role
        $this->secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'سكرتيرة الاستقبال',
        ]);

        $this->secretary = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $this->secretaryRole->id,
            'name'       => 'سارة علي',
            'phone'      => '01099998888',
            'email'      => 'secretary@clinic.com',
            'password'   => 'password123',
            'staff_type' => 'secretary',
            'status'     => 'active',
        ]);
    }

    public function test_staff_without_manage_media_permission_cannot_upload_video(): void
    {
        Sanctum::actingAs($this->secretary, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('intro.mp4', 5000, 'video/mp4');

        $response = $this->postJson('/api/v1/clinic-videos', [
            'video'            => $videoFile,
            'description'      => 'فيديو تجريبي',
            'duration_seconds' => 30,
        ], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'message' => 'ليس لديك صلاحية لإدارة ورفع وسائط وفيديوهات العيادة.',
        ]);
    }

    public function test_doctor_can_upload_video_with_auto_expiry_date(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('clinic_tour.mp4', 5000, 'video/mp4');

        $response = $this->postJson('/api/v1/clinic-videos', [
            'video'            => $videoFile,
            'branch_id'        => $this->branch->id,
            'description'      => 'جولة تعريفية داخل فرع المعادي',
            'duration_seconds' => 45,
        ], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'تم رفع وحفظ فيديو العيادة بنجاح.',
        ]);

        $this->assertDatabaseHas('clinic_videos', [
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'description'      => 'جولة تعريفية داخل فرع المعادي',
            'duration_seconds' => 45,
        ]);

        $video = ClinicVideo::first();
        $this->assertNotNull($video);
        $this->assertTrue(Storage::disk('public')->exists($video->video_path));
        // Verify expiry is 7 days after upload
        $this->assertEquals(
            $video->uploaded_at->copy()->addDays(7)->format('Y-m-d H:i'),
            $video->expires_at->format('Y-m-d H:i')
        );
    }

    public function test_authorized_secretary_can_upload_video(): void
    {
        // Give manage_media permission to secretary role
        $this->secretaryRole->permissions()->attach($this->mediaPermission->id);

        Sanctum::actingAs($this->secretary, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('dr_tip.mp4', 3000, 'video/mp4');

        $response = $this->postJson('/api/v1/clinic-videos', [
            'video'            => $videoFile,
            'description'      => 'نصيحة طبية أسبوعية',
            'duration_seconds' => 25,
        ], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseCount('clinic_videos', 1);
    }

    public function test_cannot_upload_when_feature_is_disabled_for_clinic(): void
    {
        // Disable feature for this clinic
        ClinicFeature::where('clinic_id', $this->clinic->id)
            ->where('feature_id', $this->videoFeature->id)
            ->update(['is_enabled' => false]);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('clip.mp4', 2000, 'video/mp4');

        $response = $this->postJson('/api/v1/clinic-videos', [
            'video'            => $videoFile,
            'duration_seconds' => 30,
        ], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        // The route's plan-feature lock answers first, with its general message.
        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'code' => 'FEATURE_DISABLED',
        ]);
    }

    public function test_cannot_upload_video_longer_than_60_seconds(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('long_video.mp4', 5000, 'video/mp4');

        $response = $this->postJson('/api/v1/clinic-videos', [
            'video'            => $videoFile,
            'duration_seconds' => 65, // > 60
        ], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['duration_seconds']);
    }

    public function test_cannot_upload_more_than_3_videos_in_7_days(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        // Upload 3 valid videos within the last 7 days
        for ($i = 1; $i <= 3; $i++) {
            ClinicVideo::create([
                'clinic_id'        => $this->clinic->id,
                'video_path'       => "clinic_videos/{$this->clinic->id}/video{$i}.mp4",
                'description'      => "فيديو رقم {$i}",
                'duration_seconds' => 30,
                'uploaded_at'      => now()->subDays($i),
                'expires_at'       => now()->subDays($i)->addDays(7),
            ]);
        }

        $videoFile = UploadedFile::fake()->create('video_4.mp4', 2000, 'video/mp4');

        $response = $this->postJson('/api/v1/clinic-videos', [
            'video'            => $videoFile,
            'duration_seconds' => 20,
        ], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'تم الوصول إلى الحد الأقصى المسموح به (3 فيديوهات خلال 7 أيام) للعيادة.',
        ]);
    }

    public function test_clinic_tenant_isolation_prevents_viewing_or_deleting_other_clinic_video(): void
    {
        // Another clinic
        $otherClinic = Clinic::create([
            'specialty_id'  => $this->clinic->specialty_id,
            'name'          => 'عيادة الأمل',
            'doctor_name'   => 'د. طارق محمود',
            'doctor_phone'  => '01088887777',
            'primary_color' => '#10b981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $otherVideo = ClinicVideo::create([
            'clinic_id'        => $otherClinic->id,
            'video_path'       => "clinic_videos/{$otherClinic->id}/other.mp4",
            'description'      => 'فيديو عيادة الأمل',
            'duration_seconds' => 40,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        // Attempt to show other clinic's video
        $showResponse = $this->getJson("/api/v1/clinic-videos/{$otherVideo->id}", [
            'X-Clinic-ID' => $this->clinic->id,
        ]);
        $showResponse->assertStatus(404);

        // Attempt to delete other clinic's video
        $deleteResponse = $this->deleteJson("/api/v1/clinic-videos/{$otherVideo->id}", [], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);
        $deleteResponse->assertStatus(404);

        $this->assertDatabaseHas('clinic_videos', ['id' => $otherVideo->id]);
    }

    public function test_doctor_can_delete_own_clinic_video_and_cleans_storage(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $filePath = "clinic_videos/{$this->clinic->id}/deleteme.mp4";
        Storage::disk('public')->put($filePath, 'fake content');

        $video = ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'video_path'       => $filePath,
            'description'      => 'فيديو سيتم حذفه',
            'duration_seconds' => 15,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        $this->assertTrue(Storage::disk('public')->exists($filePath));

        $response = $this->deleteJson("/api/v1/clinic-videos/{$video->id}", [], [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'تم حذف الفيديو بنجاح.',
        ]);

        $this->assertDatabaseMissing('clinic_videos', ['id' => $video->id]);
        $this->assertFalse(Storage::disk('public')->exists($filePath));
    }

    public function test_cron_job_deletes_expired_videos_automatically(): void
    {
        $filePath = "clinic_videos/{$this->clinic->id}/expired.mp4";
        Storage::disk('public')->put($filePath, 'fake video stream');

        // Expired video
        $expiredVideo = ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'video_path'       => $filePath,
            'description'      => 'فيديو قديم منتهي الصلاحية',
            'duration_seconds' => 50,
            'uploaded_at'      => now()->subDays(8),
            'expires_at'       => now()->subDay(), // Expired 1 day ago
        ]);

        // Non-expired video
        $activeVideo = ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'video_path'       => "clinic_videos/{$this->clinic->id}/still_active.mp4",
            'description'      => 'فيديو ما زال سارياً',
            'duration_seconds' => 30,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        $this->artisan('clinic-videos:delete-expired')
            ->expectsOutputToContain('تمت المعالجة بنجاح')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('clinic_videos', ['id' => $expiredVideo->id]);
        $this->assertDatabaseHas('clinic_videos', ['id' => $activeVideo->id]);
        $this->assertFalse(Storage::disk('public')->exists($filePath));
    }

    public function test_patients_can_list_active_videos_and_see_preview_urls(): void
    {
        $patient = \App\Models\Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد محمود',
            'phone'     => '01055554444',
            'status'    => 'active',
        ]);

        // Active video
        $activeVideo = ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'video_path'       => "clinic_videos/{$this->clinic->id}/active.mp4",
            'description'      => 'فيديو ترحيبي',
            'duration_seconds' => 35,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        // Expired video
        ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'video_path'       => "clinic_videos/{$this->clinic->id}/expired.mp4",
            'description'      => 'فيديو منتهي',
            'duration_seconds' => 20,
            'uploaded_at'      => now()->subDays(10),
            'expires_at'       => now()->subDays(3),
        ]);

        Sanctum::actingAs($patient, ['clinic:' . $this->clinic->id]);

        $response = $this->getJson('/api/v1/clinic-videos', [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'count'   => 1, // Only active video
        ]);
        $this->assertNotNull($response->json('data.0.video_url'));
        $this->assertEquals('فيديو ترحيبي', $response->json('data.0.description'));
    }

    public function test_can_filter_videos_by_branch(): void
    {
        $branch2 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع مدينة نصر',
            'address'   => 'شارع عباس العقاد، مدينة نصر',
            'status'    => 'active',
        ]);

        // Video for branch 1
        ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'video_path'       => "clinic_videos/{$this->clinic->id}/b1.mp4",
            'description'      => 'فيديو فرع المعادي',
            'duration_seconds' => 30,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        // Video for branch 2
        ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $branch2->id,
            'video_path'       => "clinic_videos/{$this->clinic->id}/b2.mp4",
            'description'      => 'فيديو فرع مدينة نصر',
            'duration_seconds' => 40,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $response = $this->getJson("/api/v1/clinic-videos?branch_id={$this->branch->id}", [
            'X-Clinic-ID' => $this->clinic->id,
        ]);

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $this->assertEquals('فيديو فرع المعادي', $response->json('data.0.description'));
    }

    public function test_doctor_admin_videos_upload_screen_accessible(): void
    {
        $this->actingAs($this->doctor, 'staff');

        session([
            'auth_token' => 'test-token',
            'mobile_active_clinic_id' => $this->clinic->id,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get('/mobile/doctor-admin/videos-upload');

        $response->assertStatus(200);
        $response->assertSee('فيديوهات العيادة التعريفية');
        $response->assertSee('تصنيف الفيديو');
        $response->assertDontSee('حذف تلقائي بعد انتهاء الصلاحية (24 ساعة من النشر)');
    }

    public function test_doctor_admin_stories_upload_redirects_to_videos_upload(): void
    {
        $this->actingAs($this->doctor, 'staff');

        session([
            'auth_token' => 'test-token',
            'mobile_active_clinic_id' => $this->clinic->id,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get('/mobile/doctor-admin/stories-upload');

        $response->assertRedirect('/mobile/doctor-admin/videos-upload');
    }

    public function test_doctor_can_upload_video_with_category_via_api(): void
    {
        $category = \App\Models\VideoCategory::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'استشارات وجراحات القلب',
        ]);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('clinic_tour.mp4', 1024, 'video/mp4');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/clinic-videos', [
                'video'             => $videoFile,
                'video_category_id' => $category->id,
                'title'             => 'جولة في وحدة القسطرة',
                'description'       => 'شرح مبسط للأجهزة الطبية الحديثة',
                'branch_id'         => $this->branch->id,
                'duration_seconds'  => 30,
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'تم رفع وحفظ فيديو العيادة بنجاح.',
            'data'    => [
                'title'             => 'جولة في وحدة القسطرة',
                'video_category_id' => $category->id,
            ],
        ]);

        $this->assertDatabaseHas('clinic_videos', [
            'clinic_id'         => $this->clinic->id,
            'video_category_id' => $category->id,
            'title'             => 'جولة في وحدة القسطرة',
        ]);
    }
}
