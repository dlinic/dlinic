<?php

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Services\BillingService;
use Tests\TestCase;

/**
 * Regression test for manual edits on live-checkout invoices (M3):
 * a pending invoice holding an open Paymob order (paymob_order_id set,
 * no transaction yet) must not be editable — the checkout link can
 * still capture and would strand the money.
 */
class LivePaymobOrderInvoiceEditGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_invoice_with_open_paymob_order_cannot_be_edited_or_status_changed(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة حارس الفاتورة الحية',
            'doctor_name' => 'د. جمال عادل',
            'doctor_phone' => '01055554401',
            'slug' => 'live-invoice-guard-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $billing = ClinicBilling::create([
            'clinic_id' => $clinic->id,
            'invoice_type' => 'subscription',
            'amount' => 500,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->addMonth()->toDateString(),
            'ends_at' => now()->addMonth()->addMonth()->toDateString(),
            'months_count' => 1,
            'gross_amount' => 500,
            'net_amount' => 500,
            'payment_status' => 'pending',
            'paymob_order_id' => 'ORD-LIVE-987',
            'collection_reason' => 'self_service:renewal|mode:after_current',
        ]);

        $service = app(BillingService::class);

        try {
            $service->updatePaymentStatus($billing, 'failed');
            $this->fail('Status change on a live-checkout invoice must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_status', $e->errors());
        }

        $billing->refresh();
        $this->assertSame('pending', $billing->payment_status);

        try {
            $service->updateSubscription($billing, [
                'starts_at' => now()->addMonth()->toDateString(),
                'amount' => 300,
                'months_count' => 1,
                'auto_renew' => false,
            ]);
            $this->fail('Amount edit on a live-checkout invoice must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_status', $e->errors());
        }

        $billing->refresh();
        $this->assertSame(500.0, (float) $billing->net_amount);
    }

    public function test_pending_invoice_without_paymob_order_stays_editable(): void
    {
        $clinic = Clinic::create([
            'name' => 'عيادة الفاتورة العادية',
            'doctor_name' => 'د. سالم عادل',
            'doctor_phone' => '01055554402',
            'slug' => 'normal-invoice-clinic',
            'primary_color' => '#0d9488',
            'status' => 'active',
        ]);

        $billing = ClinicBilling::create([
            'clinic_id' => $clinic->id,
            'invoice_type' => 'subscription',
            'amount' => 500,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->addMonth()->toDateString(),
            'ends_at' => now()->addMonth()->addMonth()->toDateString(),
            'months_count' => 1,
            'gross_amount' => 500,
            'net_amount' => 500,
            'payment_status' => 'pending',
        ]);

        $service = app(BillingService::class);

        $service->updatePaymentStatus($billing, 'failed');

        $this->assertSame('failed', $billing->fresh()->payment_status);
    }
}
