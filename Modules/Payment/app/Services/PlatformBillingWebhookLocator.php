<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Services\Tenancy\TenantManager;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicBilling;

final class PlatformBillingWebhookLocator
{
    public function __construct(private TenantManager $tenantManager) {}

    /**
     * Resolve provider order identity from an authenticated inquiry, never from
     * an unsigned merchant reference or by treating a Paymob order ID as a local PK.
     * Legacy numeric merchant references are accepted only if globally unambiguous.
     * New integrations can use billing:{clinic_id}:{invoice_id} across tenant databases.
     *
     * @return array{clinic_id:int, billing_id:int, refund?:\Modules\Payment\DTO\VerifiedPaymobRefund}|null
     */
    public function resolve(PaymobGateway $gateway, WebhookResult $result): ?array
    {
        $isRefund = $result->isRefundNotification();
        $refund = $isRefund ? \Modules\Payment\DTO\VerifiedPaymobRefund::inquire($gateway, $result) : null;
        if ($isRefund && $refund === null) {
            return null;
        }
        $inquiry = $isRefund ? $refund->data : $gateway->inquireTransaction((string) $result->transactionId);
        $data = is_array($inquiry) ? ($inquiry['obj'] ?? $inquiry) : null;
        if (! is_array($data)
            || (string) ($data['id'] ?? '') !== $result->transactionId
            || (string) data_get($data, 'order.id', is_scalar($data['order'] ?? null) ? $data['order'] : '') !== $result->gatewayOrderId
            || strtoupper((string) ($data['currency'] ?? '')) !== strtoupper($result->currency)
            || (string) ($data['integration_id'] ?? '') !== $result->integrationId) {
            return null;
        }

        $originalTransaction = $data['parent_transaction'] ?? $data['id'];
        if (is_array($originalTransaction)) {
            $originalTransaction = $originalTransaction['id'] ?? null;
        }
        $merchantReference = (string) data_get($data, 'order.merchant_order_id', '');
        $clinicId = null;
        $billingId = null;
        if (preg_match('/^billing:([1-9][0-9]*):([1-9][0-9]*)$/', $merchantReference, $match)) {
            $clinicId = (int) $match[1];
            $billingId = (int) $match[2];
        } elseif (ctype_digit($merchantReference) && (int) $merchantReference > 0) {
            $billingId = (int) $merchantReference;
        }
        if (! $isRefund && $billingId === null) {
            return null;
        }

        $matches = [];
        $find = function (?string $databaseName = null) use (&$matches, $isRefund, $originalTransaction, $billingId, $clinicId): void {
            $query = ClinicBilling::withoutGlobalScopes();
            if ($isRefund) {
                if (! is_string($originalTransaction) && ! is_int($originalTransaction)) {
                    return;
                }
                $query->where('paymob_transaction_id', (string) $originalTransaction);
            } else {
                $query->whereKey($billingId);
            }
            if ($clinicId !== null) {
                $query->where('clinic_id', $clinicId);
            }
            foreach ($query->select(['id', 'clinic_id'])->lazyById(200) as $billing) {
                if ($databaseName !== null && $this->tenantManager->isMultiDatabaseEnabled()) {
                    $owner = \App\Models\Clinic::find($billing->clinic_id);
                    if (! $owner || $owner->getDatabaseName() !== $databaseName) {
                        continue; // Ignore a pre-cleanup copy after the clinic's pointer has moved.
                    }
                }
                $matches[] = ['clinic_id' => (int) $billing->clinic_id, 'billing_id' => (int) $billing->id];
                if (count($matches) >= 2) {
                    break;
                }
            }
        };
        if ($clinicId !== null) {
            // A scoped merchant reference has one authoritative database. An
            // unrelated tenant outage must not block this clinic's payment.
            if (! \App\Models\Clinic::whereKey($clinicId)->exists()) {
                return null;
            }
            $this->tenantManager->runForRequiredClinic($clinicId, $find);
        } else {
            // A database outage must not make an ambiguous legacy reference look unique.
            $this->tenantManager->forEachDatabase($find, continueOnError: false);
        }

        if (count($matches) !== 1 || $matches[0]['clinic_id'] <= 0) {
            return null;
        }

        return $refund ? array_merge($matches[0], ['refund' => $refund]) : $matches[0];
    }
}
