<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Family\PatientFamilyLink;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\Patient\FamilyMemberService;
use App\Support\Family\FamilyAccess;
use App\Support\NationalId;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Tests\TestCase;

class FamilyBookingTest extends TestCase
{
    use RefreshDatabase;

    protected const FATHER_ID = '26001010112355';
    protected const CHILD_ID = '31803102100123';

    protected Clinic $clinic;
    protected Branch $branch;
    protected Service $service;
    protected ClinicStaff $doctor;
    protected PatientGlobalProfile $account;
    protected Patient $file;
    protected string $token;
    protected PatientFamilyLink $fatherLink;
    protected PatientFamilyLink $childLink;

    protected function setUp(): void
    {
        parent::setUp();
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id, 'name' => 'عيادة الأسرة', 'doctor_name' => 'د. هالة',
            'doctor_phone' => '01012349999', 'primary_color' => '#1e3a8a', 'slug' => 'family-booking', 'status' => 'active',
        ]);
        $feature = Feature::firstOrCreate(['key' => 'online-booking'], ['name' => 'Online booking', 'description' => 'x', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        ClinicFeature::updateOrCreate(['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id], ['is_enabled' => true, 'is_active' => true, 'price' => 0]);
        $this->branch = Branch::create(['clinic_id' => $this->clinic->id, 'name' => 'الفرع', 'phone' => '0225190000', 'address' => 'القاهرة', 'status' => 'active']);
        $role = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'طبيب', 'is_default' => true]);
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id, 'role_id' => $role->id, 'name' => 'د. هالة', 'phone' => '01012349999',
            'password' => bcrypt('Password123'), 'staff_type' => 'doctor', 'is_active' => true,
        ]);
        $this->service = Service::create(['clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'title' => 'كشف', 'price' => 200, 'is_active' => true]);
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
            Schedule::create(['branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctor->id, 'day_of_week' => $day,
                'start_time' => '08:00:00', 'end_time' => '22:00:00', 'slot_duration' => 30, 'is_active' => true]);
        }

        $this->account = PatientGlobalProfile::create(['phone' => '01055550100', 'name' => 'سامح عماد محمد محمود', 'password' => bcrypt('secret123')]);
        $this->file = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'سامح عماد محمد محمود', 'phone' => '01055550100', 'global_profile_id' => $this->account->id]);
        $this->token = $this->file->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;

        $family = app(FamilyMemberService::class);
        $this->fatherLink = PatientFamilyLink::findOrFail($family->add($this->account, ['name' => 'عماد محمد محمود علي', 'relationship' => 'father', 'national_id' => self::FATHER_ID])['member']['link_id']);
        $this->childLink = PatientFamilyLink::findOrFail($family->add($this->account, ['name' => 'ليلى سامح عماد محمد', 'relationship' => 'daughter', 'birth_date' => '2018-03-10', 'gender' => 'female'])['member']['link_id']);
    }

    private function book(array $extra, string $time = '10:30', ?string $token = null)
    {
        $this->app['auth']->forgetGuards(); // each call logs in with its own token

        return $this->withHeader('Authorization', 'Bearer '.($token ?? $this->token))
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'appointment_date' => Carbon::tomorrow()->toDateString(),
                'start_time' => $time,
                'service_id' => $this->service->id,
                'patient_name' => 'x', 'patient_phone' => '01055550100',
            ] + $extra);
    }

    public function test_booking_for_a_family_member_goes_on_their_own_file(): void
    {
        $res = $this->book(['family_link_id' => $this->fatherLink->id])->assertCreated();
        $appointment = Appointment::findOrFail($res->json('data.id'));

        $fatherFile = Patient::findOrFail($appointment->patient_id);
        $this->assertNotSame($this->file->id, $fatherFile->id);
        $this->assertSame((int) $this->fatherLink->member_profile_id, (int) $fatherFile->global_profile_id);
        $this->assertSame('عماد محمد محمود علي', $fatherFile->name);
        $this->assertNull($fatherFile->phone);
        $this->assertSame(NationalId::hash('national_id', self::FATHER_ID), $fatherFile->national_id_hash);
        $this->assertSame($this->file->id, (int) $appointment->booked_by_patient_id);

        // A second booking uses the same file; the account's own booking stays on its own file.
        $second = Appointment::findOrFail($this->book(['family_link_id' => $this->fatherLink->id], '11:00')->assertCreated()->json('data.id'));
        $this->assertSame($fatherFile->id, (int) $second->patient_id);
        $own = Appointment::findOrFail($this->book([], '11:30')->assertCreated()->json('data.id'));
        $this->assertSame($this->file->id, (int) $own->patient_id);
        $this->assertNull($own->booked_by_patient_id);
    }

    public function test_family_booking_is_only_for_your_own_family(): void
    {
        $stranger = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'غريب', 'phone' => '01055550999',
            'global_profile_id' => PatientGlobalProfile::create(['phone' => '01055550999', 'name' => 'غريب', 'password' => bcrypt('x12345678')])->id]);
        $strangerToken = $stranger->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;
        $this->book(['family_link_id' => $this->fatherLink->id], '10:30', $strangerToken)->assertForbidden();
        $this->assertSame(0, Appointment::count());
    }

    public function test_the_guardian_enters_a_members_online_consultation_room_and_strangers_cannot(): void
    {
        $childFile = app(FamilyMemberService::class)->clinicFileFor($this->childLink->member, $this->clinic->id);
        $start = now()->addMinutes(30);
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $childFile->id,
            'booked_by_patient_id' => $this->file->id, 'clinic_staff_id' => $this->doctor->id,
            'consultation_type' => 'video_call', 'appointment_date' => $start->toDateString(),
            'start_time' => $start->format('H:i:00'), 'end_time' => $start->copy()->addMinutes(20)->format('H:i:00'),
            'status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => 'cash',
        ]);
        $call = app(\Modules\VideoCall\Services\VideoCallBookingService::class)->createForAppointment($appointment);
        $rooms = app(\Modules\VideoCall\Services\VideoCallAuthorizationService::class);

        $access = $rooms->resolve($call, $this->file);
        $this->assertSame('patient', $access['role'] ?? null);

        $stranger = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'غريب', 'phone' => '01055550998',
            'global_profile_id' => PatientGlobalProfile::create(['phone' => '01055550998', 'name' => 'غريب', 'password' => bcrypt('x12345678')])->id]);
        $this->assertNull($rooms->resolve($call, $stranger));
        $this->assertSame('doctor', $rooms->resolve($call, $this->doctor)['role'] ?? null);
    }

    public function test_guardian_sees_and_cancels_the_members_booking_and_strangers_cannot(): void
    {
        $id = $this->book(['family_link_id' => $this->childLink->id])->assertCreated()->json('data.id');
        $appointment = Appointment::findOrFail($id);

        $this->assertTrue(FamilyAccess::canActOnAppointment($this->file, $appointment));
        $list = app(\App\Services\Booking\AppointmentService::class)->getPatientAppointments($this->file, $this->clinic->id);
        $item = collect($list['upcoming'])->firstWhere('id', $id) ?? collect($list['upcoming'])->first();
        $this->assertSame('ليلى سامح عماد محمد', $item['for_member']);

        $stranger = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'غريب', 'phone' => '01055550998',
            'global_profile_id' => PatientGlobalProfile::create(['phone' => '01055550998', 'name' => 'غريب', 'password' => bcrypt('x12345678')])->id]);
        $this->assertFalse(FamilyAccess::canActOnAppointment($stranger, $appointment));

        // Once removed from the family, the account no longer manages that file's bookings.
        $this->fatherLink->refresh();
        app(FamilyMemberService::class)->remove($this->account, $this->childLink->id);
        $this->assertFalse(FamilyAccess::canActOnAppointment($this->file->fresh(), $appointment->fresh()));
    }

    public function test_after_independence_the_guardian_keeps_only_the_bookings_they_made(): void
    {
        $id = $this->book(['family_link_id' => $this->fatherLink->id])->assertCreated()->json('data.id');
        $fatherFileId = (int) Appointment::findOrFail($id)->patient_id;
        $ownByFather = Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $fatherFileId,
            'service_id' => $this->service->id, 'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '15:00:00', 'end_time' => '15:30:00', 'status' => 'confirmed',
        ]);

        $this->fatherLink->update(['member_independent_at' => now(), 'guardian_sees_medical' => false]);

        $this->assertTrue(FamilyAccess::canActOnAppointment($this->file, Appointment::findOrFail($id)));
        $this->assertFalse(FamilyAccess::canActOnAppointment($this->file, $ownByFather));
    }

    public function test_a_clinic_file_already_holding_the_members_id_waits_for_reception_to_confirm(): void
    {
        $old = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'عماد محمد محمود علي', 'phone' => '01077770000']
            + Patient::identityAttributes('national_id', self::FATHER_ID));

        $id = $this->book(['family_link_id' => $this->fatherLink->id])->assertCreated()->json('data.id');
        $this->assertSame($old->id, (int) Appointment::findOrFail($id)->patient_id);
        $old->refresh();
        $this->assertSame((int) $this->fatherLink->member_profile_id, (int) $old->global_profile_id);
        $this->assertTrue((bool) ($old->notes['family_confirm_pending'] ?? false));
    }

    public function test_staff_see_whose_family_member_it_is_and_call_the_guardian_for_a_child(): void
    {
        $id = $this->book(['family_link_id' => $this->childLink->id])->assertCreated()->json('data.id');
        $childFile = Patient::findOrFail(Appointment::findOrFail($id)->patient_id);

        $this->assertSame('تبع سامح', FamilyAccess::guardianLabel($childFile));
        $this->assertSame('01055550100', FamilyAccess::contactPhone($childFile));
        $this->assertNull(FamilyAccess::guardianLabel($this->file));

        $events = $this->actingAs($this->doctor, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/mobile/doctor-admin/calendar/events?date='.Carbon::tomorrow()->toDateString())
            ->assertOk()->json('appointments');
        $row = collect($events)->firstWhere('id', $id);
        $this->assertSame('تبع سامح', $row['patient_family_label']);
        $this->assertSame('01055550100', $row['patient_phone']);
    }

    public function test_reception_typing_a_family_added_persons_id_must_confirm_it_is_them(): void
    {
        $result = app(\App\Services\Patient\PatientAccountLinker::class)
            ->accountForNewClinicFile($this->clinic->id, null, NationalId::hash('national_id', self::FATHER_ID));

        $this->assertSame((int) $this->fatherLink->member_profile_id, (int) $result['profile']->id);
        $this->assertTrue($result['needs_confirmation']);
    }
private function memberFile(PatientFamilyLink $link): Patient
    {
        return Patient::create(['clinic_id' => $this->clinic->id, 'name' => $link->member->name, 'global_profile_id' => $link->member_profile_id]);
    }

    public function test_guardian_opens_a_members_prescriptions_read_only(): void
    {
        $childFile = $this->memberFile($this->childLink);
        \Modules\Patient\Models\Prescription::create(['clinic_id' => $this->clinic->id, 'patient_id' => $childFile->id, 'doctor_id' => $this->doctor->id,
            'source' => 'doctor', 'title' => 'روشتة ليلى للبرد', 'prescription_date' => now()->toDateString(), 'file_path' => 'rx/a.pdf', 'file_name' => 'a.pdf', 'file_type' => 'pdf']);
        \Modules\Patient\Models\Prescription::create(['clinic_id' => $this->clinic->id, 'patient_id' => $this->file->id, 'doctor_id' => $this->doctor->id,
            'source' => 'doctor', 'title' => 'روشتة سامح للضغط', 'prescription_date' => now()->toDateString(), 'file_path' => 'rx/b.pdf', 'file_name' => 'b.pdf', 'file_type' => 'pdf']);

        $page = $this->actingAs($this->file, 'patient')->get("/mobile/profile/family-members/{$this->childLink->id}/prescriptions")->assertOk();
        $page->assertSee('روشتة ليلى للبرد')->assertDontSee('روشتة سامح للضغط')->assertSee('openPrescriptionUploadModal"]', false);

        // The account's own screen is unchanged.
        $this->actingAs($this->file, 'patient')->get('/mobile/profile/prescriptions')->assertOk()
            ->assertSee('روشتة سامح للضغط')->assertDontSee('روشتة ليلى للبرد');

        $this->assertContains($childFile->id, FamilyAccess::medicalPatientIds($this->file));
    }

    public function test_member_file_is_private_after_independence_and_for_strangers(): void
    {
        $fatherFile = $this->memberFile($this->fatherLink);
        $this->fatherLink->update(['member_independent_at' => now(), 'guardian_sees_medical' => false]);

        $this->actingAs($this->file, 'patient')->get("/mobile/profile/family-members/{$this->fatherLink->id}/prescriptions")
            ->assertRedirect('/mobile/profile/family-members');
        $this->assertNotContains($fatherFile->id, FamilyAccess::medicalPatientIds($this->file));

        // The member allows it again.
        $this->fatherLink->update(['guardian_sees_medical' => true]);
        $this->actingAs($this->file, 'patient')->get("/mobile/profile/family-members/{$this->fatherLink->id}/prescriptions")->assertOk();

        $stranger = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'غريب', 'phone' => '01055550997',
            'global_profile_id' => PatientGlobalProfile::create(['phone' => '01055550997', 'name' => 'غريب', 'password' => bcrypt('x12345678')])->id]);
        $this->actingAs($stranger, 'patient')->get("/mobile/profile/family-members/{$this->fatherLink->id}/prescriptions")->assertNotFound();
    }

    public function test_a_file_waiting_for_reception_stays_hidden_until_confirmed(): void
    {
        $old = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'عماد محمد محمود علي', 'phone' => '01077770001']
            + Patient::identityAttributes('national_id', self::FATHER_ID));
        $this->book(['family_link_id' => $this->fatherLink->id])->assertCreated();

        $this->actingAs($this->file, 'patient')->get("/mobile/profile/family-members/{$this->fatherLink->id}/medical-history")
            ->assertRedirect('/mobile/profile/family-members');
        $this->assertNotContains($old->id, FamilyAccess::medicalPatientIds($this->file));

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->doctor, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/doctor-admin/patients/{$old->id}/family-confirm", ['same' => true])->assertOk();
        $this->assertContains($old->id, FamilyAccess::medicalPatientIds($this->file));
    }

    public function test_reception_saying_it_is_someone_else_unlinks_the_file(): void
    {
        $old = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'عماد محمد محمود علي', 'phone' => '01077770002']
            + Patient::identityAttributes('national_id', self::FATHER_ID));
        $this->book(['family_link_id' => $this->fatherLink->id])->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->doctor, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/doctor-admin/patients/{$old->id}/family-confirm", ['same' => false])->assertOk();
        $this->assertNull($old->fresh()->global_profile_id);
        $this->assertNotContains($old->id, FamilyAccess::bookingPatientIds($this->file));
    }
private function note(Patient $file, string $type, ?int $appointmentId = null): \Modules\Notification\Models\MobilePatientNotification
    {
        return \Modules\Notification\Models\MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id, 'patient_id' => $file->id, 'type' => $type,
            'title' => 'تأكيد الحجز', 'message' => 'تم', 'icon' => 'event', 'color' => 'success',
            'action_url' => $appointmentId ? '/mobile/booking/appointment-details?appointment_id='.$appointmentId : null,
        ]);
    }

    private function guardianNotes()
    {
        return \Modules\Notification\Models\MobilePatientNotification::where('patient_id', $this->file->id)->get();
    }

    public function test_a_managed_members_news_reaches_the_guardian_naming_them(): void
    {
        $id = $this->book(['family_link_id' => $this->childLink->id])->assertCreated()->json('data.id');
        $childFile = Patient::findOrFail(Appointment::findOrFail($id)->patient_id);
        \Modules\Notification\Models\MobilePatientNotification::query()->delete();

        $this->note($childFile, 'appointment_confirmed', $id);
        $this->note($childFile, 'prescription_issued');
        $this->note($childFile, 'clinic_content');

        $titles = $this->guardianNotes()->pluck('title')->all();
        $this->assertCount(2, $titles);
        $this->assertStringStartsWith('لـ ليلى — ', $titles[0]);

        // Push: the guardian's phone is included for the member's news.
        \Modules\Notification\Models\DeviceToken::create(['tokenable_type' => Patient::class, 'tokenable_id' => $this->file->id, 'token' => 'guardian-token', 'platform' => 'android']);
        $this->assertContains('guardian-token', app(\Modules\Notification\Services\PushNotificationService::class)->getPatientTokens($childFile->id));
    }

    public function test_an_independent_members_news_follows_the_agreed_rules(): void
    {
        $byGuardian = $this->book(['family_link_id' => $this->fatherLink->id])->assertCreated()->json('data.id');
        $fatherFile = Patient::findOrFail(Appointment::findOrFail($byGuardian)->patient_id);
        $byFather = Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $fatherFile->id,
            'service_id' => $this->service->id, 'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '16:00:00', 'end_time' => '16:30:00', 'status' => 'confirmed',
        ]);
        $this->fatherLink->update(['member_independent_at' => now(), 'guardian_sees_medical' => false]);
        \Modules\Notification\Models\MobilePatientNotification::query()->delete();

        $this->note($fatherFile, 'appointment_confirmed', $byGuardian); // guardian booked it: both
        $this->note($fatherFile, 'appointment_confirmed', $byFather->id); // father's own booking: father only
        $this->note($fatherFile, 'prescription_issued'); // medical: father only
        $this->assertSame(1, $this->guardianNotes()->count());

        // Payment of the booking the guardian made goes to the guardian, not the father.
        $router = \App\Support\Family\FamilyNotificationRouter::class;
        $this->assertFalse($router::memberGets($fatherFile, $router::PAYMENT, Appointment::find($byGuardian)));
        $this->assertTrue($router::memberGets($fatherFile, $router::BOOKING, Appointment::find($byGuardian)));
        $this->assertTrue($router::memberGets($fatherFile, $router::PAYMENT, $byFather));

        // The father allows the guardian to follow his medical file.
        $this->fatherLink->update(['guardian_sees_medical' => true]);
        $this->note($fatherFile->fresh(), 'prescription_issued');
        $this->assertSame(2, $this->guardianNotes()->count());
    }
    public function test_the_booking_page_opens_with_the_follow_up_fee_for_a_returning_patient(): void
    {
        \Modules\Appointment\Models\ClinicAppointmentSetting::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $this->clinic->id], ['followup_fee' => 120, 'followup_window_days' => 14]
        );
        $open = fn () => $this->actingAs($this->file, 'patient')->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/booking?clinic_id='.$this->clinic->id)->assertOk();

        // No recent visit: the page carries no follow-up fee.
        $open()->assertSee('id="booking-initial-followup-fee" class="hidden" data-fee=""', false);

        Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $this->file->id,
            'clinic_staff_id' => $this->doctor->id, 'service_id' => $this->service->id,
            'appointment_date' => Carbon::yesterday()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '10:30:00',
            'status' => 'completed', 'payment_status' => 'paid', 'payment_method' => 'cash',
        ]);

        // Seen yesterday: the first day shown already comes at the follow-up fee.
        $open()->assertSee('data-fee="120"', false);
    }
}
