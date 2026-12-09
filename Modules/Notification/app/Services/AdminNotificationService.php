<?php

namespace Modules\Notification\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use App\Models\User;
use App\Notifications\Admin\AdminSystemNotification;
use App\Support\AdminAccess;
use App\Support\SchemaCache;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * AdminNotificationService
 * ------------------------
 * The single source of truth for all admin dashboard system notifications.
 * Handles dispatching, querying, reading, and clearing notifications for Super Admins.
 */
class AdminNotificationService
{
    private const HEADER_UNREAD_CACHE_PREFIX = 'admin_notif_unread_v1:';

    public static function headerUnreadCacheKey(int $userId): string
    {
        return self::HEADER_UNREAD_CACHE_PREFIX.$userId;
    }

    public function forgetHeaderCacheForUser(int $userId): void
    {
        if ($userId > 0) {
            Cache::forget(self::headerUnreadCacheKey($userId));
        }
    }

    public function getCachedUnreadCount(User $user): int
    {
        if (! $user->isSuperAdmin() || $user->is_suspended) {
            return 0;
        }

        return (int) Cache::remember(
            self::headerUnreadCacheKey((int) $user->id),
            60,
            fn (): int => $this->getUnreadCount($user)
        );
    }
    /**
     * Map each notification type to the Spatie permission required to receive/view it.
     *
     * @var array<string, string>
     */
    private const TYPE_PERMISSION_MAP = [
        'clinic_created'     => 'admin.clinics.view',
        'clinic_app_build'   => 'admin.clinic-apps.view',
        'subscription_alert' => 'admin.subscriptions.view',
        'general'            => 'admin.dashboard.view',
    ];

    // Keep in sync with the generated category in the notification migration.
    private const INDEXED_TYPE_KEYS = [
        'clinic_created' => 1,
        'clinic_app_build' => 2,
        'subscription_alert' => 3,
        'general' => 4,
    ];

    /**
     * Resolve the required Spatie permission for a notification type or payload.
     */
    public function requiredPermissionFor(string $type, array $extra = [], ?string $explicitPermission = null): ?string
    {
        if (is_string($explicitPermission) && $explicitPermission !== '') {
            return $explicitPermission;
        }

        if (is_string($extra['required_permission'] ?? null) && $extra['required_permission'] !== '') {
            return $extra['required_permission'];
        }

        return self::TYPE_PERMISSION_MAP[$type] ?? null;
    }

    /**
     * Determine whether an admin user is authorized (via Spatie roles) to view a notification type.
     */
    public function userCanViewNotificationType(
        User $user,
        string $type,
        array $extra = [],
        ?string $explicitPermission = null
    ): bool {
        if (! $user->isSuperAdmin() || $user->is_suspended) {
            return false;
        }

        $permission = $this->requiredPermissionFor($type, $extra, $explicitPermission);
        if ($permission === null) {
            return AdminAccess::isRoot($user);
        }

        return AdminAccess::allows($user, $permission);
    }

    /**
     * Return the list of notification types currently authorized for the given admin user.
     *
     * @return array<int, string>
     */
    public function allowedTypesForUser(User $user): array
    {
        if (! $user->isSuperAdmin() || $user->is_suspended) {
            return [];
        }

        $allowed = [];
        foreach (self::TYPE_PERMISSION_MAP as $type => $permission) {
            if (AdminAccess::allows($user, $permission)) {
                $allowed[] = $type;
            }
        }

        return $allowed;
    }

    /**
     * Build a notification query strictly filtered to types the user is currently permitted to view.
     */
    public function authorizedNotificationsQuery(User $user, bool $unreadOnly = false): MorphMany
    {
        $query = $unreadOnly ? $user->unreadNotifications() : $user->notifications();
        $allowedTypes = $this->allowedTypesForUser($user);

        if ($allowedTypes === [] && ! AdminAccess::isRoot($user)) {
            return $query->whereRaw('1 = 0');
        }

        if (! AdminAccess::isRoot($user)) {
            if ($this->hasCategoryIndex($query) && count(array_intersect($allowedTypes, array_keys(self::INDEXED_TYPE_KEYS))) === count($allowedTypes)) {
                $query->whereIn('perf_notification_category', array_map(fn (string $type): int => self::INDEXED_TYPE_KEYS[$type], $allowedTypes));
            }
            $driver = $query->getConnection()->getDriverName();
            $typeExpr = $driver === 'sqlite'
                ? "json_extract(data, '$.type')"
                : "JSON_UNQUOTE(JSON_EXTRACT(data, '$.type'))";
            $permExpr = $driver === 'sqlite'
                ? "json_extract(data, '$.required_permission')"
                : "JSON_UNQUOTE(JSON_EXTRACT(data, '$.required_permission'))";

            $placeholders = implode(', ', array_fill(0, count($allowedTypes), '?'));
            $query->whereRaw("{$typeExpr} IN ({$placeholders})", $allowedTypes);

            $allowedPermissions = array_values(array_filter(
                array_keys(config('admin_permissions.permissions', [])),
                fn (string $perm): bool => AdminAccess::allows($user, $perm)
            ));

            if ($allowedPermissions === []) {
                $query->whereRaw("{$permExpr} IS NULL");
            } else {
                $permPlaceholders = implode(', ', array_fill(0, count($allowedPermissions), '?'));
                $query->whereRaw("({$permExpr} IS NULL OR {$permExpr} IN ({$permPlaceholders}))", $allowedPermissions);
            }
        }

        return $query;
    }

    /**
     * Send a notification to Admin users permitted to view its content (optionally excluding a specific admin).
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
        int|User|null $except = null,
        ?string $requiredPermission = null
    ): void {
        $resolvedPermission = $this->requiredPermissionFor($type, $extra, $requiredPermission);
        if ($resolvedPermission !== null && ! isset($extra['required_permission'])) {
            $extra['required_permission'] = $resolvedPermission;
        }

        $query = User::query()
            ->with('roles.permissions')
            ->where('is_super_admin', true)
            ->where('is_suspended', false);

        $excludeId = $except instanceof User ? $except->id : $except;
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $admins = $query->select(['id', 'name', 'email', 'is_super_admin', 'is_suspended'])
            ->get()
            ->filter(fn (User $admin): bool => $this->userCanViewNotificationType($admin, $type, $extra, $resolvedPermission))
            ->values();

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

            foreach ($admins as $admin) {
                $this->forgetHeaderCacheForUser((int) $admin->id);
            }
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
            'draft'      => ['label' => __('مسودة جديدة'), 'color' => 'secondary', 'icon' => 'edit_note'],
            'building'   => ['label' => __('بدء بناء التطبيق الآلي'), 'color' => 'info', 'icon' => 'construction'],
            'failed'     => ['label' => __('فشل بناء التطبيق'), 'color' => 'danger', 'icon' => 'cancel'],
            'ready'      => ['label' => __('التطبيق جاهز للتحميل'), 'color' => 'success', 'icon' => 'check_circle'],
            'submitted'  => ['label' => __('تم رفع التطبيق للمتجر'), 'color' => 'primary', 'icon' => 'upload'],
            'in_review'  => ['label' => __('التطبيق قيد مراجعة المتجر'), 'color' => 'warning', 'icon' => 'pending'],
            'published'  => ['label' => __('تم نشر التطبيق رسمياً'), 'color' => 'success', 'icon' => 'rocket_launch'],
            'rejected'   => ['label' => __('تم رفض التطبيق من المتجر'), 'color' => 'danger', 'icon' => 'cancel'],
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
     * Get unread notifications count for a user (filtered by current Spatie permissions).
     */
    public function getUnreadCount(User $user): int
    {
        return $this->authorizedNotificationsQuery($user, true)->count();
    }

    /**
     * Get recent notifications for navbar dropdown (filtered by current Spatie permissions).
     */
    public function getRecent(User $user, int $limit = 5): Collection
    {
        return $this->authorizedNotificationsQuery($user)
            ->select(['id', 'data', 'read_at', 'created_at'])
            ->take($limit)
            ->get();
    }

    /**
     * Get aggregated notification stats for a user (filtered by current Spatie permissions).
     *
     * @return array{total: int, unread: int, clinics: int, apps: int, subscriptions: int}
     */
    public function getStats(User $user): array
    {
        $query = $this->authorizedNotificationsQuery($user);
        $driver = $query->getConnection()->getDriverName();
        $typeExpr = $driver === 'sqlite'
            ? "json_extract(data, '$.type')"
            : "JSON_UNQUOTE(JSON_EXTRACT(data, '$.type'))";

        // The relation's latest() order is invalid for totals in strict SQL.
        $baseStats = $query
            ->reorder()
            ->selectRaw(
                "COUNT(*) as total, SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread, "
                . "SUM(CASE WHEN {$typeExpr} = 'clinic_created' THEN 1 ELSE 0 END) as clinics_count, "
                . "SUM(CASE WHEN {$typeExpr} = 'clinic_app_build' THEN 1 ELSE 0 END) as apps_count, "
                . "SUM(CASE WHEN {$typeExpr} = 'subscription_alert' THEN 1 ELSE 0 END) as subscriptions_count"
            )
            ->first();

        return [
            'total'         => (int) ($baseStats->total ?? 0),
            'unread'        => (int) ($baseStats->unread ?? 0),
            'clinics'       => (int) ($baseStats->clinics_count ?? 0),
            'apps'          => (int) ($baseStats->apps_count ?? 0),
            'subscriptions' => (int) ($baseStats->subscriptions_count ?? 0),
        ];
    }

    /**
     * Get paginated notifications with optional filtering (filtered by current Spatie permissions).
     */
    public function getPaginated(User $user, array $filters = [], int $perPage = 15): Paginator
    {
        $query = $this->authorizedNotificationsQuery($user)
            ->select(['id', 'data', 'read_at', 'created_at']);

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
            if (is_string($type) && isset(self::INDEXED_TYPE_KEYS[$type]) && $this->hasCategoryIndex($query)) {
                $query->where('perf_notification_category', self::INDEXED_TYPE_KEYS[$type]);
            }
            $query->where('data->type', $type);
        }

        return $query->simplePaginate($perPage);
    }

    private function hasCategoryIndex(MorphMany $query): bool
    {
        $connection = $query->getConnection();

        try {
            return $connection->getDriverName() === 'mysql'
                && SchemaCache::hasColumn('notifications', 'perf_notification_category', $connection->getName())
                && SchemaCache::hasTable('migrations', $connection->getName())
                && $connection->table('migrations')
                    ->where('migration', '2026_12_04_120013_add_notification_category_index')
                    ->exists();
        } catch (\Illuminate\Database\QueryException) {
            // A runtime account may be unable to read migration metadata.
            // The original JSON predicate remains a safe fallback.
            return false;
        }
    }

    /**
     * Mark a specific notification as read (only if user is still permitted to view it).
     */
    public function markAsRead(User $user, string $notificationId): ?DatabaseNotification
    {
        $notification = $this->authorizedNotificationsQuery($user)
            ->where('id', $notificationId)
            ->first();

        if ($notification && is_null($notification->read_at)) {
            $notification->markAsRead();
            $this->forgetHeaderCacheForUser((int) $user->id);
        }

        return $notification;
    }

    /**
     * Mark all authorized notifications as read for a user.
     */
    public function markAllAsRead(User $user): int
    {
        $updated = $this->authorizedNotificationsQuery($user, true)
            ->update(['read_at' => now()]);

        $this->forgetHeaderCacheForUser((int) $user->id);

        return $updated;
    }

    /**
     * Delete a notification.
     */
    public function delete(User $user, string $notificationId): bool
    {
        $deleted = (bool) $user->notifications()->where('id', $notificationId)->delete();
        if ($deleted) {
            $this->forgetHeaderCacheForUser((int) $user->id);
        }

        return $deleted;
    }

    /**
     * Clear all read notifications for a user.
     */
    public function clearAllRead(User $user): int
    {
        $deleted = $user->readNotifications()->delete();
        if ($deleted > 0) {
            $this->forgetHeaderCacheForUser((int) $user->id);
        }

        return $deleted;
    }
}
