<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\PaymentManager;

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
    echo json_encode(['success' => false, 'stage' => 'preflight', 'provider_calls_started' => false]).PHP_EOL;
    exit(2);
}
$host = strtolower((string) parse_url((string) config('services.paymob.base_url'), PHP_URL_HOST));
if (! in_array($host, ['accept.paymob.com', 'accept.paymob.com.eg'], true)) {
    echo json_encode(['success' => false, 'stage' => 'endpoint_guard', 'provider_calls_started' => false]).PHP_EOL;
    exit(2);
}

try {
    $result = app(PaymentManager::class)->forDoctorConfiguration($gateway)->testConnection();
} catch (Throwable $exception) {
    echo json_encode([
        'success' => false,
        'stage' => 'provider_probe',
        'error_type' => class_basename($exception),
        'credentials_logged' => false,
    ]).PHP_EOL;
    exit(3);
}

$verifiedChannels = array_values(array_intersect($result['verified_channels'] ?? [], ['card', 'wallet', 'cash']));
$expectedChannels = ['card', 'wallet'];
sort($verifiedChannels);
sort($expectedChannels);
$success = ($result['success'] ?? false) === true
    && ($result['integration_verified'] ?? false) === true
    && $verifiedChannels === $expectedChannels
    && is_string($result['merchant_ref'] ?? null)
    && preg_match('/^[a-f0-9]{64}$/', $result['merchant_ref']) === 1;

if (! $success) {
    echo json_encode([
        'success' => false,
        'stage' => 'provider_probe',
        'integration_verified' => (bool) ($result['integration_verified'] ?? false),
        'verified_channels' => $verifiedChannels,
        'message' => is_string($result['message'] ?? null) ? $result['message'] : 'Sandbox provider probe failed.',
        'credentials_logged' => false,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    exit(3);
}

$merchantRef = $result['merchant_ref'];
$duplicateMerchant = ClinicPaymentGateway::withoutGlobalScopes()
    ->where('gateway_name', 'paymob')
    ->where('verified_merchant_fingerprint', $merchantRef)
    ->where('id', '<>', $gateway->id)
    ->exists();
if ($duplicateMerchant) {
    echo json_encode([
        'success' => false,
        'stage' => 'merchant_isolation',
        'duplicate_merchant' => true,
        'verified_channels' => $verifiedChannels,
        'account_activated' => false,
    ]).PHP_EOL;
    exit(4);
}

try {
    $settings = $gateway->extra_settings ?? [];
    $settings['verified_methods'] = $verifiedChannels;
    $settings['enabled_methods'] = $expectedChannels;
    $fingerprint = $gateway->currentCredentialFingerprint();
    if (! is_string($fingerprint) || preg_match('/^[a-f0-9]{64}$/', $fingerprint) !== 1) {
        throw new RuntimeException('The credential fingerprint could not be verified.');
    }
    $gateway->forceFill([
        'extra_settings' => $settings,
        'test_verified_at' => now(),
        'verified_credential_fingerprint' => $fingerprint,
        'verified_merchant_fingerprint' => $merchantRef,
        'is_active' => true,
    ])->save();
    $gateway->refresh();
} catch (Throwable $exception) {
    echo json_encode([
        'success' => false,
        'stage' => 'persist_verification',
        'error_type' => class_basename($exception),
        'account_activated' => false,
        'credentials_logged' => false,
    ]).PHP_EOL;
    exit(5);
}

echo json_encode([
    'success' => $gateway->isSandboxVerified(),
    'verified_channels' => $verifiedChannels,
    'account_active' => (bool) $gateway->is_active,
    'sandbox_verified' => $gateway->isSandboxVerified(),
    'payment_was_charged' => false,
    'provider_test_order_created' => true,
    'cash_available' => false,
    'merchant_fingerprint_is_unique' => true,
    'credentials_logged' => false,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
