<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Family\PatientFamilyLink;
use App\Models\Patient;
use App\Models\Specialty;
use App\Support\NationalId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Notification\Models\MobilePatientNotification;
use Tests\TestCase;

class FamilyMembersTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected PatientGlobalProfile $account;

    protected Patient $file;

    // Test national IDs: male 1990-05-15, female 2018-03-10 (child), male 1960-01-01
    protected const ADULT_ID = '29005150123451';
    protected const CHILD_ID = '31803102100123';
    protected const FATHER_ID = '26001010112355';

    protected function setUp(): void
    {
        parent::setUp();
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id, 'name' => 'عيادة الأسرة', 'doctor_name' => 'د. هالة',
            'doctor_phone' => '01055500001', 'primary_color' => '#0284c7', 'slug' => 'family-clinic', 'status' => 'active',
        ]);
        $this->account = PatientGlobalProfile::create([
            'phone' => '01055550100', 'name' => 'سامح عماد محمد محمود', 'password' => bcrypt('secret123'),
            'birth_date' => '1990-05-15', 'gender' => 'male',
        ] + PatientGlobalProfile::identityAttributes(NationalId::TYPE_NATIONAL_ID, self::ADULT_ID));
        $this->file = Patient::create([
            'clinic_id' => $this->clinic->id, 'name' => 'سامح عماد محمد محمود', 'phone' => '01055550100',
            'password' => bcrypt('secret123'), 'global_profile_id' => $this->account->id,
        ]);
    }

    private function add(array $data)
    {
        return $this->actingAs($this->file, 'patient')->postJson('/mobile/profile/family-members', $data);
    }

    public function test_family_screen_opens_from_the_profile(): void
    {
        $this->actingAs($this->file, 'patient')->get('/mobile/profile?clinic_id='.$this->clinic->id)
            ->assertOk()->assertSee('/mobile/profile/family-members', false);
        $this->actingAs($this->file, 'patient')->get('/mobile/profile/family-members')
            ->assertOk()->assertSee('إضافة فرد من العائلة');
    }

    public function test_adult_member_needs_a_national_id_and_gets_birth_date_and_gender_from_it(): void
    {
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'birth_date' => '1960-01-01', 'gender' => 'male'])
            ->assertStatus(422)->assertJsonPath('errors.national_id', 'الرقم القومي مطلوب لمن عمره 16 سنة أو أكثر.');

        $this->add(['name' => 'عماد محمد', 'relationship' => 'father', 'national_id' => self::FATHER_ID])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['name']]);

        $res = $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])->assertCreated();
        $res->assertJsonPath('member.relationship', 'father')->assertJsonPath('member.has_national_id', true);

        $father = PatientGlobalProfile::where('national_id_hash', NationalId::hash('national_id', self::FATHER_ID))->sole();
        $this->assertTrue($father->isManagedOnly(), 'added by the family: no password');
        $this->assertNull($father->phone);
        $this->assertSame('1960-01-01', $father->birth_date->toDateString());
        $this->assertSame('male', $father->gender);
        $this->assertNotSame(self::FATHER_ID, $father->getRawOriginal('national_id'), 'stored encrypted');

        // The same person cannot be added twice.
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])
            ->assertStatus(422)->assertJsonPath('errors.national_id', 'الفرد ده مضاف بالفعل في عائلتك.');
    }

    public function test_child_can_be_added_without_national_id_then_add_it_later(): void
    {
        $this->add(['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'birth_date' => '2018-03-10'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['gender']]);

        $res = $this->add(['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'birth_date' => '2018-03-10', 'gender' => 'female'])
            ->assertCreated()->assertJsonPath('member.needs_national_id', true);
        $linkId = $res->json('member.link_id');

        $this->actingAs($this->file, 'patient')->get('/mobile/profile/family-members')
            ->assertSee('شهادة الميلاد');

        // A wrong birth date in the ID is refused.
        $this->actingAs($this->file, 'patient')->postJson("/mobile/profile/family-members/{$linkId}", ['national_id' => '31803112100121'])
            ->assertStatus(422);

        $this->actingAs($this->file, 'patient')->postJson("/mobile/profile/family-members/{$linkId}", ['national_id' => self::CHILD_ID])
            ->assertOk()->assertJsonPath('member.has_national_id', true);
    }

    public function test_cannot_add_yourself_an_app_account_or_another_familys_member(): void
    {
        $this->add(['name' => 'سامح عماد محمد محمود', 'relationship' => 'other', 'national_id' => self::ADULT_ID])
            ->assertStatus(422)->assertJsonPath('errors.national_id', 'ده رقمك القومي إنت.');

        PatientGlobalProfile::create(['phone' => '01055550200', 'name' => 'منى', 'password' => bcrypt('x12345678')]
            + PatientGlobalProfile::identityAttributes('national_id', self::FATHER_ID));
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])
            ->assertStatus(422)->assertJsonPath('errors.national_id', 'صاحب الرقم القومي ده عنده حساب في التطبيق. مينفعش تضيفه بنفسك.');

        // Another family added this child first: a second account cannot reach the child's file by typing the ID.
        $other = PatientGlobalProfile::create(['phone' => '01055550300', 'name' => 'أم', 'password' => bcrypt('x12345678')]);
        app(\App\Services\Patient\FamilyMemberService::class)->add($other, ['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'national_id' => self::CHILD_ID]);
        $this->add(['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'national_id' => self::CHILD_ID])
            ->assertStatus(422)->assertJsonPath('errors.national_id', 'الرقم القومي ده مسجل بالفعل في حساب عائلة تانية.');

        // Your own number is not the member's.
        $this->add(['name' => 'يوسف سامح عماد محمد', 'relationship' => 'son', 'birth_date' => '2016-01-01', 'gender' => 'male', 'phone' => '01055550100'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['phone']]);
    }

    public function test_one_family_cannot_touch_another_familys_members(): void
    {
        $linkId = $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])->json('member.link_id');

        $stranger = PatientGlobalProfile::create(['phone' => '01055550400', 'name' => 'غريب', 'password' => bcrypt('x12345678')]);
        $strangerFile = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'غريب', 'phone' => '01055550400', 'password' => bcrypt('x12345678'), 'global_profile_id' => $stranger->id]);

        $this->actingAs($strangerFile, 'patient')->deleteJson("/mobile/profile/family-members/{$linkId}")->assertNotFound();
        $this->actingAs($strangerFile, 'patient')->postJson("/mobile/profile/family-members/{$linkId}", ['phone' => '01055550401'])->assertStatus(422);
        $this->actingAs($strangerFile, 'patient')->get('/mobile/profile/family-members')->assertDontSee('عماد محمد محمود علي');
        $this->assertSame(1, PatientFamilyLink::active()->count());
    }

    public function test_removing_keeps_a_member_who_has_clinic_files_and_deletes_one_added_by_mistake(): void
    {
        $fatherLink = $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])->json('member.link_id');
        $mistakeLink = $this->add(['name' => 'يوسف سامح عماد محمد', 'relationship' => 'son', 'birth_date' => '2016-01-01', 'gender' => 'male'])->json('member.link_id');

        $father = PatientFamilyLink::find($fatherLink)->member;
        Patient::create(['clinic_id' => $this->clinic->id, 'name' => $father->name, 'global_profile_id' => $father->id]);

        $this->actingAs($this->file, 'patient')->deleteJson("/mobile/profile/family-members/{$fatherLink}")->assertOk();
        $this->actingAs($this->file, 'patient')->deleteJson("/mobile/profile/family-members/{$mistakeLink}")->assertOk();

        $this->assertNotNull(PatientGlobalProfile::find($father->id), 'medical records stay');
        $this->assertSame(0, PatientFamilyLink::active()->count());
        $this->assertSame(1, PatientGlobalProfile::whereNull('password')->count());

        // Removed by mistake: the same guardian can add the father back.
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])->assertCreated();
        $this->assertSame(1, PatientGlobalProfile::whereNull('password')->count());
    }

    public function test_guardian_is_reminded_every_three_days_to_add_a_childs_national_id(): void
    {
        $this->add(['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'birth_date' => '2018-03-10', 'gender' => 'female'])->assertCreated();

        $this->artisan('family:remind-national-ids')->assertSuccessful();
        $this->assertSame(0, MobilePatientNotification::count(), 'not on the day it was added');

        $this->travel(3)->days();
        $this->artisan('family:remind-national-ids')->assertSuccessful();
        $note = MobilePatientNotification::sole();
        $this->assertSame($this->file->id, $note->patient_id);
        $this->assertStringContainsString('ليلى', $note->title);
        $this->assertStringContainsString('شهادة الميلاد', $note->message);

        $this->travel(1)->days();
        $this->artisan('family:remind-national-ids')->assertSuccessful();
        $this->assertSame(1, MobilePatientNotification::count(), 'not again before 3 days');

        $this->travel(2)->days();
        $this->artisan('family:remind-national-ids')->assertSuccessful();
        $this->assertSame(2, MobilePatientNotification::count());

        $link = PatientFamilyLink::sole();
        app(\App\Services\Patient\FamilyMemberService::class)->update($this->account, $link->id, ['national_id' => self::CHILD_ID]);
        $this->travel(3)->days();
        $this->artisan('family:remind-national-ids')->assertSuccessful();
        $this->assertSame(2, MobilePatientNotification::count(), 'stops once the ID is added');
    }

    public function test_a_family_profile_cannot_log_in(): void
    {
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID, 'phone' => '01055550500'])->assertCreated();
        $this->withoutMiddleware([\Illuminate\Routing\Middleware\ThrottleRequests::class]);

        $this->postJson('/api/v1/auth/patient-login', ['phone' => '01055550500', 'password' => ''])->assertStatus(422);
        $this->postJson('/api/v1/auth/patient-login', ['phone' => '01055550500', 'password' => 'anything1'])->assertStatus(401);
    }
private function signUp(string $phone, string $name, string $nationalId)
    {
        $this->withoutMiddleware([\Illuminate\Routing\Middleware\ThrottleRequests::class, \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class]);
        config(['auth.otp_test_code' => '123456']);

        return $this->postJson('/api/v1/auth/patient-register-step1', [
            'phone' => $phone, 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms_accepted' => true,
            'id_document_type' => 'national_id', 'national_id' => $nationalId, 'name' => $name,
        ]);
    }

    private function finishSignUp(string $phone)
    {
        return $this->postJson('/api/v1/auth/patient-register-step2', ['phone' => $phone, 'otp_code' => '123456']);
    }

    public function test_a_family_member_signs_up_and_takes_over_their_own_file(): void
    {
        $linkId = $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID, 'phone' => '01055550600'])->json('member.link_id');
        $father = PatientFamilyLink::find($linkId)->member;
        $fatherFile = Patient::create(['clinic_id' => $this->clinic->id, 'name' => $father->name, 'global_profile_id' => $father->id]);

        $this->signUp('01055550600', 'عماد محمد محمود علي', self::FATHER_ID)->assertOk();
        $this->finishSignUp('01055550600')->assertOk();

        $father->refresh();
        $this->assertFalse($father->isManagedOnly(), 'now a real account');
        $this->assertSame(1, PatientGlobalProfile::where('national_id_hash', NationalId::hash('national_id', self::FATHER_ID))->count(), 'same profile, no copy');
        $this->assertSame($father->id, (int) $fatherFile->fresh()->global_profile_id);
        $this->assertSame('01055550600', $fatherFile->fresh()->phone);

        $link = PatientFamilyLink::find($linkId);
        $this->assertNotNull($link->member_independent_at);
        $this->assertFalse($link->guardian_sees_medical);
        $this->assertSame(PatientFamilyLink::STATUS_ACTIVE, $link->status, 'the guardian can still book for him');

        $notice = MobilePatientNotification::where('patient_id', $this->file->id)->where('type', 'family_member_independent')->sole();
        $this->assertStringContainsString('عماد', $notice->title);

        // He logs in with his own password; the guardian now sees "private" on his card.
        $this->postJson('/api/v1/auth/patient-login', ['phone' => '01055550600', 'password' => 'secret123'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->file, 'patient')->get('/mobile/profile/family-members')->assertSee('ملفه الطبي خاص بيه');
    }

    public function test_taking_over_needs_the_phone_on_the_family_profile(): void
    {
        $linkId = $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])->json('member.link_id');

        // Someone who knows the ID but signs up with another number gets nothing.
        $this->signUp('01055550700', 'عماد محمد محمود علي', self::FATHER_ID)
            ->assertStatus(400)->assertJsonPath('error_code', 'FAMILY_PROFILE_NEEDS_PHONE');

        // The guardian adds his number (their consent), then he can take it over.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->file, 'patient')->postJson("/mobile/profile/family-members/{$linkId}", ['phone' => '01055550700'])->assertOk();
        $this->signUp('01055550700', 'عماد محمد محمود علي', self::FATHER_ID)->assertOk();
    }

    public function test_wrong_id_on_a_family_number_and_children_under_16_cannot_take_over(): void
    {
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID, 'phone' => '01055550800'])->assertCreated();
        $this->signUp('01055550800', 'محمد أحمد محمود علي', self::ADULT_ID)->assertStatus(400);
        $this->signUp('01055550800', 'محمد أحمد محمود علي', '28001010112342')
            ->assertStatus(400)->assertJsonPath('error_code', 'FAMILY_PROFILE_ID_MISMATCH');

        $this->add(['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'national_id' => self::CHILD_ID, 'phone' => '01055550801'])->assertCreated();
        $this->signUp('01055550801', 'ليلى سامح عماد محمد', self::CHILD_ID)
            ->assertStatus(400)->assertJsonPath('error_code', 'FAMILY_PROFILE_TOO_YOUNG');
    }

    public function test_forgot_password_cannot_be_used_on_a_family_profile(): void
    {
        $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID, 'phone' => '01055550900'])->assertCreated();
        $result = app(\App\Services\Auth\UnifiedAuthService::class)->forgotPassword('01055550900', $this->clinic->id);
        $this->assertSame(0, \App\Models\PatientOtp::where('phone', '01055550900')->count(), json_encode($result, JSON_UNESCAPED_UNICODE));
    }

    public function test_an_independent_member_decides_what_the_guardian_sees(): void
    {
        $linkId = $this->add(['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID, 'phone' => '01055551000'])->json('member.link_id');
        $this->signUp('01055551000', 'عماد محمد محمود علي', self::FATHER_ID)->assertOk();
        $this->finishSignUp('01055551000')->assertOk();
        $father = PatientFamilyLink::find($linkId)->member;
        $fatherFile = Patient::create(['clinic_id' => $this->clinic->id, 'name' => $father->name, 'phone' => '01055551000', 'global_profile_id' => $father->id]);

        $this->app['auth']->forgetGuards();
        $this->actingAs($fatherFile, 'patient')->get('/mobile/profile/family-members')->assertSee('أسمح له يشوف ملفي الطبي');
        $this->actingAs($fatherFile, 'patient')->postJson("/mobile/profile/family-members/guardians/{$linkId}", ['sees_medical' => true])->assertOk();
        $this->assertTrue(PatientFamilyLink::find($linkId)->guardian_sees_medical);

        // The guardian cannot change it for him.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->file, 'patient')->postJson("/mobile/profile/family-members/guardians/{$linkId}", ['sees_medical' => false])->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->actingAs($fatherFile, 'patient')->postJson("/mobile/profile/family-members/guardians/{$linkId}", ['remove' => true])->assertOk();
        $this->assertSame(PatientFamilyLink::STATUS_REMOVED, PatientFamilyLink::find($linkId)->status);
    }
}
