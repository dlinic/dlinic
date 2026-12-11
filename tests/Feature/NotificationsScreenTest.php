<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Notification\Models\MobilePatientNotification;
use Tests\TestCase;

class NotificationsScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'Modules/Notification/database/migrations/tenant/2026_10_29_000006_create_mobile_patient_notifications_table.php',
        ]);
    }

    public function test_authenticated_patient_can_open_notifications_center(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'عيادة اختبار التنبيهات']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $notification = MobilePatientNotification::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'type' => 'appointment',
            'title' => 'موعد كشف مؤكد',
            'message' => 'تم تأكيد موعدك بنجاح لدى العيادة.',
            'read_at' => null,
            'icon' => 'calendar_month',
            'color' => 'blue',
            'action_url' => '/mobile/booking/appointment-details',
            'action_label' => 'عرض الموعد',
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get(route('mobile.notifications'));

        $response->assertOk();
        $response->assertSee('مركز التنبيهات');
        $response->assertSee('موعد كشف مؤكد');
        $response->assertSee('تم تأكيد موعدك بنجاح');
        $response->assertSee('pt-safe-header');
    }

    public function test_patient_resolved_as_module_model_is_not_sent_back_to_login(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        // The patient access middleware may resolve the base module class, not App\Models\Patient.
        $modulePatient = \Modules\Patient\Models\Patient::withoutGlobalScopes()->findOrFail($patient->id);
        $this->assertNotInstanceOf(Patient::class, $modulePatient);

        $this->actingAs($modulePatient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get(route('mobile.notifications'))
            ->assertOk()
            ->assertSee('مركز التنبيهات');
    }

    public function test_patient_can_mark_notification_as_read(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $notification = MobilePatientNotification::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'type' => 'prescription',
            'title' => 'روشتة طبية جديدة',
            'message' => 'أصدر الطبيب روشتة علاجية جديدة.',
            'read_at' => null,
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->postJson(route('mobile.notifications.read', $notification->id));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_patient_can_mark_all_notifications_as_read(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        MobilePatientNotification::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'type' => 'store',
            'title' => 'طلب متجر',
            'message' => 'تم تجهيز طلبك في المتجر.',
            'read_at' => null,
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->postJson(route('mobile.notifications.read-all'));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('mobile_patient_notifications', [
            'patient_id' => $patient->id,
            'read_at' => null,
        ]);
    }

    public function test_store_filter_shows_only_when_the_store_is_on(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $open = fn () => $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get(route('mobile.notifications'));

        config(['dlinic.store_enabled' => false]);
        $open()->assertOk()->assertDontSee('data-filter="store"', false);

        config(['dlinic.store_enabled' => true]);
        $open()->assertOk()->assertSee('data-filter="store"', false);
    }
}
