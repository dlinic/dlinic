<?php

declare(strict_types=1);

namespace Tests\Support;

final class PaymobRefundFixture
{
    public static function hmac(array $transaction, string $secret): string
    {
        $values = [];
        foreach ([
            'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
            'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
            'is_standalone_payment', 'is_voided', 'order.id', 'owner', 'pending',
            'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success',
        ] as $field) {
            $value = data_get($transaction, $field, '');
            $values[] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return hash_hmac('sha512', implode('', $values), $secret);
    }

    /** Complete child-refund response for a mocked provider accepting a request. */
    public static function succeeded(array $request, string $id): array
    {
        return [
            'id' => $id,
            'parent_transaction' => $request['transaction_id'],
            'amount_cents' => $request['amount_cents'],
            'currency' => 'EGP',
            'success' => true,
            'pending' => false,
            'error_occured' => false,
            'is_refund' => true,
        ];
    }
}
