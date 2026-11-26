<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Payment\Models\ClinicPaymentGateway;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => database_path('database.sqlite'),
]);
DB::purge('sqlite');

$doctor = ClinicStaff::query()
    ->whereKey(4)
    ->where('clinic_id', 4)
    ->where('staff_type', 'doctor')
    ->first();
if (! $doctor || $doctor->name !== 'د. ياسين الشريف') {
    throw new RuntimeException('The authorized doctor record was not found in the target SQLite database.');
}

$gateway = ClinicPaymentGateway::withoutGlobalScopes()
    ->where('clinic_id', 4)
    ->where('clinic_staff_id', 4)
    ->where('gateway_name', 'paymob')
    ->first();
if (! $gateway || (int) $gateway->id !== 502) {
    throw new RuntimeException('The expected doctor-scoped Paymob row was not found.');
}

$profile = [
    'sandbox_api_key' => env('PAYMOB_API_KEY'),
    'sandbox_hmac_secret' => env('PAYMOB_HMAC_SECRET'),
    'sandbox_iframe_id' => env('PAYMOB_IFRAME_ID'),
    'sandbox_integration_id_card' => env('PAYMOB_INTEGRATION_ID_CARD'),
    'sandbox_integration_id_wallet' => env('PAYMOB_INTEGRATION_ID_WALLET'),
];
foreach ($profile as $field => $value) {
    if (! is_string($value) || trim($value) === '') {
        throw new RuntimeException('A required Paymob Sandbox field is absent; no credentials were stored.');
    }
}
foreach (['sandbox_iframe_id', 'sandbox_integration_id_card', 'sandbox_integration_id_wallet'] as $field) {
    if (! ctype_digit(trim((string) $profile[$field]))) {
        throw new RuntimeException('A Paymob integration identifier is not numeric; no credentials were stored.');
    }
}
$host = strtolower((string) parse_url((string) config('services.paymob.base_url'), PHP_URL_HOST));
if (! in_array($host, ['accept.paymob.com', 'accept.paymob.com.eg'], true)) {
    throw new RuntimeException('Paymob endpoint is not on the approved provider host; no credentials were stored.');
}

$settings = $gateway->extra_settings ?? [];
$settings['mode'] = 'sandbox_test';
$settings['sandbox_api_key'] = trim((string) $profile['sandbox_api_key']);
$settings['sandbox_hmac_secret'] = trim((string) $profile['sandbox_hmac_secret']);
$settings['sandbox_iframe_id'] = trim((string) $profile['sandbox_iframe_id']);
$settings['sandbox_integration_id_card'] = trim((string) $profile['sandbox_integration_id_card']);
$settings['sandbox_integration_id_wallet'] = trim((string) $profile['sandbox_integration_id_wallet']);
unset($settings['sandbox_integration_id_cash'], $settings['verified_methods']);
$settings['enabled_methods'] = ['card', 'wallet'];

$gateway->forceFill([
    'api_key' => null,
    'hmac_secret' => null,
    'integration_id_card' => null,
    'integration_id_wallet' => null,
    'iframe_id' => null,
    'currency' => 'EGP',
    'extra_settings' => $settings,
    'is_active' => false,
    'test_verified_at' => null,
    'verified_credential_fingerprint' => null,
    'verified_merchant_fingerprint' => null,
]);
try {
    $gateway->save();
} catch (Throwable $exception) {
    echo json_encode([
        'success' => false,
        'stage' => 'persist',
        'error_type' => class_basename($exception),
        'credentials_written' => false,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
    exit(2);
}

$gateway->refresh();
$raw = DB::connection('sqlite')->table('clinic_payment_gateways')->where('id', 502)->value('extra_settings');
$raw = json_decode((string) $raw, true) ?: [];
$decryptable = [];
foreach (['sandbox_api_key', 'sandbox_hmac_secret'] as $field) {
    try {
        $decrypted = Crypt::decryptString((string) ($raw[$field] ?? ''));
        $decryptable[$field] = $decrypted !== ''
            && hash_equals(hash('sha256', $decrypted), hash('sha256', trim((string) $profile[$field])));
    } catch (Throwable) {
        $decryptable[$field] = false;
    }
}

echo json_encode([
    'target_doctor_id' => (int) $doctor->id,
    'target_clinic_id' => (int) $doctor->clinic_id,
    'gateway_row_id' => (int) $gateway->id,
    'mode' => $gateway->extra_settings['mode'] ?? null,
    'sandbox_configured' => $gateway->isSandboxConfigured(),
    'active_before_provider_verification' => (bool) $gateway->is_active,
    'encrypted_fields_match_source' => $decryptable,
    'card_wallet_enabled' => $gateway->extra_settings['enabled_methods'] === ['card', 'wallet'],
    'cash_integration_available' => is_string(env('PAYMOB_INTEGRATION_ID_CASH')) && trim((string) env('PAYMOB_INTEGRATION_ID_CASH')) !== '',
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
