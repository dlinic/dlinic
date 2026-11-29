<?php

namespace Modules\Notification\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use App\Models\User;
use App\Notifications\Admin\AdminSystemNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * AdminNotificationService
 * ------------------------
 * The single source of truth for all admin dashboard system notifications.
 * Handles dispatching, querying, reading, and clearing notifications for Super Admins.
 */
class AdminNotificationService
{
    /**
     * Send a notification to Admin users (optionally excluding a specific admin).
     *
     * @param int|User|null $except Admin ID or User instance to exclude (e.g. current actor)
     */
    public function sendToAdmins(
        string $title,
        string $message,
        ?string $url = null,
        string $icon = 'notifications',
        string $color = 'primary',
        string $type = 'general',
        array $extra = [],
        int|User|null $except = null
    ): void {
        $query = User::query()
            ->where('is_super_admin', true)
            ->where('is_suspended', false);

        $excludeId = $except instanceof User ? $except->id : $except;
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $admins = $query->select(['id', 'name', 'email'])->get();

        if ($admins->isEmpty()) {
            return;
        }

        try {
            Notification::send(
                $admins,
                new AdminSystemNotification(
                    title: $title,
                    message: $message,
                    url: $url,
                    icon: $icon,
                    color: $color,
                    type: $type,
                    extra: $extra
                )
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Admin notification broadcast error: ' . $e->getMessage());
        }
    }

    /**
     * Trigger notification when a new clinic is registered/added.
     * Excludes the acting admin who performed the creation by default.
     */
    public function notifyClinicCreated(Clinic $clinic, int|User|null $except = null): void
    {
        $url = route('admin.clinics.show', $clinic);
        $exclude = $except ?? auth('web')->id();

        $this->sendToAdmins(
            title: 'تمت إضافة عيادة جديدة',
            message: "تم تسجيل عيادة '{$clinic->name}' للطبيب '{$clinic->doctor_name}' بنجاح في النظام.",
            url: $url,
            icon: 'add_business',
            color: 'success',
            type: 'clinic_created',
            extra: ['clinic_id' => $clinic->id],
            except: $exclude
        );
    }

    /**
     * Trigger notification when a clinic white-label mobile app changes status or starts build.
     * Excludes the acting admin who initiated the change by default.
     */
    public function notifyAppStatusChanged(ClinicApp $clinicApp, string $status, ?string $notes = null, int|User|null $except = null): void
    {
        $statusLabels = [
            'draft'      => ['label' => 'مسودة جديدة', 'color' => 'secondary', 'icon' => 'edit_note'],
            'building'   => ['label' => 'بدء بناء التطبيق الآلي', 'color' => 'info', 'icon' => 'construction'],
            'ready'      => ['label' => 'التطبيق جاهز للتحميل', 'color' => 'success', 'icon' => 'check_circle'],
            'submitted'  => ['label' => 'تم رفع التطبيق للمتجر', 'color' => 'primary', 'icon' => 'upload'],
            'in_review'  => ['label' => 'التطبيق قيد مراجعة المتجر', 'color' => 'warning', 'icon' => 'pending'],
            'published'  => ['label' => 'تم نشر التطبيق رسمياً', 'color' => 'success', 'icon' => 'rocket_launch'],
            'rejected'   => ['label' => 'تم رفض التطبيق من المتجر', 'color' => 'danger', 'icon' => 'cancel'],
        ];

        $statusInfo = $statusLabels[$status] ?? [
            'label' => $status,
            'color' => 'info',
            'icon'  => 'phone_android',
        ];

        $clinicName = $clinicApp->clinic?->name ?? $clinicApp->app_name;
        $url = route('admin.clinic-apps.show', ['clinic_app' => $clinicApp, 'clinic_id' => $clinicApp->clinic_id]);

        $message = "تحديث لتطبيق عيادة '{$clinicName}': الحالة الآن هي '{$statusInfo['label']}'.";
        if ($notes) {
            $message .= " السبب/الملاحظات: {$notes}";
        }

        $exclude = $except ?? auth('web')->id();

        $this->sendToAdmins(
            title: "تحديث تطبيق عيادة: {$statusInfo['label']}",
            message: $message,
            url: $url,
            icon: $statusInfo['icon'],
            color: $statusInfo['color'],
            type: 'clinic_app_build',
            extra: [
                'clinic_app_id' => $clinicApp->id,
                'status'        => $status,
            ],
            except: $exclude
        );
    }

    /**
     * Trigger notification when a clinic subscription is expiring soon.
     */
    public function notifySubscriptionExpiring(Clinic $clinic, int $daysRemaining): void
    {
        $url = route('admin.clinics.show', $clinic);

        $daysText = $daysRemaining === 1 ? 'يوم واحد' : ($daysRemaining === 2 ? 'يومين' : "{$daysRemaining} أيام");

        $this->sendToAdmins(
            title: 'تنبيه: اقتراب انتهاء اشتراك عيادة',
            message: "اشتراك عيادة '{$clinic->name}' ينتهي خلال {$daysText}. يرجى التنسيق لتسجيل فاتورة التجديد.",
            url: $url,
            icon: 'schedule',
            color: 'warning',
            type: 'subscription_alert',
            extra: [
                'clinic_id'      => $clinic->id,
                'days_remaining' => $daysRemaining,
            ]
        );
    }

    /**
     * Trigger notification when a clinic subscription has expired.
     */
    public function notifySubscriptionExpired(Clinic $clinic): void
    {
        $url = route('admin.clinics.show', $clinic);

        $this->sendToAdmins(
            title: 'تحذير: انتهاء اشتراك عيادة',
            message: "انتهى اشتراك عيادة '{$clinic->name}' رسمياً دون تسجيل فاتورة جديدة.",
            url: $url,
            icon: 'warning',
            color: 'danger',
            type: 'subscription_alert',
            extra: [
                'clinic_id' => $clinic->id,
                'expired'   => true,
            ]
        );
    }

    /**
     * Get unread notifications count for a user.
     */
    public function getUnreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    /**
     * Get recent notifications for navbar dropdown.
     */
    public function getRecent(User $user, int $limit = 5): Collection
    {
        return $user->notifications()->select(['id', 'data', 'read_at', 'created_at'])->take($limit)->get();
    }

    /**
     * Get paginated notifications with optional filtering.
     */
    public function getPaginated(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $user->notifications()->select(['id', 'data', 'read_at', 'created_at']);

        // Filter by read status
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'unread') {
                $query->whereNull('read_at');
            } elseif ($filters['status'] === 'read') {
                $query->whereNotNull('read_at');
            }
        }

        // Filter by notification category type
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $type = $filters['type'];
            $query->where('data->type', $type);
        }

        return $query->paginate($perPage);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(User $user, string $notificationId): ?DatabaseNotification
    {
        $notification = $user->notifications()->where('id', $notificationId)->first();

        if ($notification && is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return $notification;
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(User $user): int
    {
        return $user->unreadNotifications()->update(['read_at' => now()]);
    }

    /**
     * Delete a notification.
     */
    public function delete(User $user, string $notificationId): bool
    {
        return (bool) $user->notifications()->where('id', $notificationId)->delete();
    }

    /**
     * Clear all read notifications for a user.
     */
    public function clearAllRead(User $user): int
    {
        return $user->readNotifications()->delete();
    }
}
