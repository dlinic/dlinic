<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicService;
use Modules\Payment\Models\ClinicBilling;

class TrialLifecycleService
{
    public function __construct(
        private TenantManager $tenantManager,
        private ActivityLogService $activityLogService,
        private DoctorSubscriptionNotificationService $notificationService,
    ) {}

    /**
     * Send one daily reminder per active trial clinic from Day 3 through Day 7 (never Day 1 or Day 2).
     * Tapping the notification opens /mobile/doctor-admin/subscription.
     */
    public function sendDailyReminders(): int
    {
        $today = now()->startOfDay();
        $todayStr = $today->toDateString();
        $reminderStartDay = max(1, (int) config('trial.reminder_start_day', 3));
        $sent = 0;

        Clinic::query()
            ->where('is_trial', true)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->where(function ($q): void {
                $q->where('awaiting_kyc_activation', false)->orWhereNull('awaiting_kyc_activation');
            })
            ->whereNotNull('trial_started_at')
            ->whereNotNull('trial_ends_at')
            ->orderBy('id')
            ->chunkById(100, function ($clinics) use ($today, $todayStr, $reminderStartDay, &$sent): void {
                foreach ($clinics as $clinic) {
                    try {
                        $start = Carbon::parse($clinic->trial_started_at)->startOfDay();
                        $end = Carbon::parse($clinic->trial_ends_at)->startOfDay();

                        // Expired trials are handled by suspendEndedTrials(), not daily reminders.
                        if ($end->lte($today)) {
                            continue;
                        }

                        $dayNumber = (int) $start->diffInDays($today, false) + 1;
                        if ($dayNumber < $reminderStartDay) {
                            continue;
                        }

                        $daysRemaining = max(1, (int) $today->diffInDays($end, false));

                        $didSend = $this->tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $todayStr, $daysRemaining): bool {
                            $alreadySentToday = ActivityLog::withoutGlobalScopes()
                                ->where('clinic_id', $clinic->id)
                                ->where('action', 'trial_daily_reminder')
                                ->where('description', 'like', "%[day:{$todayStr}]%")
                                ->exists();

                            if ($alreadySentToday) {
                                return false;
                            }

                            $doctorOwner = $clinic->doctorOwner();
                            $title = $daysRemaining === 1
                                ? __('آخر يوم في التجربة المجانية — اشترك الآن')
                                : __('متبقي :days يوم على انتهاء التجربة المجانية', ['days' => $daysRemaining]);

                            $message = __('متبقي :days يوم على انتهاء فترة التجربة المجانية لعيادة :clinic. للاشتراك واختيار باقتك وتفعيل العيادة بالكامل اضغط على هذا الإشعار.', [
                                'days' => $daysRemaining,
                                'clinic' => $clinic->name,
                            ]);

                            $this->notificationService->dispatchDoctorChannels(
                                clinic: $clinic,
                                doctorOwner: $doctorOwner,
                                notificationType: 'trial_daily_reminder',
                                title: $title,
                                message: $message,
                                actionUrl: '/mobile/doctor-admin/subscription',
                                actionLabel: __('اشترك الآن — باقتي والاشتراك بالمنصة'),
                                icon: 'hourglass_bottom',
                                color: 'amber',
                                extraData: [
                                    'days_remaining' => $daysRemaining,
                                    'reminder_date' => $todayStr,
                                ]
                            );

                            $this->activityLogService->log(
                                $clinic->id,
                                'trial_daily_reminder',
                                "تذكير يومي للحساب التجريبي ({$clinic->name}): متبقي {$daysRemaining} يوم [day:{$todayStr}].",
                                $clinic,
                                'System',
                                0
                            );

                            return true;
                        });

                        if ($didSend) {
                            $sent++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('[TrialLifecycle] Failed sending trial reminder for clinic #'.$clinic->id.': '.$e->getMessage());
                    }
                }
            });

        return $sent;
    }

    /**
     * Automatically suspend active unpaid trial clinics once trial_ends_at <= today.
     * Marks subscription_suspended_at so ClinicSuspension knows it was NOT stopped by admin,
     * keeping /mobile/doctor-admin/subscription open for self-service conversion.
     */
    public function suspendEndedTrials(): int
    {
        $today = now()->startOfDay();
        $suspended = 0;

        Clinic::query()
            ->where('is_trial', true)
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->where(function ($q): void {
                $q->where('awaiting_kyc_activation', false)->orWhereNull('awaiting_kyc_activation');
            })
            ->whereNotNull('trial_ends_at')
            ->whereDate('trial_ends_at', '<=', $today->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($clinics) use ($today, &$suspended): void {
                foreach ($clinics as $clinic) {
                    try {
                        $hasPaidSubscription = $this->tenantManager->runInDatabase(
                            $clinic->getDatabaseName(),
                            fn (): bool => ClinicBilling::withoutGlobalScopes()
                                ->subscriptions()
                                ->where('clinic_id', $clinic->id)
                                ->where('payment_status', 'paid')
                                ->exists()
                        );

                        if ($hasPaidSubscription) {
                            continue;
                        }

                        $now = now();
                        $clinic->update([
                            'status' => 'suspended',
                            'subscription_suspended_at' => $now,
                            'trial_expired_at' => $now,
                        ]);

                        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                        ClinicService::forgetDropdownCaches();

                        $this->tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $today): void {
                            $this->activityLogService->log(
                                $clinic->id,
                                'trial_expired_suspension',
                                "تم إيقاف العيادة التجريبية '{$clinic->name}' تلقائياً لانتهاء مدة التجربة (7 أيام) في {$today->toDateString()}.",
                                $clinic,
                                'System',
                                0
                            );

                            $doctorOwner = $clinic->doctorOwner();
                            $this->notificationService->dispatchDoctorChannels(
                                clinic: $clinic,
                                doctorOwner: $doctorOwner,
                                notificationType: 'trial_expired',
                                title: __('انتهت فترة التجربة المجانية — اشترك لتفعيل عيادتك'),
                                message: __('انتهت مدة التجربة المجانية (7 أيام) لعيادة :clinic. اضغط هنا لاختيار باقتك والاشتراك بالمنصة لتفعيل عيادتك.', [
                                    'clinic' => $clinic->name,
                                ]),
                                actionUrl: '/mobile/doctor-admin/subscription',
                                actionLabel: __('باقتي والاشتراك بالمنصة'),
                                icon: 'hourglass_disabled',
                                color: 'rose'
                            );
                        });

                        $suspended++;
                    } catch (\Throwable $e) {
                        Log::warning('[TrialLifecycle] Failed suspending ended trial clinic #'.$clinic->id.': '.$e->getMessage());
                    }
                }
            });

        return $suspended;
    }
}
