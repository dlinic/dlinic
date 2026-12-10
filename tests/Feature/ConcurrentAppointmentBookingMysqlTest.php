<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentAppointmentBookingMysqlTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        // Needs its own config (shared database cache for cross-process locks), not the normal MySQL run.
        if ((string) (getenv('DB_CONNECTION') ?: '') !== 'mysql' || (string) (getenv('CACHE_STORE') ?: '') !== 'database') {
            $this->markTestSkipped('Run with tests/Support/phpunit.mysql-concurrency.xml and its isolated MySQL schema.');
        }

        parent::setUp();
    }

    public function test_two_independent_mysql_workers_cannot_book_the_same_slot(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $this->assertSame('database', config('cache.default'), 'Cross-process cache locks must use a shared store.');
        $this->assertSame(
            config('tenancy.central_connection', 'central'),
            config('cache.stores.database.lock_connection'),
            'Cache locks must not follow the request-scoped tenant default connection.'
        );
        $this->assertTrue(Schema::hasTable('cache_locks'), 'The isolated MySQL schema must include Laravel cache locks.');

        $specialty = Specialty::create(['name' => 'تخصص اختبار التزامن', 'is_active' => true]);
        $clinic = Clinic::create([
            'name' => 'عيادة اختبار التزامن',
            'slug' => 'concurrency-test-clinic',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'طبيب اختبار',
            'doctor_phone' => '01000000001',
            'primary_color' => '#1e3a8a',
        ]);
        $feature = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'Online booking test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        $clinic->features()->syncWithoutDetaching([
            $feature->id => ['is_active' => true, 'is_enabled' => true, 'price' => 0],
        ]);

        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'فرع اختبار التزامن',
            'phone' => '01000000001',
            'address' => 'اختبار محلي',
            'status' => 'active',
        ]);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'طبيب اختبار']);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'طبيب اختبار',
            'phone' => '01000000001',
            'password' => bcrypt('test-password'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $patients = collect([1, 2])->map(fn (int $number) => Patient::create([
            'clinic_id' => $clinic->id,
            'name' => "مريض اختبار {$number}",
            'phone' => '0100000000'.(10 + $number),
            'password' => bcrypt('test-password'),
            'status' => 'active',
        ]));
        $service = Service::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'title' => 'كشف اختبار التزامن',
            'price' => 100,
            'is_active' => true,
        ]);

        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id' => $branch->id,
                'clinic_staff_id' => $doctor->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }

        $date = now()->addDays(3)->toDateString();
        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'clinic-booking-race-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($barrier);

        $processes = [];
        $workerEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_CENTRAL_DATABASE' => config('database.connections.central.database'),
            'DB_TENANT_DATABASE' => config('database.connections.tenant.database'),
            'TENANCY_MULTI_DATABASE' => 'false',
            'CACHE_STORE' => 'database',
            'DB_CACHE_LOCK_CONNECTION' => config('tenancy.central_connection', 'central'),
        ];
        try {
            foreach ($patients as $index => $patient) {
                $process = new Process([
                    PHP_BINARY,
                    base_path('tests/Support/booking_concurrency_worker.php'),
                    $barrier,
                    (string) ($index + 1),
                    (string) $clinic->id,
                    (string) $branch->id,
                    (string) $doctor->id,
                    (string) $patient->id,
                    (string) $service->id,
                    $date,
                ], base_path(), $workerEnvironment);
                $process->setTimeout(30);
                $process->start();
                $processes[] = $process;
            }

            $readyDeadline = microtime(true) + 20;
            while (microtime(true) < $readyDeadline
                && (! is_file($barrier.'/ready-1') || ! is_file($barrier.'/ready-2'))) {
                usleep(10000);
            }
            $this->assertFileExists($barrier.'/ready-1', 'First worker did not reach the start barrier.');
            $this->assertFileExists($barrier.'/ready-2', 'Second worker did not reach the start barrier.');
            file_put_contents($barrier.'/go', 'start', LOCK_EX);

            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            }

            $results = [];
            foreach ([1, 2] as $workerId) {
                $resultFile = $barrier.'/result-'.$workerId.'.json';
                $this->assertFileExists($resultFile, "Worker {$workerId} did not write its result.");
                $results[] = json_decode((string) file_get_contents($resultFile), true, 512, JSON_THROW_ON_ERROR);
            }

            $this->assertCount(1, array_filter($results, fn (array $result) => ($result['success'] ?? false) === true), json_encode($results));
            $this->assertCount(1, array_filter($results, fn (array $result) => ($result['success'] ?? true) === false), json_encode($results));
            $this->assertSame(1, DB::table('appointments')
                ->where('clinic_id', $clinic->id)
                ->where('branch_id', $branch->id)
                ->where('clinic_staff_id', $doctor->id)
                ->whereDate('appointment_date', $date)
                ->where('start_time', '14:00:00')
                ->where('end_time', '14:30:00')
                ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                ->count());
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
            File::deleteDirectory($barrier);
        }
    }
}
