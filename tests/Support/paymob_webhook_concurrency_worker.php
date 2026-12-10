<?php

declare(strict_types=1);

$basePath = dirname(__DIR__, 2);
require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$script, $barrier, $workerId, $clinicId, $doctorId, $hmac] = $argv;
$startDelayMicros = (int) ($argv[6] ?? 0);
file_put_contents($barrier.'/ready-'.$workerId, 'ready', LOCK_EX);

$deadline = microtime(true) + 30;
while (! is_file($barrier.'/go') && microtime(true) < $deadline) {
    usleep(10000);
}

if (! is_file($barrier.'/go')) {
    fwrite(STDERR, 'Start barrier timed out.');
    exit(2);
}

try {
    if ($startDelayMicros > 0) {
        usleep($startDelayMicros);
    }

    $payload = json_decode((string) file_get_contents($barrier.'/request.json'), true, 512, JSON_THROW_ON_ERROR);
    $uri = "/api/v1/payments/paymob/webhook/{$clinicId}/{$doctorId}?hmac=".rawurlencode($hmac);
    $request = Illuminate\Http\Request::create(
        $uri,
        'POST',
        [],
        [],
        [],
        ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'],
        json_encode(['obj' => $payload], JSON_THROW_ON_ERROR),
    );
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle($request);
    $responseBody = json_decode($response->getContent(), true);
    $kernel->terminate($request, $response);

    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'statusCode' => $response->getStatusCode(),
        'status' => $responseBody['status'] ?? null,
        // Shown in the test's failure message when the webhook breaks.
        'error' => $response->getStatusCode() >= 500 ? substr((string) $response->getContent(), 0, 3000) : null,
    ], JSON_THROW_ON_ERROR), LOCK_EX);
} catch (Throwable $exception) {
    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'exception' => get_class($exception),
        'message' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage());
    exit(1);
}
