<?php

declare(strict_types=1);

$basePath = dirname(__DIR__, 2);
require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$script, $barrier, $workerId, $clinicId] = $argv;

Illuminate\Support\Facades\Http::fake(function (Illuminate\Http\Client\Request $request) use ($barrier) {
    $path = parse_url($request->url(), PHP_URL_PATH) ?: '';
    if (str_ends_with($path, '/auth/tokens')) {
        return Illuminate\Support\Facades\Http::response(['token' => 'fake-reconciliation-auth-token'], 200);
    }

    if (preg_match('~/acceptance/transactions/99187002$~', $path) === 1) {
        file_put_contents($barrier.'/inquiry-started', 'started', LOCK_EX);
        // Keep an authenticated provider inquiry in flight while the callback
        // process tries to settle the same captured transaction.
        usleep(1_500_000);
        $payload = json_decode((string) file_get_contents($barrier.'/request.json'), true, 512, JSON_THROW_ON_ERROR);

        return Illuminate\Support\Facades\Http::response($payload, 200);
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
    $exitCode = Illuminate\Support\Facades\Artisan::call('payments:reconcile', [
        '--clinic' => (string) $clinicId,
        '--hours' => '48',
        '--buffer' => '0',
    ]);
    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'exitCode' => $exitCode,
        'output' => Illuminate\Support\Facades\Artisan::output(),
    ], JSON_THROW_ON_ERROR), LOCK_EX);
} catch (Throwable $exception) {
    file_put_contents($barrier.'/result-'.$workerId.'.json', json_encode([
        'exception' => get_class($exception),
        'message' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
    fwrite(STDERR, get_class($exception).': '.$exception->getMessage());
    exit(1);
}
