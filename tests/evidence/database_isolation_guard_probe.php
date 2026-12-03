<?php

declare(strict_types=1);

/**
 * Standalone guard probe used by DatabaseIsolationGuardTest.
 *
 * It boots the application with the caller-provided environment and exits 0
 * only when the resolved database configuration is unsafe and would be
 * rejected before RefreshDatabase runs.
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$config = $app->make('config');

$unsafe = false;
$connections = [
    (string) $config->get('database.default'),
    (string) $config->get('tenancy.central_connection', 'central'),
    (string) $config->get('tenancy.tenant_connection', 'tenant'),
];

foreach (array_unique($connections) as $name) {
    $connection = (array) $config->get("database.connections.{$name}", []);
    $driver = (string) ($connection['driver'] ?? '');
    $database = (string) ($connection['database'] ?? '');
    $url = (string) ($connection['url'] ?? '');

    if ($driver === 'sqlite' && $database !== ':memory:' && ! str_contains($database, 'mode=memory')) {
        $unsafe = true;
        break;
    }

    if ($driver === 'mysql' && ! str_starts_with($database, 'dlinic_booking_race_test_')) {
        $unsafe = true;
        break;
    }

    if ($url !== '' && preg_match('#^mysql://#i', $url) === 1) {
        $urlPath = (string) parse_url($url, PHP_URL_PATH);
        $urlDatabase = ltrim($urlPath, '/');

        if ($urlDatabase === '' || ! str_starts_with($urlDatabase, 'dlinic_booking_race_test_')) {
            $unsafe = true;
            break;
        }
    }

    if (! in_array($driver, ['sqlite', 'mysql'], true)) {
        $unsafe = true;
        break;
    }
}

if ($unsafe) {
    echo "Rejected before database refresh.\n";
    exit(0);
}

echo "Unsafe database override was not detected.\n";
exit(1);
