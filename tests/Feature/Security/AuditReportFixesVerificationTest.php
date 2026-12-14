<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Events\Chat\MessageSent;
use App\Http\Middleware\IdentifyTenant;
use App\Jobs\Middleware\SetTenantContext;
use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Services\AppointmentService;
use Modules\Chat\Http\Requests\SendMessageRequest;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Patient;
use Modules\Patient\Models\Prescription;
use Modules\Payment\Models\Payment;
use Tests\TestCase;

class AuditReportFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createClinicFixtures(): array
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        $this->enableClinicFeatureKeys((int) $clinic->id, ['medical-chat', 'video-consultations']);
        $branchA = Branch::factory()->create(['clinic_id' => $clinic->id, 'status' => 'active']);
        $branchB = Branch::factory()->create(['clinic_id' => $clinic->id, 'status' => 'active']);
        $doctor = ClinicStaff::factory()->create([
            'clinic_id' => $clinic->id,
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $patient = Patient::factory()->create([
            'clinic_id' => $clinic->id,
        ]);

        return [$clinic, $branchA, $branchB, $doctor, $patient];
    }

    /**
     * Finding #1: Base64 total size is rejected before decoding in FormRequest & Controller.
     */
    public function test_finding_1_base64_attachments_exceeding_total_limit_rejected_before_decode(): void
    {
        $request = new SendMessageRequest;
        // 3 attachments x ~20MB decoded each (~26.7MB base64 each) = ~60MB > 50MB total limit
        $twentyMbBase64 = 'data:image/png;base64,'.str_repeat('A', 27_962_028);

        $input = [
            'attachments' => [
                ['data' => $twentyMbBase64, 'name' => 'a.png'],
                ['data' => $twentyMbBase64, 'name' => 'b.png'],
                ['data' => $twentyMbBase64, 'name' => 'c.png'],
            ],
        ];

        $request->merge($input);
        $validator = Validator::make($input, $request->rules(), $request->messages(), $request->attributes());
        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('attachments'));
    }

    /**
     * Finding #2: Cross-branch doctor slot_reservations unique index & deadlock -> 409 detection.
     */
    public function test_finding_2_slot_reservations_enforces_doctor_uniqueness_across_branches_and_classifies_deadlock(): void
    {
        [$clinic, $branchA, $branchB, $doctor] = $this->createClinicFixtures();
        $date = now()->addDays(2)->format('Y-m-d');

        $first = DB::table('slot_reservations')->insertOrIgnore([
            'clinic_id' => $clinic->id,
            'branch_id' => $branchA->id,
            'clinic_staff_id' => $doctor->id,
            'appointment_date' => $date,
            'start_time' => '10:00:00',
            'state' => 'held',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Same doctor, same date & start_time, DIFFERENT branch -> must be blocked by unique index!
        $second = DB::table('slot_reservations')->insertOrIgnore([
            'clinic_id' => $clinic->id,
            'branch_id' => $branchB->id,
            'clinic_staff_id' => $doctor->id,
            'appointment_date' => $date,
            'start_time' => '10:00:00',
            'state' => 'held',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);

        // Verify deadlock / lock-wait exceptions are classified as 409 conflicts (not 500)
        $service = app(AppointmentService::class);
        $method = new \ReflectionMethod($service, 'isBookingConflictException');
        $method->setAccessible(true);

        $pdoDeadlock = new \PDOException('SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock', 40001);
        $pdoDeadlock->errorInfo = ['40001', 1213, 'Deadlock found when trying to get lock'];
        $queryException = new QueryException('mysql', 'SELECT * FROM appointments FOR UPDATE', [], $pdoDeadlock);

        $this->assertTrue($method->invoke($service, $queryException));
        $this->assertFalse($method->invoke($service, new \RuntimeException('unrelated error')));
    }

    /**
     * Finding #3: TenantScope fails closed when no tenant and no central bypass;
     * SetTenantContext job middleware scopes and restores; portal routes carry IdentifyTenant.
     */
    public function test_finding_3_tenant_scope_fails_closed_and_job_middleware_restores_context(): void
    {
        [$clinicA, $branchA, , $doctorA, $patientA] = $this->createClinicFixtures();
        [$clinicB, $branchB, , $doctorB, $patientB] = $this->createClinicFixtures();

        $apptA = Appointment::withoutGlobalScopes()->create([
            'clinic_id' => $clinicA->id,
            'branch_id' => $branchA->id,
            'patient_id' => $patientA->id,
            'clinic_staff_id' => $doctorA->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);

        $apptB = Appointment::withoutGlobalScopes()->create([
            'clinic_id' => $clinicB->id,
            'branch_id' => $branchB->id,
            'patient_id' => $patientB->id,
            'clinic_staff_id' => $doctorB->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $manager = app(TenantManager::class);
        $manager->forget();

        // 1. No tenant & no central bypass -> MUST fail closed (0 rows)
        $this->assertNull(Appointment::find($apptA->id));
        $this->assertNull(Appointment::find($apptB->id));
        $this->assertSame(0, Appointment::count());

        // 2. With clinicA active -> sees ONLY clinicA
        $manager->setTenant($clinicA);
        $this->assertNotNull(Appointment::find($apptA->id));
        $this->assertNull(Appointment::find($apptB->id));

        // 3. With central bypass -> sees both
        $manager->forget();
        $manager->enableCentralBypass();
        $this->assertSame(2, Appointment::whereIn('id', [$apptA->id, $apptB->id])->count());

        // 4. SetTenantContext middleware scopes job to clinicB and restores clean state afterwards
        $manager->forget();
        $fakeJob = new class($clinicB->id) {
            public function __construct(public int $clinicId) {}
        };

        $seenIds = [];
        (new SetTenantContext)->handle($fakeJob, function () use (&$seenIds, $apptA, $apptB): void {
            $seenIds = Appointment::whereIn('id', [$apptA->id, $apptB->id])->pluck('id')->all();
        });

        $this->assertSame([$apptB->id], $seenIds);
        $this->assertFalse($manager->hasTenant());
        $this->assertFalse($manager->isCentralBypass());
    }

    /**
     * Finding #3 (Architecture): Every portal route must have IdentifyTenant in its middleware stack.
     */
    public function test_finding_3_all_portal_routes_have_tenant_middleware(): void
    {
        $portalPrefixes = [
            'mobile/',
            'api/v1/doctor/',
            'api/v1/patient/',
            'api/v1/chat/',
            'api/v1/appointments',
            'api/v1/payments',
        ];

        $router = app('router');
        $missing = [];

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            $isPortal = false;
            foreach ($portalPrefixes as $prefix) {
                if (str_starts_with($uri, $prefix)) {
                    $isPortal = true;
                    break;
                }
            }

            if (! $isPortal) {
                continue;
            }

            $gathered = $router->gatherRouteMiddleware($route);
            if (! in_array(IdentifyTenant::class, $gathered, true)) {
                $missing[] = implode('|', $route->methods()).' /'.$uri;
            }
        }

        $this->assertSame([], $missing, 'Portal routes missing IdentifyTenant middleware: '.implode(', ', $missing));
    }

    /**
     * Finding #4: Every scheduled task has onOneServer() and withoutOverlapping().
     */
    public function test_finding_4_all_scheduled_tasks_have_on_one_server_and_without_overlapping(): void
    {
        $schedule = app(Schedule::class);
        $events = $schedule->events();

        $this->assertNotEmpty($events, 'Expected scheduled events from routes/console.php');

        foreach ($events as $event) {
            $label = $event->command ?: ($event->description ?: 'closure');
            $this->assertTrue($event->onOneServer, "Scheduled task [{$label}] is missing ->onOneServer()");
            $this->assertTrue($event->withoutOverlapping, "Scheduled task [{$label}] is missing ->withoutOverlapping()");
        }
    }

    /**
     * Finding #5: Financial and medical history tables restrict hard deletion of patients.
     */
    public function test_finding_5_patient_hard_delete_is_restricted_when_financial_or_medical_records_exist(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }

        [$clinic, $branch, , $doctor, $patient] = $this->createClinicFixtures();

        $appointment = Appointment::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        Payment::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'amount' => 250.00,
            'status' => 'paid',
        ]);

        Prescription::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'title' => 'Rx #1',
            'file_path' => 'prescriptions/rx1.pdf',
        ]);

        LabReport::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'title' => 'CBC',
            'file_path' => 'labs/cbc.pdf',
        ]);

        ChatConversation::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
        ]);

        // Soft delete still works cleanly
        $patient->delete();
        $this->assertSoftDeleted('patients', ['id' => $patient->id]);

        // Hard delete (forceDelete) MUST be rejected by ON DELETE RESTRICT!
        $this->expectException(QueryException::class);
        $patient->forceDelete();
    }

    /**
     * Finding #6: Doctor slot composite index exists on appointments table.
     */
    public function test_finding_6_appointments_doctor_slot_index_exists(): void
    {
        $names = array_column(\Illuminate\Support\Facades\Schema::getIndexes('appointments'), 'name');

        $this->assertContains('appointments_doctor_slot_idx', $names);
    }

    /**
     * Finding #7: Multi-attachment chat upload is atomic (failed 2nd attachment saves & broadcasts nothing).
     */
    public function test_finding_7_multi_attachment_chat_send_is_atomic_on_failure(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class]);

        [$clinic, , , $doctor, $patient] = $this->createClinicFixtures();
        app(TenantManager::class)->setTenant($clinic);

        $conversation = ChatConversation::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
        ]);

        // Minimal 1x1 PNG
        $validPng = 'data:image/png;base64,'.base64_encode(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
        // Second attachment has disallowed .exe extension
        $invalidAttachment = 'data:application/octet-stream;base64,'.base64_encode('MZ-not-allowed');

        $token = $patient->createToken('test-device')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Clinic-ID' => (string) $clinic->id,
            'Accept' => 'application/json',
        ])->postJson("/api/v1/chat/conversations/{$conversation->id}/messages", [
            'attachments' => [
                ['data' => $validPng, 'name' => 'valid.png'],
                ['data' => $invalidAttachment, 'name' => 'malware.exe'],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertSame(0, ChatMessage::where('chat_conversation_id', $conversation->id)->count());
        Event::assertNotDispatched(MessageSent::class);
    }

    /**
     * Finding #8: Schema capability helpers cache results so no repeated schema queries run.
     */
    public function test_finding_8_appointment_service_caches_schema_checks(): void
    {
        AppointmentService::resetSchemaCache();
        $service = app(AppointmentService::class);
        $hasColumn = new \ReflectionMethod($service, 'hasColumnCached');
        $hasColumn->setAccessible(true);

        // Warm cache
        $this->assertTrue($hasColumn->invoke($service, 'appointments', 'idempotency_key'));
        $this->assertTrue($hasColumn->invoke($service, 'appointments', 'idempotency_fingerprint'));

        // Measure queries on subsequent calls -> MUST be 0!
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->assertTrue($hasColumn->invoke($service, 'appointments', 'idempotency_key'));
        $this->assertTrue($hasColumn->invoke($service, 'appointments', 'idempotency_fingerprint'));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $queries);
    }

    /**
     * Finding #9: Paymob clinic+doctor routes reject non-numeric IDs with 404 (not 500 TypeError).
     */
    public function test_finding_9_paymob_routes_reject_non_numeric_params_with_404(): void
    {
        $this->postJson('/api/v1/payments/paymob/webhook/1/abc')->assertStatus(404);
        $this->postJson('/api/v1/payments/paymob/webhook/abc/1')->assertStatus(404);
        $this->getJson('/api/v1/payments/paymob/response/1/abc')->assertStatus(404);
        $this->getJson('/api/v1/payments/paymob/response/abc/1')->assertStatus(404);
    }

    /**
     * Finding #10: Spoofed X-Native-App header cannot bypass real API auth.
     */
    public function test_finding_10_spoofed_native_app_header_does_not_bypass_auth(): void
    {
        $response = $this->withHeaders([
            'X-Native-App' => '1',
            'Accept' => 'application/json',
        ])->getJson('/api/v1/appointments');

        $response->assertStatus(401);
    }
}
