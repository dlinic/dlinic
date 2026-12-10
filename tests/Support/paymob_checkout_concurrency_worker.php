<?php

declare(strict_types=1);

$basePath = dirname(__DIR__, 2);
require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$script, $barrier, $workerId, $appointmentId, $patientId] = $argv;

Illuminate\Support\Facades\Http::fake(function (Illuminate\Http\Client\Request $request) use ($barrier) {
    $counterPath = $barrier.'/provider-requests.json';
    $counter = fopen($counterPath, 'c+');
    if ($counter === false) {
        throw new RuntimeException('Could not open provider request counter.');
    }

    flock($counter, LOCK_EX);
    $contents = stream_get_contents($counter);
    $requests = $contents === '' ? [] : json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    $requests[] = ['path' => parse_url($request->url(), PHP_URL_PATH) ?: ''];
    ftruncate($counter, 0);
    rewind($counter);
    fwrite($counter, json_encode($requests, JSON_THROW_ON_ERROR));
    fflush($counter);
    flock($counter, LOCK_UN);
    fclose($counter);

    $path = parse_url($request->url(), PHP_URL_PATH) ?: '';
    if (str_ends_with($path, '/v1/intention/')) {
        // Keep the winner inside the critical section long enough for the other
        // process to attempt checkout while provider initiation is in flight.
        usleep(2_000_000);

        return Illuminate\Support\Facades\Http::response([
            'client_secret' => 'egy_csk_test_checkoutrace',
            'intention_order_id' => 88002001,
            'id' => 'intent_mysql_checkout_race',
            'payment_methods' => [['integration_id' => 1002, 'live' => false]],
        ], 201);
    }

    return Illuminate\Support\Facades\Http::response([], 404);
});

file_put_contents($barrier.'/ready-'.$workerId, 'ready', LOCK_EX);
$deadline = microtime(true) + 30;
while (! is_file($barrier.'/go') && microtime(true) < $deadline) {
    usleep(10_000);
}

if (! is_file($barrier.'/go')) {
    fwrite(STDERR, 'Start barrier timed out.');
    exit(2);
}

try {
    // A real checkout request gets its clinic from IdentifyTenant; without one, tenant queries find nothing.
    app(App\Services\Tenancy\TenantManager::class)->setTenantById(
        (int) Illuminate\Support\Facades\DB::table('appointments')->where('id', (int) $appointmentId)->value('clinic_id')
    );
    $patient = Modules\Patient\Models\Patient::withoutGlobalScopes()->findOrFail((int) $patientId);
    $result = app(Modules\Appointment\Services\AppointmentService::class)
        ->initiatePatientPayment((int) $appointmentId, $patient, 'card');

    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'statusCode' => (int) ($result['status_code'] ?? 500),
        'success' => (bool) ($result['success'] ?? false),
    ], JSON_THROW_ON_ERROR), LOCK_EX);
} catch (Throwable $exception) {
    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'exception' => get_class($exception),
        'message' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage());
    exit(1);
}
