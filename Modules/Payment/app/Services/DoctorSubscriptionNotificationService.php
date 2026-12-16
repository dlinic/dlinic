<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Mail\ClinicTrialNoticeMail;
use App\Mail\SubscriptionPaymentConfirmationMail;
use App\Models\Clinic;
use App\Support\TableCheck;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
            if (TableCheck::exists('notifications', (new \App\Models\CentralDatabaseNotification)->getConnectionName())) {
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

    /**
     * Notify doctor and super admins when a trial clinic completes payment and is waiting for KYC approval.
     */
    public function notifyPaymentAwaitingKyc(Clinic $clinic, ClinicBilling $billing): void
    {
        $billing->loadMissing(['package:id,name']);
        $invoiceNumber = '#INV-'.str_pad((string) $billing->id, 5, '0', STR_PAD_LEFT);
        $amount = number_format((float) ($billing->net_amount > 0 ? $billing->net_amount : $billing->amount), 2);
        $doctorOwner = $clinic->doctorOwner();

        $title = __('تم استلام الدفع وبانتظار اعتماد أوراق النقابة');
        $message = __('تم سداد الفاتورة :invoice بمبلغ :amount ج.م بنجاح. يرجى التأكد من رفع أوراق النقابة والترخيص، وستبدأ مدة اشتراكك بالكامل من يوم موافقة الإدارة.', [
            'invoice' => $invoiceNumber,
            'amount' => $amount,
        ]);
        $actionUrl = '/mobile/doctor-admin/subscription';

        $this->dispatchDoctorChannels(
            clinic: $clinic,
            doctorOwner: $doctorOwner,
            notificationType: 'trial_payment_awaiting_kyc',
            title: $title,
            message: $message,
            actionUrl: $actionUrl,
            actionLabel: __('استكمال أوراق النقابة ومتابعة الاشتراك'),
            icon: 'verified_user',
            color: 'amber',
            extraData: ['billing_id' => $billing->id, 'invoice_number' => $invoiceNumber]
        );

        try {
            if (class_exists(AdminNotificationService::class)) {
                app(AdminNotificationService::class)->sendToAdmins(
                    title: "عيادة تجريبية دفعت وبانتظار اعتماد الأوراق ({$clinic->name})",
                    message: "سددت عيادة '{$clinic->name}' الفاتورة {$invoiceNumber} بمبلغ {$amount} ج.م وتنتظر مراجعة واعتماد أوراق النقابة لتفعيل الحساب الفعلي.",
                    url: '/ar/admin/doctor-kyc?status=pending',
                    icon: 'id-card',
                    color: 'warning',
                    type: 'subscription_alert',
                    extra: ['clinic_id' => $clinic->id, 'billing_id' => $billing->id],
                );
            }
        } catch (\Throwable $e) {
            Log::warning('[DoctorSubscriptionNotification] Failed sending awaiting-KYC admin notice.', [
                'clinic_id' => $clinic->id,
                'billing_id' => $billing->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Notify doctor when Super Admin approves KYC and the clinic switches to Live starting today.
     */
    public function notifyKycApprovedAndActivated(Clinic $clinic, ClinicBilling $billing, Carbon $activatedOn, Carbon $effectiveEndsAt): void
    {
        $doctorOwner = $clinic->doctorOwner();
        $title = __('تم اعتماد أوراقك وتفعيل عيادتك بالكامل!');
        $message = __('مبروك! تمت الموافقة على أوراق النقابة وتحويل عيادة :clinic إلى حساب فعلي (Live) من :start حتى :end.', [
            'clinic' => $clinic->name,
            'start' => $activatedOn->toDateString(),
            'end' => $effectiveEndsAt->toDateString(),
        ]);

        $this->dispatchDoctorChannels(
            clinic: $clinic,
            doctorOwner: $doctorOwner,
            notificationType: 'trial_kyc_activated',
            title: $title,
            message: $message,
            actionUrl: '/mobile/doctor-admin/subscription',
            actionLabel: __('عرض تفاصيل باقتي'),
            icon: 'verified',
            color: 'emerald',
            extraData: [
                'billing_id' => $billing->id,
                'activated_on' => $activatedOn->toDateString(),
                'effective_ends_at' => $effectiveEndsAt->toDateString(),
            ]
        );
    }

    /**
     * Shared channel dispatcher: In-app DB + FCM Push (primary), plus non-blocking queued Email (secondary).
     *
     * @param  array<string, mixed>  $extraData
     */
    public function dispatchDoctorChannels(
        Clinic $clinic,
        ?ClinicStaff $doctorOwner,
        string $notificationType,
        string $title,
        string $message,
        string $actionUrl,
        string $actionLabel,
        string $icon = 'workspace_premium',
        string $color = 'amber',
        array $extraData = [],
        ?string $emailExtraNote = null
    ): void {
        $recipients = collect([$doctorOwner])->filter(fn ($u) => $u instanceof ClinicStaff);

        // 1. Primary: In-app Staff Database Notification
        try {
            if ($recipients->isNotEmpty() && TableCheck::exists('notifications', (new \App\Models\CentralDatabaseNotification)->getConnectionName())) {
                foreach ($recipients as $staffMember) {
                    $staffMember->notifications()->create([
                        'id' => Str::uuid()->toString(),
                        'type' => 'App\\Notifications\\Staff\\TrialSubscriptionNotice',
                        'data' => array_merge([
                            'type' => $notificationType,
                            'title' => $title,
                            'body' => $message,
                            'message' => $message,
                            'icon' => $icon,
                            'color' => $color,
                            'clinic_id' => $clinic->id,
                            'action_url' => $actionUrl,
                            'action_label' => $actionLabel,
                        ], $extraData),
                        'read_at' => null,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[DoctorSubscriptionNotification] Failed storing in-app trial notification.', [
                'clinic_id' => $clinic->id,
                'type' => $notificationType,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Primary: Push Notification (FCM)
        try {
            if ($recipients->isNotEmpty() && class_exists(PushNotificationService::class)) {
                app(PushNotificationService::class)->sendToUsers(
                    $recipients,
                    $title,
                    $message,
                    array_merge([
                        'type' => $notificationType,
                        'clinic_id' => (string) $clinic->id,
                        'action_url' => $actionUrl,
                    ], array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $extraData))
                );
            }
        } catch (\Throwable $e) {
            Log::warning('[DoctorSubscriptionNotification] Failed sending FCM push notification.', [
                'clinic_id' => $clinic->id,
                'type' => $notificationType,
                'error' => $e->getMessage(),
            ]);
        }

        // 3. Secondary: Queued Email (non-blocking — failures logged without stopping primary channels)
        $doctorEmail = trim((string) ($doctorOwner?->email ?: $clinic->doctor_email));
        if ($doctorEmail !== '' && filter_var($doctorEmail, FILTER_VALIDATE_EMAIL) !== false) {
            try {
                Mail::to($doctorEmail)->queue(new ClinicTrialNoticeMail(
                    subjectLine: $title.' | Dlinic',
                    heading: $title,
                    bodyText: $message,
                    ctaLabel: $actionLabel,
                    ctaUrl: url($actionUrl),
                    clinicName: (string) $clinic->name,
                    doctorName: (string) ($doctorOwner?->name ?: $clinic->doctor_name),
                    extraNote: $emailExtraNote,
                ));
            } catch (\Throwable $e) {
                Log::warning('[DoctorSubscriptionNotification] Failed queuing trial email.', [
                    'clinic_id' => $clinic->id,
                    'type' => $notificationType,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
