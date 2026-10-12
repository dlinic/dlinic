<?php

namespace App\Services\Mobile;

class TelehealthService
{
    /**
     * Get Live Chat Data
     */
    public function getChatData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'clinic_name' => 'طاقم وسكرتارية عيادة د. أحمد خليل',
            'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
            'status_text' => 'متصل الآن • متوسط الرد 5 دقائق',
            'context_notice' => 'محادثة خاصة بموعدك القادم: الخميس 19 أكتوبر - فرع المعادي',
            'messages' => [
                [
                    'sender' => 'clinic',
                    'text' => 'أهلاً بك يا أستاذ محمد. تم تأكيد موعدك مع د. أحمد خليل يوم الخميس الساعة 04:30 مساءً. هل ترغب في إرسال التحاليل السابقة لمراجعتها قبل الكشف؟',
                    'time' => '04:15 م',
                ],
                [
                    'sender' => 'patient',
                    'text' => 'مساء الخير، شكراً جداً. سأقوم برفع آخر تحليل دهون ورسم قلب عملته من أسبوع.',
                    'time' => '04:18 م',
                ],
                [
                    'sender' => 'patient',
                    'type' => 'attachment',
                    'filename' => 'Lab_Lipid_Profile_2026.pdf',
                    'filesize' => '2.4 MB',
                    'time' => '04:20 م',
                ],
                [
                    'sender' => 'clinic',
                    'text' => 'تم استلام الملف بنجاح وإرفاقه بملفك الطبي لعرضه على الطبيب فوراً.',
                    'time' => '04:22 م',
                ],
            ],
        ];
    }

    /**
     * Get Video Consultation Data
     */
    /**
     * Get the room shell only; real call credentials are issued by the protected bootstrap endpoint.
     */
    public function getVideoConsultationData(?string $roomId = null, ?string $token = null): array
    {
        $videoCall = $roomId
            ? \Modules\VideoCall\Models\VideoCall::where('room_id', $roomId)->first()
            : null;
        $user = auth('patient')->user() ?? auth()->user();
        $access = $videoCall && $user
            ? app(\Modules\VideoCall\Services\VideoCallAuthorizationService::class)->resolve(
                $videoCall,
                $user,
                (int) ($user->clinic_id ?? 0)
            )
            : null;

        if (!$videoCall || !$access) {
            return [
                'authorized' => false,
                'access_denied' => true,
                'call_id' => 0,
                'room_id' => $roomId,
                'doctor_name' => 'د. أحمد خليل',
                'patient_name' => 'المريض',
                'specialty' => 'استشاري أمراض القلب والقسطرة',
                'status' => 'لا يمكن الدخول إلى هذه المكالمة حالياً.',
                'doctor_avatar' => asset('images/default-doctor.svg'),
                'patient_avatar' => asset('images/default-avatar.svg'),
                'user_role' => null,
                'call_status' => null,
            ];
        }

        /** @var \Modules\VideoCall\Models\VideoCall $call */
        $call = $access['call'];

        return [
            'authorized' => true,
            'access_denied' => false,
            'call_id' => $call->id,
            'room_id' => $call->room_id,
            'doctor_name' => $call->doctor?->name ?? 'طبيب العيادة',
            'patient_name' => $call->patient_name ?? $call->patient?->name ?? 'المريض',
            'session_id' => 'VCON-' . $call->id,
            'specialty' => $call->doctor?->title ?? 'استشاري العيادة',
            'duration' => '30 دقيقة',
            'status' => 'غرفة الاتصال المباشر جاهزة',
            'doctor_avatar' => $call->doctor?->avatar_url ?? asset('images/default-doctor.svg'),
            'patient_avatar' => asset('images/default-avatar.svg'),
            'user_role' => $access['role'],
            'offer_creator' => $access['offer_creator'],
            'call_status' => $call->call_status,
            'bootstrap_url' => url('/api/v1/video-calls/bootstrap?room_id=' . rawurlencode((string) $call->room_id)),
        ];
    }


    /**
     * Get Audio Consultation Data
     */
    public function getAudioConsultationData(): array
    {
        return [
            'doctor_name'     => 'د. أحمد خليل',
            'specialty'       => 'استشاري أمراض القلب والقسطرة',
            'session_id'      => 'ACON-2026-302',
            'call_duration'   => '12:45',
            'initial_seconds' => 765,
            'quality'         => 'HD Voice • اتصال مشفر',
            'status_text'     => 'جاري المحادثة الصوتية مع الطبيب',
            'avatar'          => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
        ];
    }

    /**
     * Get Doctor Q&A and FAQ Data
     */
    public function getDoctorQAData(): array
    {
        $patientId = auth()->guard('patient')->id();
        return app(\Modules\Patient\Services\PatientQaService::class)->getOverview($patientId);
    }

    /**
     * Get Telehealth Pre-Call Check Data
     */
    public function getPreCallCheckData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'appointment_time' => 'اليوم 05:00 م (بعد 15 دقيقة)',
            'checklist' => [
                ['name' => 'الكاميرا وجودة الصورة', 'status' => 'جاهز ومتصل بدقة HD', 'icon' => 'videocam', 'ok' => true],
                ['name' => 'الميكروفون ونقاء الصوت', 'status' => 'تم التقاط الصوت بوضوح', 'icon' => 'mic', 'ok' => true],
                ['name' => 'سرعة واستقرار الإنترنت', 'status' => 'اتصال سريع (35 Mbps)', 'icon' => 'wifi', 'ok' => true],
                ['name' => 'إضاءة الغرفة وهدوء المكان', 'status' => 'موصى به', 'icon' => 'wb_sunny', 'ok' => true],
            ],
        ];
    }
}
