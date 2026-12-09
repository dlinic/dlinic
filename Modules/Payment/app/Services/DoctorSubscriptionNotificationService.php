<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Mail\SubscriptionPaymentConfirmationMail;
use App\Models\Clinic;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Services\AdminNotificationService;
use Modules\Notification\Services\PushNotificationService;
use Modules\Payment\Models\ClinicBilling;

class DoctorSubscriptionNotificationService
{
    /**
     * Dispatch all confirmation channels (in-app, FCM push, email, SMS, and admin notice)
     * after a clinic's self-service platform payment is settled.
     */
    public function notifyPaymentSuccess(Clinic $clinic, ClinicBilling $billing): void
    {
        $billing->loadMissing(['package:id,name', 'feature:id,name']);

        $invoiceNumber = '#INV-'.str_pad((string) $billing->id, 5, '0', STR_PAD_LEFT);
        $amount = number_format((float) ($billing->net_amount > 0 ? $billing->net_amount : $billing->amount), 2);
        $doctorOwner = $clinic->doctorOwner();

        // Written in the doctor's language (in-app, push and SMS).
        $localeGuard = new \App\Support\LocaleGuard(
            $doctorOwner instanceof ClinicStaff ? $doctorOwner->preferredLocale() : 'ar'
        );

        $isFeatureInvoice = $billing->isAddon() || $billing->feature_id !== null;
        $itemLabel = $isFeatureInvoice
            ? ($billing->feature?->name ?? __('ميزة إضافية'))
            : ($billing->package?->name ?? __('باقة الاشتراك'));

        $title = $isFeatureInvoice
            ? __('تم الدفع وتفعيل الميزة الإضافية بنجاح')
            : __('تم الدفع وتفعيل اشتراك العيادة بنجاح');

        $periodText = ($billing->isAddon() && ! $billing->ends_at)
            ? __('تفعيل دائم')
            : __('حتى :date', ['date' => $billing->ends_at ? $billing->ends_at->format('Y-m-d') : '-']);

        $message = __('تم سداد الفاتورة :invoice (:item) لعيادة :clinic_name بمبلغ :amount ج.م بنجاح (:period).', [
            'invoice' => $invoiceNumber,
            'item' => $itemLabel,
            'clinic_name' => $clinic->localized('name') ?: $clinic->name,
            'amount' => $amount,
            'period' => $periodText,
        ]);
        $actionUrl = "/mobile/doctor-admin/subscription/invoices/{$billing->id}";
        $recipients = collect([$doctorOwner])->filter(fn ($u) => $u instanceof ClinicStaff);

        if ($billing->initiated_by_staff_id) {
            $initiator = ClinicStaff::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->whereKey($billing->initiated_by_staff_id)
                ->first();
            if ($initiator && (! $doctorOwner || (int) $initiator->id !== (int) $doctorOwner->id)) {
                $recipients->push($initiator);
            }
        }

        // 1. In-app Staff Database Notification
        try {
            if (Schema::connection((new \App\Models\CentralDatabaseNotification)->getConnectionName())->hasTable('notifications')) {
                foreach ($recipients as $staffMember) {
                    $staffMember->notifications()->create([
                        'id' => Str::uuid()->toString(),
                        'type' => 'App\\Notifications\\Staff\\SubscriptionPaymentSuccessNotification',
                        'data' => [
                            'type' => 'subscription_payment_success',
                            'title' => $title,
                            'body' => $message,
                            'message' => $message,
                            'icon' => 'workspace_premium',
                            'color' => 'emerald',
                            'clinic_id' => $clinic->id,
                            'billing_id' => $billing->id,
                            'invoice_number' => $invoiceNumber,
                            'action_url' => $actionUrl,
                            'action_label' => __('عرض الفاتورة الرسمية'),
                        ],
                        'read_at' => null,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[DoctorSubscriptionNotification] Failed storing in-app notification.', [
                'clinic_id' => $clinic->id,
                'billing_id' => $billing->id,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Push Notification (FCM)
        try {
            if ($recipients->isNotEmpty() && class_exists(PushNotificationService::class)) {
                app(PushNotificationService::class)->sendToUsers(
                    $recipients,
                    $title,
                    $message,
                    [
                        'type' => 'subscription_payment_success',
                        'clinic_id' => (string) $clinic->id,
                        'billing_id' => (string) $billing->id,
                        'action_url' => $actionUrl,
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::warning('[DoctorSubscriptionNotification] Failed sending FCM push notification.', [
                'clinic_id' => $clinic->id,
                'billing_id' => $billing->id,
                'error' => $e->getMessage(),
            ]);
        }

        // 3. Confirmation Email to Doctor Owner (with strict email check)
        $doctorEmail = trim((string) ($doctorOwner?->email ?: $clinic->doctor_email));
        if ($doctorEmail !== '' && filter_var($doctorEmail, FILTER_VALIDATE_EMAIL) !== false) {
            try {
                Mail::to($doctorEmail)->send(new SubscriptionPaymentConfirmationMail(
                    clinic: $clinic,
                    billing: $billing,
                    doctorName: (string) ($doctorOwner?->name ?: $clinic->doctor_name)
                ));
            } catch (\Throwable $e) {
                Log::warning('[DoctorSubscriptionNotification] Failed sending confirmation email.', [
                    'clinic_id' => $clinic->id,
                    'billing_id' => $billing->id,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            Log::warning('[DoctorSubscriptionNotification] Doctor email missing or invalid; confirmation email skipped.', [
                'clinic_id' => $clinic->id,
                'billing_id' => $billing->id,
            ]);
        }

        // 4. SMS Confirmation (when SMS provider is configured)
        $doctorPhone = trim((string) ($doctorOwner?->phone ?: $clinic->doctor_phone));
        if ($doctorPhone !== '' && class_exists(\Modules\Auth\Services\OtpSenderService::class)) {
            try {
                app(\Modules\Auth\Services\OtpSenderService::class)->sendMessage($doctorPhone, $message, 'sms');
            } catch (\Throwable $e) {
                Log::warning('[DoctorSubscriptionNotification] Failed sending confirmation SMS.', [
                    'clinic_id' => $clinic->id,
                    'billing_id' => $billing->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 5. Notify Super Admin Dashboard about the online self-service payment
        try {
            if (class_exists(AdminNotificationService::class)) {
                app(AdminNotificationService::class)->sendToAdmins(
                    title: "سداد إلكتروني جديد لاشتراك عيادة ({$clinic->name})",
                    message: $message,
                    url: "/ar/admin/subscriptions/{$billing->id}/invoice?clinic_id={$clinic->id}",
                    icon: 'credit_card',
                    color: 'success',
                    type: 'subscription_alert',
                    extra: ['clinic_id' => $clinic->id, 'billing_id' => $billing->id],
                );
            }
        } catch (\Throwable $e) {
            Log::warning('[DoctorSubscriptionNotification] Failed sending super admin notification.', [
                'clinic_id' => $clinic->id,
                'billing_id' => $billing->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
