<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Clinic;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Payment\Models\ClinicBilling;

class SubscriptionPaymentConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $invoiceNumber;

    public string $operationTitle;

    public string $itemLabel;

    public string $amountFormatted;

    public string $periodLabel;

    public string $invoiceUrl;

    public function __construct(
        public Clinic $clinic,
        public ClinicBilling $billing,
        public string $doctorName = ''
    ) {
        $this->invoiceNumber = '#INV-'.str_pad((string) $billing->id, 5, '0', STR_PAD_LEFT);

        if ($billing->isAddon() || $billing->feature_id) {
            $this->operationTitle = __('تفعيل ميزة إضافية للعيادة');
            $this->itemLabel = $billing->feature?->name ?? __('ميزة إضافية');
        } else {
            $this->operationTitle = __('تأكيد سداد اشتراك العيادة');
            $this->itemLabel = $billing->package?->name ?? __('الباقة المعتمدة');
        }

        $net = (float) ($billing->net_amount > 0 ? $billing->net_amount : $billing->amount);
        $this->amountFormatted = number_format($net, 2).' '.__('ج.م');

        if ($billing->isAddon() && ! $billing->ends_at) {
            $this->periodLabel = __('تفعيل دائم (دفعة واحدة)');
        } else {
            $start = $billing->starts_at ? $billing->starts_at->format('Y-m-d') : '-';
            $end = $billing->ends_at ? $billing->ends_at->format('Y-m-d') : '-';
            $this->periodLabel = __('من :start إلى :end', ['start' => $start, 'end' => $end]);
        }

        $this->invoiceUrl = url("/mobile/doctor-admin/subscription/invoices/{$billing->id}");
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('تأكيد الدفع وفاتورة الاشتراك :invoice | منصة Dlinic', ['invoice' => $this->invoiceNumber]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.subscription_payment_confirmation',
        );
    }
}
