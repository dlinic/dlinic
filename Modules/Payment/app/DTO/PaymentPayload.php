<?php

declare(strict_types=1);

namespace Modules\Payment\DTO;

class PaymentPayload
{
    public function __construct(
        public readonly float $amount,
        public readonly string $currency = 'EGP',
        public readonly string $orderId = '',
        public readonly int $clinicId = 0,
        public readonly ?int $patientId = null,
        public readonly ?int $appointmentId = null,
        public readonly string $customerName = 'Patient',
        public readonly string $customerEmail = 'patient@myclinic.com',
        public readonly string $customerPhone = '',
        public readonly string $paymentMethodType = 'card', // 'card', 'wallet', 'cash'
        public readonly ?string $redirectUrl = null,
        public readonly array $extra = [],
    ) {}

    /**
     * تحويل المبلغ إلى القروش (cents) لبوابة Paymob
     */
    public function getAmountInCents(): int
    {
        return (int) round($this->amount * 100);
    }
}
