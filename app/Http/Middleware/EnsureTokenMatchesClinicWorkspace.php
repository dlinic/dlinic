<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * EnsureTokenMatchesClinicWorkspace
 * -----------------------------------
 * يمنع استخدام Token خاص بـ Workspace معيّن للوصول إلى بيانات Workspace آخر
 * لنفس المريض/الموظف، حتى لو كان الحساب (رقم الجوال) واحدًا في الاثنين.
 *
 * السلوك:
 * - لو الـ Token صادر من تطبيق White-label (لا يحمل أي ability بصيغة "clinic:X"،
 *   لأن هذا النموذج لا يحتاج هذا القفل أصلاً - عيادة واحدة ثابتة من App Config):
 *   يُسمح بالمرور دون أي فحص إضافي (توافق كامل مع الكود القديم في 2.0).
 * - لو الـ Token صادر من تطبيق Dlinic المشتركة (يحمل ability بصيغة "clinic:X"):
 *   يجب أن تتطابق قيمة X مع الـ clinic_id المطلوب في الطلب الحالي، وإلا يُرفض
 *   الطلب فورًا (403) قبل الوصول لأي منطق تجاري.
 *
 * الاستخدام: يُطبَّق على كل Routes الخاصة بتطبيق Dlinic المشتركة
 * (وآمن أيضًا لو طُبِّق على routes/api.php بالكامل، لأنه لا يؤثر على التوكنات
 * القديمة الخاصة بتطبيقات White-label كما هو موضح أعلاه).
 */
class EnsureTokenMatchesClinicWorkspace
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! method_exists($user, 'currentAccessToken') || ! $user->currentAccessToken()) {
            abort(401, __('يجب تسجيل الدخول أولاً.'));
        }

        if ($user instanceof \Modules\Clinic\Models\ClinicStaff && $user->staff_type === 'doctor' && $user->kyc_status !== 'approved') {
            $staffClinic = $user->clinic_id ? \App\Models\Clinic::query()->find((int) $user->clinic_id) : null;
            // A trial doctor, or one who paid and waits for the KYC review, keeps the session: the
            // app registers its push token right after sign-in and the approval notice comes by push.
            $isTrialOrAwaitingKycDoctor = $staffClinic
                && ($staffClinic->isTrial() || $staffClinic->isAwaitingKycActivation());

            if (! $isTrialOrAwaitingKycDoctor) {
                $user->currentAccessToken()->delete();
                abort(403, __('لا يمكن للطبيب استخدام التطبيق قبل اعتماد ترخيص مزاولة المهنة.'));
            }
        }

        if (\App\Models\BlockedPhone::isBlocked((string) ($user->phone ?? ''))) {
            $user->currentAccessToken()->delete();
            abort(403, __('تعذر استخدام التطبيق بهذا الرقم. يرجى التواصل مع الدعم.'));
        }

        $token = $user->currentAccessToken();
        $tokenAbilities = is_array($token->abilities ?? null) ? $token->abilities : [];

        if ($user instanceof \Modules\Clinic\Models\ClinicStaff
            && ((bool) $user->must_change_password || in_array('auth:force-password-change', $tokenAbilities, true))) {
            return \App\Http\Resources\Api\ApiResponse::error(
                403,
                'يجب تغيير كلمة المرور المؤقتة قبل استخدام التطبيق.',
                'PASSWORD_CHANGE_REQUIRED'
            );
        }

        // Allow central admin bypass
        if (app(\App\Services\Tenancy\TenantManager::class)->isCentralBypassEnabled()) {
            return $next($request);
        }

        // استخراج الـ clinic_id المطلوب الوصول إليه في هذا الطلب تحديدًا
        // (من Route Parameter أولاً، ثم من الهيدر، ثم من الـ Body/Query، ثم من سياق الـ tenant أو عيادة المستخدم).
        $targetClinicId = $request->route('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? $request->input('clinic_id')
            ?? tenant_id()
            ?? optional($user)->clinic_id;

        if (! is_scalar($targetClinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $targetClinicId)) {
            throw new HttpException(400, __('لا يمكن تحديد العيادة المطلوب الوصول إليها في هذا الطلب.'));
        }

        $targetClinicId = (int) $targetClinicId;

        // استخراج أسماء الـ abilities الخاصة بالعيادة من التوكن (نتوقع صيغة "clinic:{id}")
        $clinicAbilities = collect($token->abilities ?? [])
            ->filter(fn ($ability) => preg_match('/^clinic:[1-9][0-9]*$/', (string) $ability));

        if ($clinicAbilities->isNotEmpty()) {
            $allowedClinicIds = $clinicAbilities
                ->map(fn ($ability) => (int) str_replace('clinic:', '', $ability))
                ->all();

            if (! in_array((int) $targetClinicId, $allowedClinicIds, true)) {
                throw new HttpException(403, __('هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (Workspace مختلف).'));
            }
        } else {
            // Global tokens without an explicit clinic ability must have a concrete user membership.
            if (! $user->clinic_id) {
                throw new HttpException(403, __('هذا التوكن لا يملك عضوية صريحة في أي Workspace.'));
            }

            // توكن White-label أو توكن خاص بحساب مستخدم مسجل في عيادة محددة:
            // يجب التحقق من أن العيادة المطلوبة تتطابق تمامًا مع عيادة المستخدم
            if ((int) $targetClinicId !== (int) $user->clinic_id) {
                throw new HttpException(403, __('هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (العيادة لا تتطابق مع حساب المستخدم).'));
            }
        }

        return $next($request);
    }
}
