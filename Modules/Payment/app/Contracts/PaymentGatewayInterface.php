<?php

declare(strict_types=1);

namespace Modules\Payment\Contracts;

use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\DTO\PaymentResponse;
use Modules\Payment\DTO\WebhookResult;

/**
 * PaymentGatewayInterface
 * ───────────────────────
 * العقد المعماري الموحد لأي بوابة دفع إلكتروني (Paymob, Fawry, Stripe, Cash, إلخ).
 * يضمن تطبيق مبدأ Open/Closed Principle وسهولة استبدال أو إضافة أي بوابة جديدة مستقبلاً.
 */
interface PaymentGatewayInterface
{
    /**
     * اسم البوابة الفريد (مثل: paymob, cash, fawry)
     */
    public function getName(): string;

    /**
     * تهيئة البوابة ببيانات ومفاتيح الاعتماد ديناميكياً (خاصة بعيادة محددة أو المنصة)
     */
    public function setCredentials(array $credentials): self;

    /**
     * بدء عملية الدفع وتوليد رابط السداد أو التوكن للمريض
     */
    public function initiatePayment(PaymentPayload $payload): PaymentResponse;

    /**
     * التحقق من صحة التوقيع الرقمي للـ Webhook (HMAC / Signature)
     */
    public function verifyWebhook(array $payload, ?string $signature): bool;

    /**
     * معالجة وتحويل محتوى إشعار الـ Webhook إلى كائن بيانات موحد WebhookResult
     */
    public function parseWebhookPayload(array $payload): WebhookResult;

    /**
     * اختبار الاتصال بالبوابة للتحقق من صحة المفاتيح من لوحة التحكم
     */
    public function testConnection(): array;

    /**
     * استرداد مبلغ عملية دفع (Refund)
     */
    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array;

    /**
     * الاستعلام عن حالة معاملة مالية لدى البوابة (Transaction Inquiry / Reconciliation)
     */
    public function inquireTransaction(string $transactionId): ?array;
}
