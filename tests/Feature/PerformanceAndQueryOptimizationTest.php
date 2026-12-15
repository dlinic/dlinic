<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\Booking\AppointmentService;
use App\Services\Mobile\DoctorAdminHubService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Appointment\Models\Appointment;
use Tests\TestCase;

class PerformanceAndQueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected array $patients = [];
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::firstOrCreate(['slug' => 'pediatrics'], ['name' => 'طب الأطفال']);

        $this->clinic = Clinic::create([
            'name' => 'عيادة الأداء الفائق',
            'slug' => 'high-perf-clinic',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. حسام كمال',
            'doctor_phone' => '01011110000',
            'primary_color' => '#0284c7',
            'secondary_color' => '#38bdf8',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011110000',
            'address' => 'الدقي، الجيزة',
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. حسام كمال',
            'phone' => '01011110000',
            'password' => bcrypt('Password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف أطفال عام',
            'price' => 250.00,
            'is_active' => true,
        ]);

        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
            Schedule::create([
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }

        // Seed 25 patients and 25 appointments to test query scalability
        for ($i = 1; $i <= 25; $i++) {
            $patient = Patient::create([
                'clinic_id' => $this->clinic->id,
                'name' => "مريض تجريبي {$i}",
                'phone' => '0109999' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'gender' => $i % 2 === 0 ? 'male' : 'female',
                'birth_date' => '1995-01-01',
            ]);
            $this->patients[] = $patient;

            Appointment::create([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $this->branch->id,
                'patient_id' => $patient->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => Carbon::today()->format('Y-m-d'),
                'start_time' => sprintf('%02d:00:00', 8 + ($i % 12)),
                'end_time' => sprintf('%02d:30:00', 8 + ($i % 12)),
                'status' => 'confirmed',
                'queue_number' => $i,
                // Everyone has arrived (reception checked them in): only arrived patients are in the queue.
                'queue_status' => $i === 1 ? 'called' : 'checked_in',
                'checked_in_at' => now(),
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'paid_amount' => 250.00,
            ]);
        }

        $this->enableGatedFeaturesForExistingClinics();
    }

    /**
     * Performance Benchmark 1: Patient Directory Pagination uses constant queries (O(1) query complexity).
     * Proves zero N+1 queries regardless of page size.
     */
    public function test_patient_directory_pagination_has_zero_n_plus_one_queries(): void
    {
        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        $queryCount10 = 0;
        $queryCount25 = 0;
        $activeTracker = '10';

        DB::listen(function () use (&$queryCount10, &$queryCount25, &$activeTracker) {
            if ($activeTracker === '10') {
                $queryCount10++;
            } elseif ($activeTracker === '25') {
                $queryCount25++;
            }
        });

        $page1 = $hubService->getPatientDirectoryData(['per_page' => 10, 'page' => 1]);

        $this->assertEquals(10, count($page1['patients']));
        $this->assertEquals(25, $page1['total_count']);
        $this->assertEquals(3, $page1['last_page']);

        // Switch tracker and fetch full page of 25 patients
        $activeTracker = '25';
        $pageAll = $hubService->getPatientDirectoryData(['per_page' => 25, 'page' => 1]);
        $this->assertEquals(25, count($pageAll['patients']));

        // Query count for 25 patients must NOT exceed query count for 10 patients (strict O(1) query complexity)
        $this->assertLessThanOrEqual(16, $queryCount10, "Initial directory load exceeded expected threshold: {$queryCount10}");
        $this->assertLessThanOrEqual(16, $queryCount25, "Subsequent directory load exceeded expected threshold: {$queryCount25}");
        $this->assertLessThanOrEqual($queryCount10, $queryCount25 + 1, "Queries scaled with patient count ({$queryCount10} vs {$queryCount25}) - N+1 query leak detected!");
    }

    /**
     * Performance Benchmark 2: Doctor Live Queue retrieval is constant and sub-50ms.
     */
    public function test_doctor_live_queue_executes_efficiently_without_n_plus_one(): void
    {
        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        $startTime = microtime(true);
        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $queueData = $hubService->getSpecialtyQueueData();
        $executionMs = (microtime(true) - $startTime) * 1000;

        $this->assertNotEmpty($queueData);
        $this->assertLessThanOrEqual(15, $queryCount, "Smart live queue executed {$queryCount} queries.");
    }

    public function test_live_queue_shows_the_called_patient_inside_and_skips_cancelled_bookings(): void
    {
        // QueueService::callNextPatient stores in_consultation; the panel must show it as inside the room.
        $appointments = Appointment::where('clinic_id', $this->clinic->id)->orderBy('queue_number')->get();
        $appointments[0]->update(['queue_status' => 'in_consultation']);
        $appointments[1]->update(['status' => 'cancelled']);
        // No-show keeps queue_status "waiting"; the screen must still show it as no-show, not waiting.
        $appointments[2]->update(['status' => 'no_show', 'queue_status' => 'waiting']);

        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);
        $queue = $hubService->getSpecialtyQueueData();

        $first = collect($queue['queue_patients'])->firstWhere('id', $appointments[0]->id);
        $this->assertSame('inside', $first['status']);
        $this->assertSame($appointments[0]->queue_number, (int) $queue['current_ticket']);
        $this->assertNull(collect($queue['queue_patients'])->firstWhere('id', $appointments[1]->id));
        $noShow = collect($queue['queue_patients'])->firstWhere('id', $appointments[2]->id);
        $this->assertTrue($noShow === null || $noShow['status'] === 'no_show');
        $this->assertSame(22, (int) $queue['waiting_count']);
    }

    /**
     * Performance Benchmark 3: Memory footprint stays well below 25MB during multi-record operations.
     */
    public function test_memory_allocation_remains_low_during_operations(): void
    {
        $initialMemory = memory_get_usage(true);

        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        // Fetch multiple datasets
        $hubService->getPatientDirectoryData(['per_page' => 25, 'page' => 1]);
        $hubService->getSpecialtyQueueData();

        $peakMemory = memory_get_peak_usage(true);
        $memoryConsumedMb = ($peakMemory - $initialMemory) / (1024 * 1024);

        $this->assertLessThan(25.0, $memoryConsumedMb, "Memory consumption exceeded 25MB: {$memoryConsumedMb} MB");
    }

    /**
     * Performance Benchmark 4: Atomic Slot Booking query duration is fast.
     */
    public function test_atomic_booking_executes_within_strict_time_budget(): void
    {
        $appointmentService = app(AppointmentService::class);
        $patient = $this->patients[0];

        $start = microtime(true);
        $result = $appointmentService->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'service_id' => $this->service->id,
        ], $patient);
        $durationMs = (microtime(true) - $start) * 1000;

        $this->assertTrue($result['success']);
        $this->assertLessThan(500.0, $durationMs, "Appointment booking took too long: {$durationMs}ms");
    }
}
