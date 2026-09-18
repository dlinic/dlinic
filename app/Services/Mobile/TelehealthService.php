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
    public function getVideoConsultationData(?string $roomId = null, ?string $token = null): array
    {
        $videoCall = null;
        if ($roomId) {
            $videoCall = \Modules\VideoCall\Models\VideoCall::where('room_id', $roomId)->first();
        }

        if ($videoCall) {
            if ($token && $videoCall->call_token === $token && !auth()->check()) {
                if (!$videoCall->patient_id && !empty($videoCall->patient_phone)) {
                    $patient = \App\Models\Patient::firstOrCreate(
                        ['clinic_id' => $videoCall->clinic_id, 'phone' => $videoCall->patient_phone],
                        ['name' => $videoCall->patient_name ?? 'مريض', 'is_active' => true]
                    );
                    $videoCall->update(['patient_id' => $patient->id]);
                    auth('patient')->login($patient);
                } elseif ($videoCall->patient_id) {
                    auth('patient')->loginUsingId($videoCall->patient_id);
                }
            }

            $signalingService = app(\Modules\VideoCall\Services\WebRtcSignalingService::class);
            $iceServers = $signalingService->getIceServers();
            $user = auth()->user();
            $isDoctor = ($user instanceof \App\Models\ClinicStaff);

            return [
                'call_id'        => $videoCall->id,
                'room_id'        => $videoCall->room_id,
                'call_token'     => $videoCall->call_token,
                'doctor_name'    => $videoCall->doctor?->name ?? 'د. أحمد خليل',
                'patient_name'   => $videoCall->patient_name ?? $videoCall->patient?->name ?? 'المريض',
                'session_id'     => 'VCON-' . $videoCall->id,
                'specialty'      => $videoCall->doctor?->title ?? 'استشاري العيادة',
                'duration'       => '30 دقيقة',
                'status'         => 'غرفة الاتصال المباشر جاهزة',
                'doctor_avatar'  => $videoCall->doctor?->avatar_url ?? 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
                'patient_avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
                'ice_servers'    => $iceServers,
                'user_role'      => $isDoctor ? 'doctor' : 'patient',
                'call_status'    => $videoCall->call_status,
            ];
        }

        return [
            'call_id'        => 0,
            'room_id'        => 'room_demo_' . uniqid(),
            'call_token'     => '',
            'doctor_name'    => 'د. أحمد خليل',
            'patient_name'   => 'المريض',
            'session_id'     => 'VCON-2026-881',
            'specialty'      => 'استشاري أمراض القلب والقسطرة',
            'duration'       => '20 دقيقة',
            'status'         => 'غرفة الاتصال المباشر جاهزة',
            'doctor_avatar'  => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
            'patient_avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
            'ice_servers'    => app(\Modules\VideoCall\Services\WebRtcSignalingService::class)->getIceServers(),
            'user_role'      => 'patient',
            'call_status'    => 'confirmed',
        ];
    }

    /**
     * Get Audio Consultation Data
     */
    public function getAudioConsultationData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'session_id' => 'ACON-2026-302',
            'call_duration' => '12:45',
            'quality' => 'HD Voice • اتصال مشفر',
            'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',
        ];
    }

    /**
     * Get Doctor Q&A and FAQ Data
     */
    public function getDoctorQAData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'categories' => ['الكل', 'ضغط الدم', 'أدوية القلب', 'القسطرة', 'التغذية'],
            'faqs' => [
                [
                    'q' => 'هل نغزات الصدر تعني بالضرورة وجود مشكلة في الشرايين التاجية؟',
                    'a' => 'ليست كل نغزة تعني مشكلة بالشرايين، فأغلب النغزات العابرة سببها تقلصات عضلية أو توتر أو قولون عصبي، لكن إذا صاحبت النغزة ضيق تنفس أو تعرق أو امتداد للألم للكتف الأيسر فيجب الفحص الفوري وعمل رسم قلب.',
                    'views' => '3.4K',
                ],
                [
                    'q' => 'ما هو الوقت الأنسب لتناول أدوية الضغط في اليوم؟',
                    'a' => 'يُفضل عادة تناول أدوية الضغط في الصباح الباكر مع الإفطار، إلا إذا أوصى الطبيب بجرعة مسائية لمرضى ارتفاع الضغط الليلي.',
                    'views' => '2.8K',
                ],
                [
                    'q' => 'كم المدة اللازمة للراحة والتعافي بعد إجراء القسطرة التشخيصية؟',
                    'a' => 'القسطرة التشخيصية من شريان اليد تسمح للمريض بالعودة للمنزل في نفس اليوم وممارسة النشاط الخفيف بعد 24 إلى 48 ساعة.',
                    'views' => '5.1K',
                ],
            ],
        ];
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
