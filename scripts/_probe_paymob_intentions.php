<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$secretKey = env('PAYMOB_SECRET_KEY');
$publicKey = env('PAYMOB_PUBLIC_KEY');
$apiKey = env('PAYMOB_API_KEY');
$secretIsTest = is_string($secretKey) && (str_starts_with($secretKey, 'egy_sk_test_') || str_starts_with($secretKey, 'sk_test_'));
$publicIsTest = is_string($publicKey) && (str_starts_with($publicKey, 'egy_pk_test_') || str_starts_with($publicKey, 'pk_test_'));
$secretIsLive = is_string($secretKey) && (str_starts_with($secretKey, 'egy_sk_live_') || str_starts_with($secretKey, 'sk_live_'));
if (! $secretIsTest || $secretIsLive || ! is_string($apiKey) || trim($apiKey) === '') {
    echo json_encode([
        'preflight_passed' => false,
        'provider_calls_started' => false,
        'secret_key_is_test' => $secretIsTest,
        'public_key_is_test' => $publicIsTest,
        'secret_key_is_live' => $secretIsLive,
    ]).PHP_EOL;
    exit(2);
}

$base = 'https://accept.paymob.com/v1/intention/';
$channels = [
    'card' => env('PAYMOB_INTEGRATION_ID_CARD'),
    'wallet' => env('PAYMOB_INTEGRATION_ID_WALLET'),
];
$results = [];
foreach ($channels as $channel => $integrationId) {
    if (! is_string($integrationId) || ! ctype_digit(trim($integrationId))) {
        $results[$channel] = ['tested' => false, 'reason' => 'integration_id_missing_or_invalid'];

        continue;
    }
    $reference = 'myclinic-sandbox-config-check-'.$channel.'-'.bin2hex(random_bytes(8));
    try {
        $response = Http::timeout(15)->connectTimeout(7)->withoutRedirecting()->withHeaders([
            'Authorization' => 'Token '.trim($secretKey),
            'Content-Type' => 'application/json',
        ])->post($base, [
            'amount' => 100,
            'currency' => 'EGP',
            'payment_methods' => [(int) $integrationId],
            'items' => [[
                'name' => 'MyClinic Sandbox configuration check',
                'amount' => 100,
                'description' => 'Non-charge integration verification',
                'quantity' => 1,
            ]],
            'billing_data' => [
                'first_name' => 'MyClinic',
                'last_name' => 'SandboxCheck',
                'email' => 'sandbox-check@example.invalid',
                'phone_number' => '+201010101010',
                'apartment' => 'NA',
                'floor' => 'NA',
                'street' => 'NA',
                'building' => 'NA',
                'postal_code' => 'NA',
                'city' => 'Cairo',
                'country' => 'EG',
                'state' => 'NA',
            ],
            'special_reference' => $reference,
            'expiration' => 300,
        ]);
        $matchesMethod = false;
        foreach ($response->json('payment_methods', []) as $method) {
            if ((string) ($method['integration_id'] ?? '') === (string) $integrationId) {
                $matchesMethod = true;
                break;
            }
        }
        $results[$channel] = [
            'tested' => true,
            'http_status' => $response->status(),
            'intention_created' => $response->successful() && is_string($response->json('id')),
            'client_secret_created' => $response->successful() && is_string($response->json('client_secret')),
            'requested_method_returned' => $matchesMethod,
            'test_mode_confirmed' => $response->json('payment_methods.0.live') === false,
        ];
    } catch (Throwable $exception) {
        $results[$channel] = ['tested' => true, 'http_status' => null, 'error_type' => class_basename($exception)];
    }
}
echo json_encode([
    'preflight_passed' => true,
    'secret_key_is_test' => $secretIsTest,
    'public_key_is_test' => $publicIsTest,
    'channels' => $results,
    'payment_charged' => false,
    'provider_intentions_may_exist' => true,
    'credentials_logged' => false,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
