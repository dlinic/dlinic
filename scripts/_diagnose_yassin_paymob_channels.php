<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicPaymentGateway;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => database_path('database.sqlite'),
]);
DB::purge('sqlite');
$gateway = ClinicPaymentGateway::withoutGlobalScopes()
    ->where('id', 502)
    ->where('clinic_id', 4)
    ->where('clinic_staff_id', 4)
    ->where('gateway_name', 'paymob')
    ->first();
if (! $gateway || ! $gateway->isSandboxConfigured() || app()->isProduction()) {
    echo json_encode(['success' => false, 'preflight_passed' => false, 'provider_calls_started' => false]).PHP_EOL;
    exit(2);
}
$host = strtolower((string) parse_url((string) config('services.paymob.base_url'), PHP_URL_HOST));
if (! in_array($host, ['accept.paymob.com', 'accept.paymob.com.eg'], true)) {
    echo json_encode(['success' => false, 'preflight_passed' => false, 'provider_calls_started' => false]).PHP_EOL;
    exit(2);
}
$settings = $gateway->extra_settings ?? [];
$results = [];
foreach (['card', 'wallet'] as $channel) {
    $oneChannel = $settings;
    foreach (['card', 'wallet', 'cash'] as $candidate) {
        if ($candidate !== $channel) {
            $oneChannel['sandbox_integration_id_'.$candidate] = null;
        }
    }
    try {
        $result = app(PaymobGateway::class)->setCredentials([
            'mode' => 'sandbox_test',
            'currency' => $gateway->currency ?: 'EGP',
            'sandbox_api_key' => $settings['sandbox_api_key'] ?? null,
            'sandbox_hmac_secret' => $settings['sandbox_hmac_secret'] ?? null,
            'sandbox_iframe_id' => $settings['sandbox_iframe_id'] ?? null,
            'sandbox_integration_id_'.$channel => $settings['sandbox_integration_id_'.$channel] ?? null,
            'extra_settings' => $oneChannel,
        ])->testConnection();
        $results[$channel] = [
            'verified' => ($result['success'] ?? false) === true
                && ($result['integration_verified'] ?? false) === true
                && in_array($channel, $result['verified_channels'] ?? [], true),
            'message' => is_string($result['message'] ?? null) ? $result['message'] : null,
        ];
    } catch (Throwable $exception) {
        $results[$channel] = ['verified' => false, 'error_type' => class_basename($exception)];
    }
}
echo json_encode([
    'success' => ($results['card']['verified'] ?? false) && ($results['wallet']['verified'] ?? false),
    'results' => $results,
    'payment_charged' => false,
    'provider_test_orders_may_exist' => true,
    'database_configuration_changed' => false,
    'credentials_logged' => false,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
