<?php

declare(strict_types=1);

$basePath = dirname(__DIR__, 2);
require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$script, $barrier, $workerId, $clinicId, $branchId, $doctorId, $patientId, $serviceId, $date] = $argv;
file_put_contents($barrier.'/ready-'.$workerId, 'ready', LOCK_EX);

$deadline = microtime(true) + 20;
while (! is_file($barrier.'/go') && microtime(true) < $deadline) {
    usleep(10000);
}
if (! is_file($barrier.'/go')) {
    fwrite(STDERR, 'Start barrier timed out.');
    exit(2);
}

try {
    // A real booking request gets its clinic from IdentifyTenant; without one, tenant queries find nothing.
    app(App\Services\Tenancy\TenantManager::class)->setTenantById((int) $clinicId);
    $patient = App\Models\Patient::findOrFail((int) $patientId);
    $result = app(App\Services\Booking\AppointmentService::class)->bookAppointment([
        'clinic_id' => (int) $clinicId,
        'branch_id' => (int) $branchId,
        'clinic_staff_id' => (int) $doctorId,
        'patient_id' => (int) $patientId,
        'service_id' => (int) $serviceId,
        'appointment_date' => $date,
        'start_time' => '14:00',
        'end_time' => '14:30',
        'payment_method' => 'cash',
    ], $patient);

    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'success' => (bool) ($result['success'] ?? false),
        'status_code' => $result['status_code'] ?? null,
        'message' => $result['message'] ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
} catch (Throwable $exception) {
    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'success' => false,
        'exception' => get_class($exception),
        'message' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage());
    exit(1);
}
