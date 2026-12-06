<?php

declare(strict_types=1);

namespace Tests\Browser\Concerns;

use Laravel\Dusk\Browser;

/**
 * Paymob webhook helpers for browser-level acceptance checks.
 *
 * The heavy settlement matrix lives in the PHPUnit Feature suite; these helpers
 * let a Dusk scenario prove that the running HTTP endpoint accepts a correctly
 * signed payload and rejects unsigned ones.
 */
trait SimulatesPaymobWebhook
{
    /**
     * Build the SHA-512 signature exactly as Paymob does for transaction callbacks.
     *
     * @param  array<string, mixed>  $data
     */
    protected function paymobHmac(array $data, string $secret): string
    {
        $values = [
            $data['amount_cents'] ?? '',
            $data['created_at'] ?? '',
            $data['currency'] ?? '',
            $data['error_occured'] ?? '',
            $data['has_parent_transaction'] ?? '',
            $data['id'] ?? '',
            $data['integration_id'] ?? '',
            $data['is_3d_secure'] ?? '',
            $data['is_auth'] ?? '',
            $data['is_capture'] ?? '',
            $data['is_refunded'] ?? '',
            $data['is_standalone_payment'] ?? '',
            $data['is_voided'] ?? '',
            is_array($data['order'] ?? null) ? ($data['order']['id'] ?? '') : ($data['order'] ?? ''),
            $data['owner'] ?? '',
            $data['pending'] ?? '',
            data_get($data, 'source_data.pan') ?? ($data['source_data_pan'] ?? ''),
            data_get($data, 'source_data.sub_type') ?? ($data['source_data_sub_type'] ?? ''),
            data_get($data, 'source_data.type') ?? ($data['source_data_type'] ?? ''),
            $data['success'] ?? '',
        ];

        return hash_hmac('sha512', implode('', array_map('strval', $values)), $secret);
    }

    /**
     * Post a payload to the clinic webhook from inside the browser session.
     *
     * @param  array<string, mixed>  $payload
     * @return array{status: int, body: string}
     */
    protected function postClinicWebhook(Browser $browser, int $clinicId, array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $script = <<<JS
        return await fetch('/api/v1/payments/paymob/webhook/clinic/{$clinicId}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
            body: {$this->jsString($json)},
        }).then(async (response) => ({status: response.status, body: await response.text()}));
        JS;

        /** @var array{status: int, body: string} $result */
        $result = $browser->script($script)[0];

        return $result;
    }

    private function jsString(string $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
