<?php

namespace App\Http\Middleware;

use App\Models\ClinicFeature;
use App\Http\Resources\Api\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckStaffPermission
 * ----------------------
 * يتحقق من أن المستخدم الحالي يملك الـ Permission المطلوبة قبل السماح له
 * بالوصول إلى الـ Route.
 *
 * السلوك:
 * - الدكتور (staff_type === 'doctor'): يمر مباشرة بلا فحص (يملك كل الصلاحيات دائماً).
 * - غير ذلك: يتحقق من أن الـ Role المرتبط بالموظف يحتوي على الـ Permission المطلوبة،
 *   ومن أن الـ Feature المرتبطة بهذه الصلاحية مفعّلة في العيادة (Feature Flag check).
 *
 * الاستخدام في Routes:
 *   ->middleware('staff.permission:manage_appointments')
 */
class CheckStaffPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  string  ...$permissions  مفاتيح الصلاحيات المطلوبة (مثال: view_patients, manage_patients)
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error(401, __('يجب تسجيل الدخول أولاً.'), 'AUTHENTICATION_REQUIRED');
        }

        // هذا الإجراء مخصص لطاقم العيادة فقط
        if (! ($user instanceof \App\Models\ClinicStaff || $user instanceof \Modules\Clinic\Models\ClinicStaff)) {
            return ApiResponse::error(403, __('هذا الإجراء متاح لطاقم العيادة فقط.'), 'STAFF_ONLY');
        }

        if (! $user->is_active || ($request->user()->clinic_id && (int) $request->user()->clinic_id !== (int) ($request->header('X-Clinic-ID') ?: $request->input('clinic_id') ?: $request->user()->clinic_id))) {
            return $this->forbidden();
        }

        $tokenAbilities = is_array($user->currentAccessToken()?->abilities ?? null)
            ? $user->currentAccessToken()->abilities
            : [];
        if ((bool) $user->must_change_password || in_array('auth:force-password-change', $tokenAbilities, true)) {
            return ApiResponse::error(
                403,
                __('يجب تغيير كلمة المرور المؤقتة قبل استخدام التطبيق.'),
                'PASSWORD_CHANGE_REQUIRED'
            );
        }

        // An active doctor is the clinic owner/operator and may administer the
        // clinic. The tenant and active-account checks above still apply.
        if ($user->staff_type === 'doctor') {
            return $next($request);
        }

        // الموظف يجب أن يكون مرتبطاً بـ Role
        if (! $user->role) {
            return $this->forbidden();
        }

        $clinicId = $user->clinic_id;
        $enabledFeatureIds = ClinicFeature::where('clinic_id', $clinicId)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();

        // التحقق من أن أياً من الصلاحيات المطلوبة موجودة في الـ Role وأن الـ Feature مفعّلة
        $hasPermission = $user->role
            ->permissions()
            ->whereIn('key', $permissions)
            ->where('is_active', true)
            ->where(function ($q) use ($enabledFeatureIds) {
                $q->whereNull('feature_id')
                    ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->exists();

        if (! $hasPermission) {
            return $this->forbidden($permissions[0] ?? null);
        }

        return $next($request);
    }

    /**
     * إرجاع استجابة رفض موحدة أو مخصصة حسب مفتاح الصلاحية.
     */
    private function forbidden(?string $permission = null): Response
    {
        $messages = [
            'manage_branch_schedule' => __('ليس لديك صلاحية لإدارة جداول الفروع والاستثناءات.'),
            'manage_appointments' => __('ليس لديك صلاحية لحجز وإدارة المواعيد.'),
            'manage_clinic_settings' => __('ليس لديك صلاحية لإدارة إعدادات العيادة.'),
            'manage_staff' => __('ليس لديك صلاحية لإدارة طاقم العمل والموظفين.'),
            'view_patients' => __('ليس لديك صلاحية لعرض بيانات ومتابعة المرضى.'),
            'manage_patients' => __('ليس لديك صلاحية لتعديل وإدارة بيانات المرضى.'),
            'view_medical_records' => __('ليس لديك صلاحية لفتح الملف الطبي للمرضى.'),
            'manage_chat' => __('ليس لديك صلاحية للتواصل مع المرضى عبر الشات.'),
            'manage_media' => __('ليس لديك صلاحية لإدارة ورفع وسائط وفيديوهات العيادة.'),
            'manage_services' => __('ليس لديك صلاحية لإدارة خدمات وأسعار العيادة.'),
            'manage_terms_and_policies' => __('ليس لديك صلاحية لإدارة وتعديل الشروط والأحكام أو سياسة الخصوصية للعيادة.'),
            'manage_notifications' => __('ليس لديك صلاحية لإرسال الإشعارات الجماعية للمرضى.'),
            'view_payments' => __('ليس لديك صلاحية للاطلاع على المدفوعات والتقارير المالية للعيادة.'),
        ];

        return ApiResponse::error(
            403,
            ($permission && isset($messages[$permission]))
                ? $messages[$permission]
                : __('ليس لديك صلاحية للقيام بهذا الإجراء.'),
            'PERMISSION_DENIED',
            $permission ? ['permission' => [$permission]] : []
        );
    }
}
