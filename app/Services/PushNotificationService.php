<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\Waitlist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PushNotificationService (Section 2.11)
 * --------------------------------------
 * الخدمة المشتركة لإرسال إشعارات الـ Push Notifications عبر Firebase (FCM).
 * تعتمد على جدول device_tokens متعدد الأشكال (Polymorphic) لكل من:
 * - المرضى (Patient)
 * - طاقم العيادة والأطباء (ClinicStaff)
 *
 * في حال عدم ضبط مفاتيح Firebase في ملف .env (FCM_SERVER_KEY):
 * تقوم الخدمة بتسجيل الـ Payload في سجل النظام (Logs) دون حدوث أي خطأ أو توقف.
 */
class PushNotificationService
{
    private const FCM_ENDPOINT = 'https://fcm.googleapis.com/fcm/send';

    // =========================================================================
    // 1. Core Sending Engine (إرسال الإشعارات والاتصال بـ Firebase)
    // =========================================================================

    /**
     * إرسال إشعار لمجموعة من التوكنات مباشرة.
     *
     * @param  string[]  $tokens  توكنات أجهزة Firebase
     * @param  string    $title   عنوان الإشعار
     * @param  string    $body    نص الإشعار
     * @param  array     $data    البيانات الإضافية (Payload)
     */
    public function send(
        array $tokens,
        string $title,
        string $body,
        array $data = []
    ): bool {
        $cleanTokens = array_values(array_filter(array_unique($tokens)));

        if (empty($cleanTokens)) {
            return false;
        }

        $serverKey = config('services.fcm.server_key');

        if (empty($serverKey)) {
            // Firebase غير مفعل بعد - تسجيل البيانات في الـ Logs لتسهيل التتبع
            Log::channel('stack')->info('[PushNotification] FCM not configured. Logged payload:', [
                'tokens_count' => count($cleanTokens),
                'tokens'       => $cleanTokens,
                'title'        => $title,
                'body'         => $body,
                'data'         => $data,
            ]);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "key={$serverKey}",
                'Content-Type'  => 'application/json',
            ])->post(self::FCM_ENDPOINT, [
                'registration_ids' => $cleanTokens,
                'notification'     => [
                    'title' => $title,
                    'body'  => $body,
                    'sound' => 'default',
                ],
                'data' => $data,
            ]);

            if ($response->failed()) {
                Log::warning('[PushNotification] FCM request failed', [
                    'status'   => $response->status(),
                    'response' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('[PushNotification] FCM dispatch error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            return false;
        }
    }

    /**
     * إرسال إشعار لمستخدم محدد (Patient أو ClinicStaff).
     */
    public function sendToUser(Model $user, string $title, string $body, array $data = []): bool
    {
        $tokens = $this->getUserTokens($user);
        return $this->send($tokens, $title, $body, $data);
    }

    /**
     * إرسال إشعار لمجموعة مستخدمين.
     */
    public function sendToUsers(iterable $users, string $title, string $body, array $data = []): bool
    {
        $allTokens = [];
        foreach ($users as $user) {
            if ($user instanceof Model) {
                $allTokens = array_merge($allTokens, $this->getUserTokens($user));
            }
        }

        return $this->send($allTokens, $title, $body, $data);
    }

    // =========================================================================
    // 2. Token Helpers (استخراج توكنات الأجهزة)
    // =========================================================================

    /**
     * استخراج التوكنات الخاصة بمستخدم معين (Patient أو ClinicStaff).
     *
     * @return string[]
     */
    public function getUserTokens(Model $user): array
    {
        return DeviceToken::where('tokenable_type', get_class($user))
            ->where('tokenable_id', $user->getKey())
            ->pluck('token')
            ->toArray();
    }

    /**
     * استخراج توكنات مريض واحد أو مجموعة مرضى.
     *
     * @param  int|int[]  $patientIds
     * @return string[]
     */
    public function getPatientTokens(int|array $patientIds): array
    {
        $ids = is_array($patientIds) ? $patientIds : [$patientIds];

        return DeviceToken::where('tokenable_type', Patient::class)
            ->whereIn('tokenable_id', $ids)
            ->pluck('token')
            ->toArray();
    }

    /**
     * استخراج توكنات موظفي العيادة مع إمكانية الفلترة حسب الصلاحية المطلوبة.
     *
     * @param  int          $clinicId
     * @param  string|null  $permission  مفتاح الصلاحية (مثل manage_appointments أو manage_chat)
     * @return string[]
     */
    public function getStaffTokensForClinic(int $clinicId, ?string $permission = null): array
    {
        $staffQuery = ClinicStaff::where('clinic_id', $clinicId)
            ->where('is_active', true);

        if ($permission) {
            $staffQuery->with('role.permissions');
            $staff = $staffQuery->get()->filter(fn (ClinicStaff $s) => $s->hasPermission($permission));
            $staffIds = $staff->pluck('id')->toArray();
        } else {
            $staffIds = $staffQuery->pluck('id')->toArray();
        }

        if (empty($staffIds)) {
            return [];
        }

        return DeviceToken::where('tokenable_type', ClinicStaff::class)
            ->whereIn('tokenable_id', $staffIds)
            ->pluck('token')
            ->toArray();
    }

    // =========================================================================
    // 3. Operational Events (أحداث العمليات والإشعارات التخصصية)
    // =========================================================================

    /**
     * إشعار رسالة شات جديدة.
     * - إذا كان المرسل مريضاً: يُرسل الإشعار لطاقم العيادة أصحاب صلاحية manage_chat.
     * - إذا كان المرسل موظفاً: يُرسل الإشعار للمريض.
     */
    public function notifyNewMessage(ChatConversation $conversation, ChatMessage $message): void
    {
        if ($message->sender_type === 'patient') {
            $tokens = $this->getStaffTokensForClinic($conversation->clinic_id, 'manage_chat');
            $patientName = $conversation->patient?->name ?? 'مريض';
            $title  = "رسالة جديدة من {$patientName}";
            $body   = $this->truncate($message->message);
        } else {
            $tokens = $this->getPatientTokens($conversation->patient_id);
            $clinicName = $conversation->clinic?->name ?? 'العيادة';
            $title  = "رسالة جديدة من {$clinicName}";
            $body   = $this->truncate($message->message);
        }

        if (empty($tokens)) {
            return;
        }

        $this->send($tokens, $title, $body, [
            'type'            => 'new_chat_message',
            'conversation_id' => (string) $conversation->id,
            'clinic_id'       => (string) $conversation->clinic_id,
        ]);
    }

    /**
     * إشعار إلغاء يوم كامل لجميع المرضى المتأثرين في فرع وتاريخ معين.
     *
     * @param  Branch               $branch
     * @param  string               $date
     * @param  iterable<Appointment> $affectedAppointments
     */
    public function notifyDayCancelled(Branch $branch, string $date, iterable $affectedAppointments): void
    {
        $patientIds = [];
        foreach ($affectedAppointments as $appt) {
            if ($appt->patient_id) {
                $patientIds[] = $appt->patient_id;
            }
        }

        $patientIds = array_unique($patientIds);
        if (empty($patientIds)) {
            return;
        }

        $tokens = $this->getPatientTokens($patientIds);
        if (empty($tokens)) {
            return;
        }

        $clinicName = $branch->clinic?->name ?? 'العيادة';
        $branchName = $branch->name;

        $title = "إلغاء المواعيد - {$clinicName}";
        $body  = "نعتذر منكم، تم إلغاء جميع مواعيد يوم {$date} في فرع {$branchName}. يرجى حجز موعد جديد أو التواصل معنا.";

        $this->send($tokens, $title, $body, [
            'type'      => 'day_cancelled',
            'branch_id' => (string) $branch->id,
            'clinic_id' => (string) $branch->clinic_id,
            'date'      => $date,
        ]);
    }

    /**
     * رسالة تشغيلية: تأكيد حجز موعد مع تاريخ ووقت وموقع الفرع.
     */
    public function notifyAppointmentConfirmed(Appointment $appointment): void
    {
        if (!$appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);
        if (empty($tokens)) {
            return;
        }

        $clinicName    = $appointment->clinic?->name ?? 'العيادة';
        $branchName    = $appointment->branch?->name ?? 'الفرع الرئيسي';
        $branchAddress = $appointment->branch?->address;

        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        $time = $appointment->start_time
            ? date('H:i', strtotime($appointment->start_time))
            : '';

        $title = "تأكيد الحجز - {$clinicName}";
        $locationText = $branchAddress ? " ({$branchAddress})" : "";
        $body  = "تم تأكيد حجز موعدك بنجاح! التاريخ: {$date} | الوقت: {$time} | الفرع: {$branchName}{$locationText}. كود الحجز: {$appointment->booking_code}";

        $this->send($tokens, $title, $body, [
            'type'             => 'appointment_confirmed',
            'appointment_id'   => (string) $appointment->id,
            'booking_code'     => (string) $appointment->booking_code,
            'appointment_date' => (string) $date,
            'start_time'       => (string) $time,
            'branch_id'        => (string) $appointment->branch_id,
            'branch_name'      => (string) $branchName,
            'clinic_id'        => (string) $appointment->clinic_id,
        ]);
    }

    /**
     * إشعار تسجيل طلب حجز جديد.
     * - إذا كان الحجز من المريض: يُرسل الإشعار لطاقم العيادة المسئول عن المواعيد.
     * - إذا كان الحجز مسجلاً بواسطة الطاقم: يُرسل إشعار تأكيد مبدئي للمريض.
     */
    public function notifyNewAppointment(Appointment $appointment, $actingUser = null): void
    {
        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع الرئيسي';
        $date       = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time       = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient || $actingUser === null) {
            // المريض هو من حجز ← إشعار لطاقم العيادة
            $tokens = $this->getStaffTokensForClinic((int) $appointment->clinic_id, 'manage_appointments');
            if (empty($tokens)) {
                return;
            }

            $patientName = $appointment->patient?->name ?? 'مريض جديد';
            $title = "طلب حجز موعد جديد";
            $body  = "حجز جديد قيد المراجعة من {$patientName} ليوم {$date} الساعة {$time} في فرع {$branchName}.";

            $this->send($tokens, $title, $body, [
                'type'           => 'new_appointment',
                'appointment_id' => (string) $appointment->id,
                'booking_code'   => (string) $appointment->booking_code,
                'clinic_id'      => (string) $appointment->clinic_id,
            ]);
        } else {
            // الطاقم هو من قام بالحجز للمريض ← إشعار للمريض
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);
            if (empty($tokens)) {
                return;
            }

            $title = "حجز موعد جديد - {$clinicName}";
            $body  = "تم تسجيل طلب حجز جديد لك ليوم {$date} الساعة {$time} في فرع {$branchName}.";

            $this->send($tokens, $title, $body, [
                'type'           => 'new_appointment',
                'appointment_id' => (string) $appointment->id,
                'booking_code'   => (string) $appointment->booking_code,
                'clinic_id'      => (string) $appointment->clinic_id,
            ]);
        }
    }

    /**
     * إشعار رفض طلب الحجز.
     */
    public function notifyAppointmentRejected(Appointment $appointment, ?string $reason = null): void
    {
        if (!$appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);
        if (empty($tokens)) {
            return;
        }

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $date       = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        $title = "تحديث بشأن حجزك - {$clinicName}";
        $reasonText = $reason ? ": {$reason}" : " من قِبل العيادة.";
        $body  = "نعتذر، تم رفض طلب حجزك ليوم {$date}{$reasonText}";

        $this->send($tokens, $title, $body, [
            'type'           => 'appointment_rejected',
            'appointment_id' => (string) $appointment->id,
            'clinic_id'      => (string) $appointment->clinic_id,
            'reason'         => (string) ($reason ?? ''),
        ]);
    }

    /**
     * إشعار إلغاء موعد فردي.
     * - إذا ألغاه المريض: يُخطر الطاقم.
     * - إذا ألغاه الطاقم: يُخطر المريض.
     */
    public function notifyAppointmentCancelled(
        Appointment $appointment,
        $actingUser = null,
        ?string $reason = null
    ): void {
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient) {
            // المريض ألغى موعده ← إشعار للطاقم
            $tokens = $this->getStaffTokensForClinic((int) $appointment->clinic_id, 'manage_appointments');
            if (empty($tokens)) {
                return;
            }

            $patientName = $appointment->patient?->name ?? 'المريض';
            $title = "إلغاء موعد كشف";
            $body  = "قام {$patientName} بإلغاء موعده المقبول ليوم {$date} الساعة {$time}." . ($reason ? " السبب: {$reason}" : "");

            $this->send($tokens, $title, $body, [
                'type'           => 'appointment_cancelled',
                'appointment_id' => (string) $appointment->id,
                'cancelled_by'   => 'patient',
                'clinic_id'      => (string) $appointment->clinic_id,
            ]);
        } else {
            // العيادة ألغت الموعد ← إشعار للمريض
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);
            if (empty($tokens)) {
                return;
            }

            $clinicName = $appointment->clinic?->name ?? 'العيادة';
            $title = "إلغاء الموعد - {$clinicName}";
            $body  = "تم إلغاء موعدك ليوم {$date} الساعة {$time}." . ($reason ? " السبب: {$reason}" : "");

            $this->send($tokens, $title, $body, [
                'type'           => 'appointment_cancelled',
                'appointment_id' => (string) $appointment->id,
                'cancelled_by'   => 'clinic',
                'clinic_id'      => (string) $appointment->clinic_id,
            ]);
        }
    }

    /**
     * إشعار تعديل الموعد وإعادة جدولته.
     */
    public function notifyAppointmentRescheduled(Appointment $appointment, $actingUser = null): void
    {
        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع';
        $date       = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time       = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient) {
            // المريض عدل موعده ← إخطار الطاقم
            $tokens = $this->getStaffTokensForClinic((int) $appointment->clinic_id, 'manage_appointments');
            if (empty($tokens)) {
                return;
            }

            $patientName = $appointment->patient?->name ?? 'المريض';
            $title = "تعديل موعد كشف";
            $body  = "قام المريض {$patientName} بتعديل موعده ليصبح يوم {$date} الساعة {$time} في فرع {$branchName}.";

            $this->send($tokens, $title, $body, [
                'type'           => 'appointment_rescheduled',
                'appointment_id' => (string) $appointment->id,
                'clinic_id'      => (string) $appointment->clinic_id,
            ]);
        } else {
            // الطاقم عدل موعد المريض ← إخطار المريض
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);
            if (empty($tokens)) {
                return;
            }

            $title = "تعديل موعد الحجز - {$clinicName}";
            $body  = "تم تعديل موعد كشفك ليصبح يوم {$date} الساعة {$time} في فرع {$branchName}.";

            $this->send($tokens, $title, $body, [
                'type'           => 'appointment_rescheduled',
                'appointment_id' => (string) $appointment->id,
                'clinic_id'      => (string) $appointment->clinic_id,
            ]);
        }
    }

    /**
     * إشعار ترقية مريض من قائمة الانتظار إلى موعد محجوز.
     */
    public function notifyWaitlistPromoted(Waitlist $waitlist, Appointment $appointment): void
    {
        $tokens = $this->getPatientTokens((int) $waitlist->patient_id);
        if (empty($tokens)) {
            return;
        }

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع';
        $date       = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time       = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        $title = "توفر موعد من قائمة الانتظار - {$clinicName}";
        $body  = "يسرنا إبلاغك بتوفر موعد لك! تم حجز موعد يوم {$date} الساعة {$time} في فرع {$branchName}. كود الحجز: {$appointment->booking_code}";

        $this->send($tokens, $title, $body, [
            'type'           => 'waitlist_promoted',
            'appointment_id' => (string) $appointment->id,
            'booking_code'   => (string) $appointment->booking_code,
            'clinic_id'      => (string) $appointment->clinic_id,
        ]);
    }

    // =========================================================================
    // 4. Helper Utilities
    // =========================================================================

    /**
     * قص نصوص الرسائل الطويلة للمعاينة في الإشعار.
     */
    private function truncate(string $text, int $limit = 100): string
    {
        return mb_strlen($text) > $limit
            ? mb_substr($text, 0, $limit - 3) . '...'
            : $text;
    }
}
