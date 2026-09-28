<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkspaceBackendSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Specialty $specialty;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected Role $roleA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->specialty = Specialty::create([
            'name' => 'أمراض القلب',
            'code' => 'CARDIO',
            'is_active' => true,
        ]);

        $this->clinicA = Clinic::create([
            'user_id' => $this->user->id,
            'name' => 'عيادة الأمل',
            'doctor_name' => 'د. محمد الأمل',
            'doctor_phone' => '01011111111',
            'primary_color' => '#123456',
            'specialty_id' => $this->specialty->id,
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => Str::random(48),
            'workspace_short_code' => 'AMAL01',
        ]);

        $this->clinicB = Clinic::create([
            'user_id' => $this->user->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. حسام الشفاء',
            'doctor_phone' => '01022222222',
            'primary_color' => '#654321',
            'specialty_id' => $this->specialty->id,
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
            'workspace_qr_token' => Str::random(48),
            'workspace_short_code' => 'SHIFA2',
        ]);

        $this->roleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'Doctor',
        ]);
    }

    /** @test */
    public function it_prevents_staff_phone_enumeration_with_identical_neutral_response(): void
    {
        // 1. Create a staff member in Clinic A
        ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $this->roleA->id,
            'name' => 'د. محمد الأمل',
            'phone' => '01011112222',
            'password' => Hash::make('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // 2. Query with an existent staff phone
        $responseExistent = $this->postJson('/api/v1/workspace/staff/check-phone', [
            'phone' => '01011112222',
        ]);

        $responseExistent->assertStatus(200)
            ->assertJson([
                'success' => true,
                'requires_auth' => true,
            ]);

        // Assert absolutely NO metadata, clinic names, or matches array is returned
        $responseExistent->assertJsonMissing(['matches'])
            ->assertJsonMissing(['clinic_id'])
            ->assertJsonMissing(['doctor_name'])
            ->assertJsonMissing(['عيادة الأمل']);

        // 3. Query with a non-existent staff phone
        $responseNonExistent = $this->postJson('/api/v1/workspace/staff/check-phone', [
            'phone' => '01099998888',
        ]);

        $responseNonExistent->assertStatus(200)
            ->assertJson([
                'success' => true,
                'requires_auth' => true,
            ]);

        $responseNonExistent->assertJsonMissing(['matches'])
            ->assertJsonMissing(['clinic_id']);

        // 4. Assert responses are identical in structure and message (Anti-Enumeration)
        $this->assertSame(
            $responseExistent->json('message'),
            $responseNonExistent->json('message')
        );
    }

    /** @test */
    public function it_enforces_phone_validation_on_staff_check_phone(): void
    {
        $response = $this->postJson('/api/v1/workspace/staff/check-phone', [
            'phone' => '12345',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        $responseLandline = $this->postJson('/api/v1/workspace/staff/check-phone', [
            'phone' => '0233445566', // Landline, not 01x mobile
        ]);

        $responseLandline->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        $responseTooLong = $this->postJson('/api/v1/workspace/staff/check-phone', [
            'phone' => '0101111222299', // 13 digits
        ]);

        $responseTooLong->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    /** @test */
    public function it_denies_cross_workspace_access_without_silent_fallback_when_clinic_id_is_explicitly_requested(): void
    {
        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01077777777',
            'name' => 'طارق كمال',
            'password' => Hash::make('password123'),
        ]);

        $patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'phone' => '01077777777',
            'name' => 'طارق كمال',
            'password' => $globalProfile->password,
            'global_profile_id' => $globalProfile->id,
        ]);

        $token = $patientA->createToken('test_token', ['guard:patient', "clinic:{$this->clinicA->id}"])->plainTextToken;

        // Case 1: Explicitly request Clinic B (which patient is NOT joined to)
        // MUST return 422 and must NOT fallback silently to Clinic A!
        $this->flushHeaders();
        $crossResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/workspace/current?clinic_id={$this->clinicB->id}");

        $crossResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('غير منضم', $crossResponse->json('message'));
        $crossResponse->assertJsonMissing(['عيادة الأمل']); // Zero silent fallback to Clinic A

        // Same test with X-Clinic-ID header
        $this->flushHeaders();
        $crossHeaderResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->getJson('/api/v1/workspace/current');

        $crossHeaderResponse->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringContainsString('غير منضم', $crossHeaderResponse->json('message'));

        // Case 2: Request without explicit clinic_id -> implicit fallback to joined Clinic A is allowed
        $this->flushHeaders();
        $fallbackResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/workspace/current');

        $fallbackResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic' => [
                        'id' => $this->clinicA->id,
                        'name' => 'عيادة الأمل',
                    ],
                ],
            ]);

        // Case 3: Explicitly request joined Clinic A -> returns Clinic A
        $this->flushHeaders();
        $validExplicitResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/workspace/current?clinic_id={$this->clinicA->id}");

        $validExplicitResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic' => [
                        'id' => $this->clinicA->id,
                        'name' => 'عيادة الأمل',
                    ],
                ],
            ]);
    }

    /** @test */
    public function it_enforces_bounds_and_format_validation_on_resolve_workspace_qr(): void
    {
        // 1. Rejects token > 64 chars
        $resLongToken = $this->postJson('/api/v1/workspace/resolve', [
            'token' => Str::random(65),
        ]);
        $resLongToken->assertStatus(422)
            ->assertJsonValidationErrors(['token']);

        // 2. Rejects token with invalid characters
        $resInvalidToken = $this->postJson('/api/v1/workspace/resolve', [
            'token' => 'invalid_token_with_symbols!@#$',
        ]);
        $resInvalidToken->assertStatus(422)
            ->assertJsonValidationErrors(['token']);

        // 3. Rejects short code > 50 chars
        $resLongCode = $this->postJson('/api/v1/workspace/resolve', [
            'short_code' => Str::random(51),
        ]);
        $resLongCode->assertStatus(422)
            ->assertJsonValidationErrors(['short_code']);

        // 4. Rejects short code with invalid characters (e.g. '@' or '!')
        $resInvalidCode = $this->postJson('/api/v1/workspace/resolve', [
            'short_code' => 'amal@742!',
        ]);
        $resInvalidCode->assertStatus(422)
            ->assertJsonValidationErrors(['short_code']);

        // 5. Accepts valid short code and resolves successfully
        $resValid = $this->postJson('/api/v1/workspace/resolve', [
            'short_code' => 'AMAL01',
        ]);
        $resValid->assertStatus(200)
            ->assertJson([
                'success' => true,
                'clinic' => [
                    'id' => $this->clinicA->id,
                    'name' => 'عيادة الأمل',
                ],
            ]);
    }

    /** @test */
    public function it_enforces_bounds_and_format_validation_on_join_workspace(): void
    {
        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01077777777',
            'name' => 'طارق كمال',
            'password' => Hash::make('password123'),
        ]);

        $patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'phone' => '01077777777',
            'name' => 'طارق كمال',
            'password' => $globalProfile->password,
            'global_profile_id' => $globalProfile->id,
        ]);

        $token = $patientA->createToken('test_token', ['guard:patient', "clinic:{$this->clinicA->id}"])->plainTextToken;

        // 1. Rejects token > 64 chars
        $this->flushHeaders();
        $resLong = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/workspace/join', [
                'token' => Str::random(65),
            ]);
        $resLong->assertStatus(422)
            ->assertJsonValidationErrors(['token']);

        // 2. Rejects short code with invalid chars
        $this->flushHeaders();
        $resInvalid = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/workspace/join', [
                'short_code' => 'shifa#99!',
            ]);
        $resInvalid->assertStatus(422)
            ->assertJsonValidationErrors(['short_code']);

        // 3. Joins successfully with valid short code
        $this->flushHeaders();
        $resSuccess = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/workspace/join', [
                'short_code' => 'SHIFA2',
            ]);
        $resSuccess->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('patients', [
            'clinic_id' => $this->clinicB->id,
            'global_profile_id' => $globalProfile->id,
        ]);
    }

    /** @test */
    public function it_strictly_validates_clinic_id_as_positive_integer_in_current_clinic(): void
    {
        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01055554444',
            'name' => 'سامي أحمد',
            'password' => Hash::make('password123'),
        ]);

        $patient = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'phone' => '01055554444',
            'name' => 'سامي أحمد',
            'password' => $globalProfile->password,
            'global_profile_id' => $globalProfile->id,
        ]);

        $token = $patient->createToken('test_token', ['guard:patient', "clinic:{$this->clinicA->id}"])->plainTextToken;

        $invalidValues = ['1.5', '0', '-1', '-5', 'abc', '1e2', ' 1 ', '01'];

        // 1. Test invalid values in query parameter
        foreach ($invalidValues as $val) {
            $this->flushHeaders();
            $response = $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson('/api/v1/workspace/current?clinic_id='.urlencode($val));

            $response->assertStatus(422)
                ->assertJson([
                    'success' => false,
                ])
                ->assertJsonValidationErrors(['clinic_id']);
        }

        // 2. Test invalid values in X-Clinic-ID header
        foreach ($invalidValues as $val) {
            $this->flushHeaders();
            $response = $this->withHeader('Authorization', 'Bearer '.$token)
                ->withHeader('X-Clinic-ID', $val)
                ->getJson('/api/v1/workspace/current');

            $response->assertStatus(422)
                ->assertJson([
                    'success' => false,
                ])
                ->assertJsonValidationErrors(['clinic_id']);
        }

        // 3. Test valid positive integer via query parameter
        $this->flushHeaders();
        $responseQueryValid = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/workspace/current?clinic_id={$this->clinicA->id}");

        $responseQueryValid->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic' => [
                        'id' => $this->clinicA->id,
                    ],
                ],
            ]);

        // 4. Test valid positive integer via X-Clinic-ID header
        $this->flushHeaders();
        $responseHeaderValid = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson('/api/v1/workspace/current');

        $responseHeaderValid->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic' => [
                        'id' => $this->clinicA->id,
                    ],
                ],
            ]);
    }
}
