<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Clinic;
use App\Models\User;
use App\Notifications\Admin\AdminSecurityAlertNotification;
use App\Support\AdminAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class AdminSecurityAlertService
{
    /**
     * Notify all active system administrators when platform payment gateway settings or keys change.
     *
     * @param  array<int, string>  $changedFields
     */
    public function notifyPlatformPaymentGatewayUpdated(
        ?User $actor,
        string $gatewayName,
        string $mode,
        bool $isActive,
        array $changedFields,
        ?string $ipAddress = null
    ): void {
        $actorLabel = $actor ? "{$actor->name} ({$actor->email})" : 'نظام / غير محدد';
        $fieldsText = $changedFields !== [] ? implode('، ', $changedFields) : 'الإعدادات العامة';

        $details = [
            "البوابة: {$gatewayName}",
            "الوضع: {$mode}",
            'الحالة: '.($isActive ? 'مفعلة' : 'معطلة'),
            "الحقول المعدلة: {$fieldsText}",
            "المنفذ: {$actorLabel}",
            'عنوان IP: '.($ipAddress ?: 'غير متوفر'),
            'التوقيت: '.now()->format('Y-m-d H:i:s'),
        ];

        $this->dispatchToSystemAdmins(
            new AdminSecurityAlertNotification(
                title: 'تعديل إعدادات أو مفاتيح بوابة دفع المنصة',
                message: 'تم تعديل إعدادات بوابة الدفع المركزية للمنصة. يرجى التأكد من أن هذا التغيير مصرح به.',
                eventType: 'platform_payment_gateway_updated',
                details: $details,
                actionUrl: route('admin.platform-payment.index'),
                actionLabel: 'مراجعة إعدادات بوابة الدفع',
                extra: [
                    'gateway_name' => $gatewayName,
                    'mode' => $mode,
                    'is_active' => $isActive,
                    'changed_fields' => $changedFields,
                    'actor_id' => $actor?->id,
                    'ip_address' => $ipAddress,
                ]
            )
        );
    }

    /**
     * Notify all active system administrators when a clinic doctor payment gateway is modified.
     *
     * @param  array<int, string>  $changedFields
     */
    public function notifyClinicPaymentGatewayUpdated(
        ?User $actor,
        Clinic $clinic,
        int $doctorId,
        string $mode,
        bool $isActive,
        array $changedFields,
        ?string $ipAddress = null
    ): void {
        $actorLabel = $actor ? "{$actor->name} ({$actor->email})" : 'نظام / غير محدد';
        $fieldsText = $changedFields !== [] ? implode('، ', $changedFields) : 'الإعدادات العامة';

        $details = [
            "العيادة: {$clinic->name} (#{$clinic->id})",
            "معرف الطبيب: #{$doctorId}",
            "الوضع: {$mode}",
            'الحالة: '.($isActive ? 'مفعلة' : 'معطلة'),
            "الحقول المعدلة: {$fieldsText}",
            "المنفذ: {$actorLabel}",
            'عنوان IP: '.($ipAddress ?: 'غير متوفر'),
            'التوقيت: '.now()->format('Y-m-d H:i:s'),
        ];

        $this->dispatchToSystemAdmins(
            new AdminSecurityAlertNotification(
                title: 'تعديل مفاتيح بوابة دفع عيادة',
                message: "تم تعديل إعدادات بوابة Paymob لطبيب ضمن عيادة '{$clinic->name}'.",
                eventType: 'clinic_payment_gateway_updated',
                details: $details,
                actionUrl: route('admin.clinics.edit', $clinic),
                actionLabel: 'مراجعة بيانات العيادة',
                extra: [
                    'clinic_id' => $clinic->id,
                    'doctor_id' => $doctorId,
                    'mode' => $mode,
                    'is_active' => $isActive,
                    'changed_fields' => $changedFields,
                    'actor_id' => $actor?->id,
                    'ip_address' => $ipAddress,
                ]
            )
        );
    }

    /**
     * Notify all active system administrators when a new super admin account is created.
     */
    public function notifySuperAdminCreated(User $newAdmin, ?User $actor, ?string $ipAddress = null): void
    {
        $actorLabel = $actor ? "{$actor->name} ({$actor->email})" : 'نظام / غير محدد';
        $roleLabel = $newAdmin->adminRoleLabel();

        $details = [
            "المشرف الجديد: {$newAdmin->name} ({$newAdmin->email})",
            "رقم الهاتف: {$newAdmin->phone}",
            "الدور المعين: {$roleLabel}",
            'الحالة: '.($newAdmin->is_suspended ? 'موقوف' : 'نشط'),
            "تمت الإضافة بواسطة: {$actorLabel}",
            'عنوان IP: '.($ipAddress ?: 'غير متوفر'),
            'التوقيت: '.now()->format('Y-m-d H:i:s'),
        ];

        $this->dispatchToSystemAdmins(
            new AdminSecurityAlertNotification(
                title: 'إضافة مشرف جديد إلى لوحة الإدارة',
                message: "تم إنشاء حساب مشرف جديد ({$newAdmin->name}) بدور ({$roleLabel}) في لوحة التحكم المركزية.",
                eventType: 'super_admin_created',
                details: $details,
                actionUrl: route('admin.admins.index'),
                actionLabel: 'مراجعة قائمة المشرفين',
                extra: [
                    'created_admin_id' => $newAdmin->id,
                    'created_roles' => $newAdmin->getRoleNames()->all(),
                    'actor_id' => $actor?->id,
                    'ip_address' => $ipAddress,
                ]
            )
        );
    }

    /**
     * Notify active system administrators when a super admin's role, status, or existence changes.
     */
    public function notifySuperAdminModified(
        string $action,
        array $targetSummary,
        ?User $actor,
        ?string $ipAddress = null
    ): void {
        $actorLabel = $actor ? "{$actor->name} ({$actor->email})" : 'نظام / غير محدد';
        $title = $action === 'deleted'
            ? 'حذف حساب مشرف من لوحة الإدارة'
            : 'تحديث بيانات أو صلاحيات مشرف';
        $message = $action === 'deleted'
            ? "تم حذف حساب المشرف ({$targetSummary['name']} - {$targetSummary['email']}) من النظام."
            : "تم تعديل بيانات أو صلاحيات المشرف ({$targetSummary['name']} - {$targetSummary['email']}).";

        $details = [
            "المشرف المستهدف: {$targetSummary['name']} ({$targetSummary['email']})",
            'الدور: '.($targetSummary['role_label'] ?? 'غير محدد'),
            "المنفذ: {$actorLabel}",
            'عنوان IP: '.($ipAddress ?: 'غير متوفر'),
            'التوقيت: '.now()->format('Y-m-d H:i:s'),
        ];

        $this->dispatchToSystemAdmins(
            new AdminSecurityAlertNotification(
                title: $title,
                message: $message,
                eventType: $action === 'deleted' ? 'super_admin_deleted' : 'super_admin_updated',
                details: $details,
                actionUrl: route('admin.admins.index'),
                actionLabel: 'مراجعة قائمة المشرفين',
                extra: [
                    'target_admin_id' => $targetSummary['id'] ?? null,
                    'action' => $action,
                    'actor_id' => $actor?->id,
                    'ip_address' => $ipAddress,
                ]
            )
        );
    }

    /**
     * Notify the affected admin (and system admins) when 2FA is enabled or disabled.
     */
    public function notifyTwoFactorStateChanged(User $targetAdmin, bool $enabled, ?string $ipAddress = null): void
    {
        $title = $enabled ? 'تفعيل المصادقة الثنائية (2FA)' : 'تعطيل المصادقة الثنائية (2FA)';
        $message = $enabled
            ? "تم تفعيل المصادقة الثنائية (2FA) لحساب المشرف {$targetAdmin->name}."
            : "تم تعطيل المصادقة الثنائية (2FA) لحساب المشرف {$targetAdmin->name}.";

        $details = [
            "الحساب: {$targetAdmin->name} ({$targetAdmin->email})",
            'عنوان IP: '.($ipAddress ?: 'غير متوفر'),
            'التوقيت: '.now()->format('Y-m-d H:i:s'),
        ];

        $notification = new AdminSecurityAlertNotification(
            title: $title,
            message: $message,
            eventType: $enabled ? 'two_factor_enabled' : 'two_factor_disabled',
            details: $details,
            actionUrl: route('admin.profile.edit'),
            actionLabel: 'مراجعة إعدادات الأمان',
            extra: [
                'admin_id' => $targetAdmin->id,
                'enabled' => $enabled,
                'ip_address' => $ipAddress,
            ]
        );

        $recipients = $this->activeSystemAdmins()
            ->push($targetAdmin)
            ->unique('id')
            ->values();

        $this->dispatchToRecipients($recipients, $notification);
    }

    public function notifyTwoFactorRecoveryRequired(User $targetAdmin, ?string $ipAddress = null): void
    {
        $notification = new AdminSecurityAlertNotification(
            title: 'يلزم استرداد المصادقة الثنائية (2FA)',
            message: 'تم منع الوصول للحساب لتعذر قراءة بيانات 2FA. اتبع دليل الاسترداد docs/admin-two-factor-recovery.md مع إبقاء التحقق الثنائي مفعلاً.',
            eventType: 'two_factor_recovery_required',
            details: [
                "الحساب: {$targetAdmin->name} ({$targetAdmin->email})",
                'عنوان IP: '.($ipAddress ?: 'غير متوفر'),
                'التوقيت: '.now()->format('Y-m-d H:i:s'),
            ],
            extra: ['admin_id' => $targetAdmin->id, 'ip_address' => $ipAddress],
        );

        $this->dispatchToRecipients(
            $this->activeSystemAdmins()->push($targetAdmin)->unique('id')->values(),
            $notification,
        );
    }

    private function dispatchToSystemAdmins(AdminSecurityAlertNotification $notification): void
    {
        $this->dispatchToRecipients($this->activeSystemAdmins(), $notification);
    }

    /**
     * @return Collection<int, User>
     */
    private function activeSystemAdmins(): Collection
    {
        return User::query()
            ->where('is_super_admin', true)
            ->where('is_suspended', false)
            ->role(AdminAccess::ROOT_ROLE, 'web')
            ->select(['id', 'name', 'email'])
            ->get();
    }

    /**
     * @param  Collection<int, User>  $recipients
     */
    private function dispatchToRecipients(Collection $recipients, AdminSecurityAlertNotification $notification): void
    {
        if ($recipients->isEmpty()) {
            return;
        }

        try {
            Notification::send($recipients, $notification);
        } catch (\Throwable $e) {
            Log::warning('Admin security alert notification failed: '.$e->getMessage(), [
                'event_type' => $notification->eventType,
            ]);
        }
    }
}
