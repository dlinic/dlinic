<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\PaymentManager;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentPaymobSettlementMysqlTest extends TestCase
{
    use DatabaseMigrations;

    private const HMAC_SECRET = 'mysql_race_fake_paymob_hmac_only';

    protected function setUp(): void
    {
        // Needs its own config (shared database cache for cross-process locks), not the normal MySQL run.
        if ((string) (getenv('DB_CONNECTION') ?: '') !== 'mysql' || (string) (getenv('CACHE_STORE') ?: '') !== 'database') {
            $this->markTestSkipped('Run with tests/Support/phpunit.mysql-concurrency.xml and its isolated MySQL schema.');
        }

        parent::setUp();
    }

    public function test_concurrent_duplicate_processed_webhooks_apply_one_financial_effect(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('database', config('cache.default'));
        $this->assertSame(
            config('tenancy.central_connection', 'central'),
            config('cache.stores.database.lock_connection')
        );
        $this->assertTrue(Schema::hasTable('payment_webhook_logs'));

        $specialty = Specialty::create(['name' => 'تخصص اختبار تسوية', 'is_active' => true]);
        $clinic = Clinic::create([
            'name' => 'عيادة اختبار تسوية Paymob',
            'slug' => 'paymob-settlement-race-test',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'طبيب اختبار',
            'doctor_phone' => '01000000101',
            'primary_color' => '#1e3a8a',
        ]);
        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'Online payments test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'is_active' => true, 'price' => 0]
        );

        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'فرع اختبار التسوية',
            'phone' => '01000000101',
            'address' => 'اختبار محلي',
            'status' => 'active',
        ]);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'طبيب اختبار التسوية']);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'طبيب اختبار التسوية',
            'phone' => '01000000102',
            'password' => bcrypt('test-password'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض اختبار التسوية',
            'phone' => '01000000103',
            'password' => bcrypt('test-password'),
            'status' => 'active',
        ]);
        $service = Service::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'title' => 'كشف اختبار التسوية',
            'price' => 250,
            'is_active' => true,
        ]);

        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'enabled_methods' => ['card'],
                'verified_methods' => ['card'],
                'sandbox_api_key' => 'fake_mysql_race_api_key',
                'sandbox_secret_key' => 'egy_sk_test_mysqlrace',
                'sandbox_public_key' => 'egy_pk_test_mysqlrace',
                'sandbox_integration_id_card' => '1001',
                'sandbox_iframe_id' => '9001',
                'sandbox_hmac_secret' => self::HMAC_SECRET,
            ],
        ]);
        $gateway->refresh()->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $gateway->currentCredentialFingerprint(),
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:mysql-concurrency-test',
                (string) config('app.key')
            ),
        ])->save();

        $doctorGateway = app(PaymentManager::class)->forDoctor($doctor, 'paymob');
        $checkoutFingerprint = $doctorGateway->doctorCheckoutFingerprint('card');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $checkoutFingerprint);

        $orderId = 'PMB-MYSQL-RACE-'.bin2hex(random_bytes(8));
        $appointment = Appointment::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'service_id' => $service->id,
            'appointment_date' => now()->addDays(3)->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 0,
            'remaining_amount' => 0,
        ]);
        $payment = Payment::create([
            'clinic_id' => $clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'amount' => 250,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => $orderId,
            'gateway_response' => [
                'integration_id' => '1001',
                'gateway_mode' => 'sandbox_test',
                'doctor_checkout_fingerprint' => $checkoutFingerprint,
            ],
            'status' => 'pending',
        ]);

        $payload = [
            'amount_cents' => 25000,
            'created_at' => '2026-11-24T14:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => '99187001',
            'integration_id' => '1001',
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'true',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => $orderId],
            'owner' => '1',
            'pending' => 'false',
            'source_data' => ['pan' => '1234', 'sub_type' => 'Visa', 'type' => 'card'],
            'success' => 'true',
        ];
        $hmac = $this->computePaymobHmac($payload);
        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'paymob-settlement-race-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($barrier);
        file_put_contents($barrier.'/request.json', json_encode($payload, JSON_THROW_ON_ERROR), LOCK_EX);

        $processes = [];
        $workerEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_CENTRAL_DATABASE' => config('database.connections.central.database'),
            'DB_TENANT_DATABASE' => config('database.connections.tenant.database'),
            'TENANCY_CENTRAL_CONNECTION' => 'central',
            'TENANCY_TENANT_CONNECTION' => 'tenant',
            'TENANCY_MULTI_DATABASE' => 'false',
            'CACHE_STORE' => 'database',
            'DB_CACHE_LOCK_CONNECTION' => config('tenancy.central_connection', 'central'),
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'array',
        ];

        try {
            foreach ([1, 2] as $workerId) {
                $process = new Process([
                    PHP_BINARY,
                    base_path('tests/Support/paymob_webhook_concurrency_worker.php'),
                    $barrier,
                    (string) $workerId,
                    (string) $clinic->id,
                    (string) $doctor->id,
                    $hmac,
                ], base_path(), $workerEnvironment);
                $process->setTimeout(60);
                $process->start();
                $processes[] = $process;
            }

            $readyDeadline = microtime(true) + 45;
            while (microtime(true) < $readyDeadline
                && (! is_file($barrier.'/ready-1') || ! is_file($barrier.'/ready-2'))) {
                usleep(10000);
            }
            $this->assertFileExists($barrier.'/ready-1', 'First webhook worker did not reach the start barrier.');
            $this->assertFileExists($barrier.'/ready-2', 'Second webhook worker did not reach the start barrier.');
            file_put_contents($barrier.'/go', 'start', LOCK_EX);

            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            }

            $results = [];
            foreach ([1, 2] as $workerId) {
                $resultFile = $barrier.'/result-'.$workerId.'.json';
                $this->assertFileExists($resultFile, "Webhook worker {$workerId} did not write its result.");
                $results[] = json_decode((string) file_get_contents($resultFile), true, 512, JSON_THROW_ON_ERROR);
            }

            $this->assertSame([200, 200], array_column($results, 'statusCode'));
            $statuses = array_column($results, 'status');
            $this->assertCount(1, array_filter($statuses, static fn (?string $status): bool => $status === 'success'));
            $this->assertCount(1, array_filter($statuses, static fn (?string $status): bool => $status === 'duplicate_ignored'));

            $this->assertSame(1, Payment::withoutGlobalScopes()->whereKey($payment->id)->where('status', 'paid')->count());
            $this->assertSame('99187001', (string) $payment->fresh()->transaction_id);
            $this->assertSame('confirmed', $appointment->fresh()->status);
            $this->assertSame('paid', $appointment->fresh()->payment_status);
            $this->assertSame(250.0, (float) $appointment->fresh()->paid_amount);
            $this->assertSame(1, DB::table('payment_webhook_logs')
                ->where('clinic_id', $clinic->id)
                ->where('transaction_id', '99187001')
                ->where('status', 'processed')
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

    public function test_concurrent_checkout_initialization_creates_one_provider_order(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('database', config('cache.default'));
        $this->assertSame(
            config('tenancy.central_connection', 'central'),
            config('cache.stores.database.lock_connection')
        );

        $specialty = Specialty::create(['name' => 'تخصص اختبار بدء الدفع', 'is_active' => true]);
        $clinic = Clinic::create([
            'name' => 'عيادة اختبار بدء الدفع Paymob',
            'slug' => 'paymob-checkout-race-test',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'طبيب اختبار',
            'doctor_phone' => '01000000201',
            'primary_color' => '#1e3a8a',
        ]);
        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'Online payments checkout race test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'is_active' => true, 'price' => 0]
        );

        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'فرع اختبار بدء الدفع',
            'phone' => '01000000201',
            'address' => 'اختبار محلي',
            'status' => 'active',
        ]);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'طبيب اختبار بدء الدفع']);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'طبيب اختبار الدفع',
            'phone' => '01000000202',
            'password' => bcrypt('test-password'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض اختبار الدفع',
            'phone' => '01000000203',
            'email' => 'race.patient@example.test',
            'password' => bcrypt('test-password'),
            'status' => 'active',
        ]);
        $service = Service::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'title' => 'كشف اختبار بدء الدفع',
            'price' => 250,
            'is_active' => true,
        ]);
        $appointment = Appointment::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'service_id' => $service->id,
            'appointment_date' => now()->addDays(3)->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'payment_deadline_at' => now()->addHour(),
            'paid_amount' => 0,
            'remaining_amount' => 0,
        ]);

        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'enabled_methods' => ['card'],
                'verified_methods' => ['card'],
                'sandbox_api_key' => 'fake_checkout_race_api_key',
                'sandbox_secret_key' => 'egy_sk_test_checkoutrace',
                'sandbox_public_key' => 'egy_pk_test_checkoutrace',
                'sandbox_integration_id_card' => '1002',
                'sandbox_iframe_id' => '9002',
                'sandbox_hmac_secret' => self::HMAC_SECRET,
            ],
        ]);
        $gateway->refresh()->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $gateway->currentCredentialFingerprint(),
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:mysql-checkout-race-test',
                (string) config('app.key')
            ),
        ])->save();

        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'paymob-checkout-race-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($barrier);
        $processes = [];
        $workerEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_CENTRAL_DATABASE' => config('database.connections.central.database'),
            'DB_TENANT_DATABASE' => config('database.connections.tenant.database'),
            'TENANCY_CENTRAL_CONNECTION' => 'central',
            'TENANCY_TENANT_CONNECTION' => 'tenant',
            'TENANCY_MULTI_DATABASE' => 'false',
            'CACHE_STORE' => 'database',
            'DB_CACHE_LOCK_CONNECTION' => config('tenancy.central_connection', 'central'),
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'array',
        ];

        try {
            foreach ([1, 2] as $workerId) {
                $process = new Process([
                    PHP_BINARY,
                    base_path('tests/Support/paymob_checkout_concurrency_worker.php'),
                    $barrier,
                    (string) $workerId,
                    (string) $appointment->id,
                    (string) $patient->id,
                ], base_path(), $workerEnvironment);
                $process->setTimeout(60);
                $process->start();
                $processes[] = $process;
            }

            $readyDeadline = microtime(true) + 45;
            while (microtime(true) < $readyDeadline
                && (! is_file($barrier.'/ready-1') || ! is_file($barrier.'/ready-2'))) {
                usleep(10000);
            }
            $this->assertFileExists($barrier.'/ready-1', 'First checkout worker did not reach the start barrier.');
            $this->assertFileExists($barrier.'/ready-2', 'Second checkout worker did not reach the start barrier.');
            file_put_contents($barrier.'/go', 'start', LOCK_EX);

            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            }

            $results = [];
            foreach ([1, 2] as $workerId) {
                $resultFile = $barrier.'/result-'.$workerId.'.json';
                $this->assertFileExists($resultFile, "Checkout worker {$workerId} did not write its result.");
                $results[] = json_decode((string) file_get_contents($resultFile), true, 512, JSON_THROW_ON_ERROR);
            }

            $statusCodes = array_column($results, 'statusCode');
            sort($statusCodes);
            $this->assertSame([200, 409], $statusCodes, json_encode($results, JSON_THROW_ON_ERROR));
            $this->assertSame(1, Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('appointment_id', $appointment->id)
                ->where('gateway_name', 'paymob')
                ->count());

            $payment = Payment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('appointment_id', $appointment->id)
                ->firstOrFail();
            $this->assertSame('pending', $payment->status);
            $this->assertSame('ready', $payment->gateway_response['initiation_state'] ?? null);
            $this->assertNotEmpty($payment->attempt_reference);
            $this->assertNotEmpty($payment->paymob_order_id);
            $this->assertSame('pending', $appointment->fresh()->payment_status);

            $requestLog = json_decode((string) file_get_contents($barrier.'/provider-requests.json'), true, 512, JSON_THROW_ON_ERROR);
            $paths = array_column($requestLog, 'path');
            $this->assertCount(1, $paths, 'Exactly one doctor-scoped intention request must reach the provider.');
            $this->assertSame(1, count(array_filter($paths, static fn (string $path): bool => str_ends_with($path, '/v1/intention/'))));
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
            File::deleteDirectory($barrier);
        }
    }

    public function test_paymob_callback_and_reconciliation_overlap_settle_once(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('database', config('cache.default'));

        [$clinic, $doctor, $appointment, $payment, $payload, $hmac] = $this->createReconciliationFixture();
        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'paymob-reconciliation-race-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($barrier);
        file_put_contents($barrier.'/request.json', json_encode($payload, JSON_THROW_ON_ERROR), LOCK_EX);

        $workerEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_CENTRAL_DATABASE' => config('database.connections.central.database'),
            'DB_TENANT_DATABASE' => config('database.connections.tenant.database'),
            'TENANCY_CENTRAL_CONNECTION' => 'central',
            'TENANCY_TENANT_CONNECTION' => 'tenant',
            'TENANCY_MULTI_DATABASE' => 'false',
            'CACHE_STORE' => 'database',
            'DB_CACHE_LOCK_CONNECTION' => config('tenancy.central_connection', 'central'),
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'array',
        ];
        $webhookProcess = new Process([
            PHP_BINARY,
            base_path('tests/Support/paymob_webhook_concurrency_worker.php'),
            $barrier,
            'webhook',
            (string) $clinic->id,
            (string) $doctor->id,
            $hmac,
            '1000000',
        ], base_path(), $workerEnvironment);
        $reconciliationProcess = new Process([
            PHP_BINARY,
            base_path('tests/Support/paymob_reconciliation_concurrency_worker.php'),
            $barrier,
            'reconciliation',
            (string) $clinic->id,
        ], base_path(), $workerEnvironment);
        $processes = [$webhookProcess, $reconciliationProcess];
        foreach ($processes as $process) {
            $process->setTimeout(60);
            $process->start();
        }

        try {
            $readyDeadline = microtime(true) + 45;
            while (microtime(true) < $readyDeadline
                && (! is_file($barrier.'/ready-webhook') || ! is_file($barrier.'/ready-reconciliation'))) {
                usleep(10000);
            }
            $this->assertFileExists($barrier.'/ready-webhook', 'Webhook worker did not reach the start barrier.');
            $this->assertFileExists($barrier.'/ready-reconciliation', 'Reconciliation worker did not reach the start barrier.');
            file_put_contents($barrier.'/go', 'start', LOCK_EX);

            $inquiryDeadline = microtime(true) + 30;
            while (microtime(true) < $inquiryDeadline && ! is_file($barrier.'/inquiry-started')) {
                usleep(10000);
            }
            $this->assertFileExists($barrier.'/inquiry-started', 'Reconciliation did not issue provider inquiry against the pending attempt.');

            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            }

            $webhookResult = json_decode((string) file_get_contents($barrier.'/result-webhook.json'), true, 512, JSON_THROW_ON_ERROR);
            $reconciliationResult = json_decode((string) file_get_contents($barrier.'/result-reconciliation.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(200, $webhookResult['statusCode'] ?? null, json_encode($webhookResult, JSON_UNESCAPED_UNICODE));
            $this->assertSame(0, $reconciliationResult['exitCode'] ?? null);
            $this->assertSame('paid', $payment->fresh()->status);
            $this->assertSame('99187002', (string) $payment->fresh()->transaction_id);
            $this->assertSame('confirmed', $appointment->fresh()->status);
            $this->assertSame('paid', $appointment->fresh()->payment_status);
            $this->assertSame(250.0, (float) $appointment->fresh()->paid_amount);
            $this->assertSame(1, DB::table('payment_webhook_logs')
                ->where('clinic_id', $clinic->id)
                ->where('transaction_id', '99187002')
                ->where('status', 'processed')
                ->count());
            $this->assertSame(1, DB::table('payment_webhook_logs')
                ->where('clinic_id', $clinic->id)
                ->where('transaction_id', '99187002')
                ->where('event_type', 'RECONCILIATION')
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

    public function test_reconciliation_flags_a_late_capture_on_superseded_attempt_without_fulfilling_booking(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        [$clinic, $doctor, $appointment, $supersededPayment, $payload] = $this->createReconciliationFixture();
        $supersededPayment->forceFill([
            'status' => 'failed',
            'created_at' => now()->subMinutes(8),
            'updated_at' => now()->subMinutes(8),
        ])->save();
        $currentGateway = app(PaymentManager::class)->forDoctor($doctor, 'paymob');
        $currentAttempt = Payment::create([
            'clinic_id' => $clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $supersededPayment->patient_id,
            'amount' => 250,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-MYSQL-CURRENT-'.bin2hex(random_bytes(6)),
            'gateway_response' => [
                'integration_id' => '1003',
                'gateway_mode' => 'sandbox_test',
                'doctor_checkout_fingerprint' => $currentGateway->doctorCheckoutFingerprint('card'),
            ],
            'status' => 'pending',
        ]);
        $barrier = sys_get_temp_dir().DIRECTORY_SEPARATOR.'paymob-late-capture-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($barrier);
        file_put_contents($barrier.'/request.json', json_encode($payload, JSON_THROW_ON_ERROR), LOCK_EX);
        $workerEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('database.connections.mysql.database'),
            'DB_CENTRAL_DATABASE' => config('database.connections.central.database'),
            'DB_TENANT_DATABASE' => config('database.connections.tenant.database'),
            'TENANCY_CENTRAL_CONNECTION' => 'central',
            'TENANCY_TENANT_CONNECTION' => 'tenant',
            'TENANCY_MULTI_DATABASE' => 'false',
            'CACHE_STORE' => 'database',
            'DB_CACHE_LOCK_CONNECTION' => config('tenancy.central_connection', 'central'),
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'array',
        ];
        $process = new Process([
            PHP_BINARY,
            base_path('tests/Support/paymob_reconciliation_concurrency_worker.php'),
            $barrier,
            'late-capture-reconciliation',
            (string) $clinic->id,
        ], base_path(), $workerEnvironment);
        $process->setTimeout(60);
        $process->start();

        try {
            $readyDeadline = microtime(true) + 45;
            while (microtime(true) < $readyDeadline && ! is_file($barrier.'/ready-late-capture-reconciliation')) {
                usleep(10000);
            }
            $this->assertFileExists($barrier.'/ready-late-capture-reconciliation');
            file_put_contents($barrier.'/go', 'start', LOCK_EX);
            $process->wait();
            $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
            $this->assertFileExists($barrier.'/inquiry-started', 'The test worker must issue a mocked provider inquiry.');
            $reconciliationResult = json_decode((string) file_get_contents($barrier.'/result-late-capture-reconciliation.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(0, $reconciliationResult['exitCode'] ?? null);
        } finally {
            if ($process->isRunning()) {
                $process->stop(1);
            }
            File::deleteDirectory($barrier);
        }

        $supersededPayment->refresh();
        $currentAttempt->refresh();
        $appointment->refresh();
        $this->assertSame('disputed', $supersededPayment->status);
        $this->assertSame('99187002', (string) $supersededPayment->transaction_id);
        $this->assertTrue((bool) ($supersededPayment->gateway_response['late_capture_review']['recovery_required'] ?? false));
        $this->assertFalse((bool) ($supersededPayment->gateway_response['late_capture_review']['booking_fulfilled'] ?? true));
        $this->assertSame('pending', $currentAttempt->status);
        $this->assertSame('pending', $appointment->payment_status);
        $this->assertSame('pending', $appointment->status);
        $this->assertSame(0.0, (float) $appointment->paid_amount);
        $this->assertSame(0, DB::table('payment_webhook_logs')
            ->where('clinic_id', $clinic->id)
            ->where('transaction_id', '99187002')
            ->where('status', 'processed')
            ->count());
        $this->assertSame(1, DB::table('payment_webhook_logs')
            ->where('clinic_id', $clinic->id)
            ->where('transaction_id', '99187002')
            ->where('status', 'late_capture_review')
            ->count());
    }

    /** @return array{0: Clinic, 1: ClinicStaff, 2: \Modules\Appointment\Models\Appointment, 3: Payment, 4: array, 5: string} */
    private function createReconciliationFixture(): array
    {
        $specialty = Specialty::create(['name' => 'تخصص اختبار التسوية المتزامنة', 'is_active' => true]);
        $clinic = Clinic::create([
            'name' => 'عيادة اختبار تسوية Paymob متزامنة',
            'slug' => 'paymob-reconcile-race-test',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'طبيب اختبار',
            'doctor_phone' => '01000000301',
            'primary_color' => '#1e3a8a',
        ]);
        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'Online payments reconciliation race test', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'is_active' => true, 'price' => 0]
        );
        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'فرع اختبار التسوية المتزامنة',
            'phone' => '01000000301',
            'address' => 'اختبار محلي',
            'status' => 'active',
        ]);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'طبيب اختبار التسوية المتزامنة']);
        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'طبيب اختبار التسوية',
            'phone' => '01000000302',
            'password' => bcrypt('test-password'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض اختبار التسوية',
            'phone' => '01000000303',
            'email' => 'race.reconcile@example.test',
            'password' => bcrypt('test-password'),
            'status' => 'active',
        ]);
        $service = Service::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'title' => 'كشف اختبار التسوية المتزامنة',
            'price' => 250,
            'is_active' => true,
        ]);
        $appointment = Appointment::create([
            'clinic_id' => $clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'service_id' => $service->id,
            'appointment_date' => now()->addDays(3)->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 0,
            'remaining_amount' => 0,
        ]);
        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'enabled_methods' => ['card'],
                'verified_methods' => ['card'],
                'sandbox_api_key' => 'fake_reconcile_race_api_key',
                'sandbox_secret_key' => 'egy_sk_test_reconcilerace',
                'sandbox_public_key' => 'egy_pk_test_reconcilerace',
                'sandbox_integration_id_card' => '1003',
                'sandbox_iframe_id' => '9003',
                'sandbox_hmac_secret' => self::HMAC_SECRET,
            ],
        ]);
        $gateway->refresh()->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $gateway->currentCredentialFingerprint(),
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:mysql-reconciliation-race-test',
                (string) config('app.key')
            ),
        ])->save();

        $doctorGateway = app(PaymentManager::class)->forDoctor($doctor, 'paymob');
        $fingerprint = $doctorGateway->doctorCheckoutFingerprint('card');
        $orderId = 'PMB-MYSQL-RECONCILE-'.bin2hex(random_bytes(8));
        $payment = Payment::create([
            'clinic_id' => $clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'amount' => 250,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => $orderId,
            'transaction_id' => '99187002',
            'gateway_response' => [
                'integration_id' => '1003',
                'gateway_mode' => 'sandbox_test',
                'doctor_checkout_fingerprint' => $fingerprint,
            ],
            'status' => 'pending',
            'created_at' => now()->subMinutes(8),
            'updated_at' => now()->subMinutes(8),
        ]);

        $payload = [
            'amount_cents' => 25000,
            'created_at' => '2026-11-24T16:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => '99187002',
            'integration_id' => '1003',
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'true',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => $orderId],
            'owner' => '1',
            'pending' => 'false',
            'source_data' => ['pan' => '1234', 'sub_type' => 'Visa', 'type' => 'card'],
            'success' => 'true',
        ];

        return [$clinic, $doctor, $appointment, $payment, $payload, $this->computePaymobHmac($payload)];
    }

    private function computePaymobHmac(array $data): string
    {
        $string = ($data['amount_cents'] ?? '')
            .($data['created_at'] ?? '')
            .($data['currency'] ?? '')
            .($data['error_occured'] ?? '')
            .($data['has_parent_transaction'] ?? '')
            .($data['id'] ?? '')
            .($data['integration_id'] ?? '')
            .($data['is_3d_secure'] ?? '')
            .($data['is_auth'] ?? '')
            .($data['is_capture'] ?? '')
            .($data['is_refunded'] ?? '')
            .($data['is_standalone_payment'] ?? '')
            .($data['is_voided'] ?? '')
            .($data['order']['id'] ?? '')
            .($data['owner'] ?? '')
            .($data['pending'] ?? '')
            .($data['source_data']['pan'] ?? '')
            .($data['source_data']['sub_type'] ?? '')
            .($data['source_data']['type'] ?? '')
            .($data['success'] ?? '');

        return hash_hmac('sha512', $string, self::HMAC_SECRET);
    }
}
