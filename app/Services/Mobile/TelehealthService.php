<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use Modules\Patient\Services\PatientQaService;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Services\VideoCallAuthorizationService;

class TelehealthService
{
    /**
     * Resolve active clinic context for telehealth operations.
     */
    public function resolveClinic(): ?Clinic
    {
        $sessionClinicId = session('active_clinic_id') ?? request()->cookie('active_clinic_id') ?? request()->query('clinic_id');
        if ($sessionClinicId) {
            $clinic = Clinic::where('id', (int) $sessionClinicId)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        $user = auth('patient')->user() ?? auth()->user();
        if ($user && ! empty($user->clinic_id)) {
            $clinic = Clinic::where('id', (int) $user->clinic_id)->where('status', 'active')->first();
            if ($clinic) {
                return $clinic;
            }
        }

        // Public telehealth pages must not select an arbitrary clinic or expose
        // placeholder doctor data. A real clinic context is required.
        return null;
    }

    /**
     * Resolve doctor name for the clinic.
     */
    public function resolveDoctorName(?Clinic $clinic): string
    {
        return $clinic?->doctor_name
            ?? $clinic?->doctorOwner()?->user?->name
            ?? $clinic?->user?->name
            ?? 'طبيب العيادة';
    }

    /**
     * Get Live Chat Data
     */
    public function getChatData(): array
    {
        $clinic = $this->resolveClinic();
        $doctorName = $this->resolveDoctorName($clinic);

        if (! $clinic) {
            return [
                'doctor_name' => $doctorName,
                'clinic_name' => 'العيادة',
                'avatar' => asset('images/default-doctor.svg'),
                'status_text' => 'لا توجد عيادة محددة',
                'context_notice' => 'اختر مساحة عمل لبدء المحادثة.',
                'messages' => [],
            ];
        }

        $messages = [];
        $user = auth('patient')->user() ?? auth()->user();
        $patientId = $user instanceof \App\Models\Patient ? $user->id : (
            \Illuminate\Support\Facades\Schema::hasTable('patients')
                ? (\App\Models\Patient::where('clinic_id', $clinic->id)->value('id') ?? \App\Models\Patient::value('id'))
                : null
        );

        if ($patientId && \Illuminate\Support\Facades\Schema::hasTable('chat_conversations') && \Illuminate\Support\Facades\Schema::hasTable('chat_messages')) {
            $conversation = \App\Models\ChatConversation::where('clinic_id', $clinic->id)
                ->where('patient_id', $patientId)
                ->first();

            if ($conversation) {
                $dbMessages = \App\Models\ChatMessage::where('chat_conversation_id', $conversation->id)
                    ->orderBy('created_at', 'asc')
                    ->get();

                if ($dbMessages->isNotEmpty()) {
                    foreach ($dbMessages as $msg) {
                        $messages[] = [
                            'sender' => $msg->sender_type === 'patient' ? 'patient' : 'clinic',
                            'text' => $msg->message,
                            'type' => $msg->type ?? 'text',
                            'filename' => $msg->file_name,
                            'filesize' => $msg->file_size,
                            'time' => $msg->created_at ? $msg->created_at->translatedFormat('h:i A') : now()->translatedFormat('h:i A'),
                        ];
                    }
                }
            }
        }

        if (empty($messages)) {
            $messages = [
                [
                    'sender' => 'clinic',
                    'text' => 'أهلاً بك. تم تأكيد موعدك مع '.$doctorName.'. هل ترغب في إرسال أي تحاليل أو تقارير سابقة لمراجعتها قبل بدء الجلسة؟',
                    'time' => '04:15 م',
                ],
                [
                    'sender' => 'patient',
                    'text' => 'مساء الخير، شكراً جداً. سأقوم برفع آخر الفحوصات الطبية للمراجعة.',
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
            ];
        }

        return [
            'doctor_name' => $doctorName,
            'clinic_name' => 'طاقم وسكرتارية '.$clinic->name,
            'avatar' => asset('images/default-doctor.svg'),
            'status_text' => 'متصل الآن • متوسط الرد 5 دقائق',
            'context_notice' => 'محادثة استشارة طبية خاصة - '.$clinic->name,
            'messages' => $messages,
        ];
    }

    /**
     * Get Video Consultation Data
     */
    public function getVideoConsultationData(?string $roomId = null, ?string $token = null): array
    {
        $clinic = $this->resolveClinic();
        $user = auth('patient')->user() ?? auth()->user();

        $videoCall = $roomId
            ? VideoCall::where('room_id', $roomId)->first()
            : null;

        if (! $videoCall && $user) {
            $videoCall = VideoCall::where('patient_id', $user->id)
                ->whereIn('call_status', ['confirmed', 'scheduled', 'pending_approval', 'in_progress'])
                ->latest()
                ->first();
        }

        $access = $videoCall && $user
            ? app(VideoCallAuthorizationService::class)->resolve(
                $videoCall,
                $user,
                (int) ($user->clinic_id ?? $videoCall->clinic_id)
            )
            : null;

        $doctorName = $this->resolveDoctorName($clinic);
        $specialty = $clinic?->specialty?->name ?? 'الاستشارات الطبية المتخصصة';
        $patientName = $user?->name ?? 'المريض';

        if ($videoCall) {
            $doctorName = $videoCall->doctor?->name
                ?? $videoCall->clinicStaff?->user?->name
                ?? $doctorName;
            $patientName = $videoCall->patient_name
                ?? $videoCall->patient?->name
                ?? $patientName;
            $specialty = $videoCall->doctor?->title
                ?? $videoCall->clinicStaff?->job_title
                ?? $specialty;

            return [
                'authorized' => true,
                'access_denied' => false,
                'call_id' => $videoCall->id,
                'room_id' => $videoCall->room_id,
                'doctor_name' => $doctorName,
                'patient_name' => $patientName,
                'session_id' => 'VCON-'.$videoCall->id,
                'specialty' => $specialty,
                'duration' => '30 دقيقة',
                'status' => 'غرفة الاتصال المباشر جاهزة',
                'doctor_avatar' => $videoCall->doctor?->avatar_url ?? asset('images/default-doctor.svg'),
                'patient_avatar' => asset('images/default-avatar.svg'),
                'user_role' => $access['role'] ?? 'patient',
                'offer_creator' => $access['offer_creator'] ?? false,
                'call_status' => $videoCall->call_status,
                'bootstrap_url' => url('/api/v1/video-calls/bootstrap?room_id='.rawurlencode((string) $videoCall->room_id)),
            ];
        }

        return [
            'authorized' => false,
            'access_denied' => true,
            'call_id' => null,
            'room_id' => null,
            'doctor_name' => $doctorName,
            'patient_name' => $patientName,
            'session_id' => null,
            'specialty' => $specialty,
            'duration' => null,
            'status' => 'لا توجد مكالمة فيديو مرتبطة بموعد.',
            'doctor_avatar' => asset('images/default-doctor.svg'),
            'patient_avatar' => asset('images/default-avatar.svg'),
            'user_role' => null,
            'offer_creator' => false,
            'call_status' => null,
            'bootstrap_url' => null,
        ];
    }

    /**
     * Get Audio Consultation Data
     */
    public function getAudioConsultationData(): array
    {
        $clinic = $this->resolveClinic();
        $doctorName = $this->resolveDoctorName($clinic);
        $specialty = $clinic?->specialty?->name ?? 'الاستشارات الطبية المتخصصة';

        return [
            'doctor_name' => $doctorName,
            'specialty' => $specialty,
            'session_id' => 'ACON-'.date('Y').'-302',
            'call_duration' => '12:45',
            'initial_seconds' => 765,
            'quality' => 'HD Voice • اتصال مشفر',
            'status_text' => 'جاري المحادثة الصوتية مع الطبيب',
            'avatar' => asset('images/default-doctor.svg'),
        ];
    }

    /**
     * Get Doctor Q&A and FAQ Data
     */
    public function getDoctorQAData(): array
    {

        //        return [
        //            'doctor_name' => 'د. أحمد خليل',
        //            'specialty' => 'استشاري أمراض القلب والقسطرة التداخلية',
        //            'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
        //            'badge' => 'موثق ومعتمد طبياً',
        //            'stats' => [
        //                'total_answers' => '1,420+',
        //                'patients_helped' => '18.5K',
        //                'avg_response' => 'أقل من ساعتين',
        //            ],
        //            'categories' => [
        //                ['id' => 'all', 'name' => 'الكل', 'icon' => 'apps', 'count' => 6],
        //                ['id' => 'bp', 'name' => 'ضغط الدم', 'icon' => 'vital_signs', 'count' => 2],
        //                ['id' => 'meds', 'name' => 'أدوية القلب', 'icon' => 'medication', 'count' => 2],
        //                ['id' => 'cath', 'name' => 'القسطرة والشرايين', 'icon' => 'cardiology', 'count' => 1],
        //                ['id' => 'diet', 'name' => 'التغذية والرياضة', 'icon' => 'nutrition', 'count' => 1],
        //            ],
        //            'faqs' => [
        //                [
        //                    'id' => 1,
        //                    'category_id' => 'bp',
        //                    'q' => 'هل نغزات الصدر تعني بالضرورة وجود مشكلة خطيرة في الشرايين التاجية؟',
        //                    'preview' => 'ليست كل نغزة تعني مشكلة بالشرايين التاجية...',
        //                    'a' => 'ليست كل نغزة بالصدر تعني مشكلة بالشرايين. أغلب النغزات العابرة والسطحية سببها تقلصات عضلية بجدار الصدر أو ارتداد حمضي مريئي أو توتر نفسي وعصبي. لكن يجب التوجه للطوارئ فوراً إذا كان الألم ضاغطاً كحجر على منتصف الصدر وممتداً للكتف الأيسر أو الفك ومصحوباً بتعرق بارد.',
        //                    'doctor_note' => 'أنصح بإجراء رسم قلب إلكتروني واختبار جهد إذا كان الألم يتكرر أثناء المشي أو صعود الدرج.',
        //                    'views' => '4.8K',
        //                    'likes' => 342,
        //                    'date' => 'منذ 3 أيام',
        //                    'tags' => ['آلام الصدر', 'الشرايين', 'رسم قلب'],
        //                ],
        //                [
        //                    'id' => 2,
        //                    'category_id' => 'bp',
        //                    'q' => 'ما هو الوقت الأنسب لتناول أدوية علاج ضغط الدم في اليوم؟',
        //                    'preview' => 'يُفضل عادة تناول أدوية الضغط في الصباح الباكر مع وجبة الإفطار...',
        //                    'a' => 'القاعدة العامة تفضل تناول أدوية الضغط صباحاً، لكن الدراسات الحديثة أثبتت أن المرضى الذين يعانون من ارتفاع الضغط الليلي (Nocturnal Hypertension) يستفيدون أكثر من تناول جرعة المساء قبل النوم لتقليل مخاطر الجلطات الصباحية.',
        //                    'doctor_note' => 'يجب الرجوع لجرعتك المحددة ومراقبة قياسات جهاز الضغط المنزلي أسبوعياً وتسجيلها بملفك.',
        //                    'views' => '3.6K',
        //                    'likes' => 289,
        //                    'date' => 'منذ أسبوع',
        //                    'tags' => ['أدوية الضغط', 'الجرعات', 'متابعة منزلية'],
        //                ],
        //                [
        //                    'id' => 3,
        //                    'category_id' => 'cath',
        //                    'q' => 'كم المدة اللازمة للراحة والتعافي بعد إجراء القسطرة التشخيصية؟',
        //                    'preview' => 'القسطرة من شريان اليد (الرسغ) تسمح بالعودة للمنزل في نفس اليوم...',
        //                    'a' => 'إذا كانت القسطرة عبر الشريان الكعبري بالرسغ (Radial)، فيمكن للمريض المشي مباشرة والخروج من المستشفى بعد 4-6 ساعات، والعودة للعمل المكتبي بعد 48 ساعة مع تجنب رفع أوزان ثقيلة باليد المعالجة لمدة 5 أيام.',
        //                    'doctor_note' => 'في حال حدوث أي تورم أو نزيف موضعي بمكان الشك يجب الضغط عليه والتواصل المباشر مع طوارئ العيادة.',
        //                    'views' => '6.2K',
        //                    'likes' => 512,
        //                    'date' => 'منذ أسبوعين',
        //                    'tags' => ['قسطرة قلبية', 'التعافي', 'تعليمات الخروج'],
        //                ],
        //                [
        //                    'id' => 4,
        //                    'category_id' => 'meds',
        //                    'q' => 'هل يمكن التوقف عن أدوية الكوليسترول (الستاتينات) عند انتظام التحليل؟',
        //                    'preview' => 'الجواب القاطع هو: لا يجب إيقافها دون مراجعة الطبيب المعالج...',
        //                    'a' => 'انتظام نسبة الكوليسترول بالدم هو نتيجة مباشرة لتناول الدواء وليس شفاءً نهائياً من القابلية لترسب الدهون. أدوية الستاتين تحمي بطانة الشرايين وتثبت اللويحات الدهنية لمنع حدوث الجلطات حتى مع ثبات الأرقام الطبيعية.',
        //                    'doctor_note' => 'إيقاف الدواء المفاجئ يسبب قفزة عكسية في مستويات الدهون الضارة (LDL).',
        //                    'views' => '5.1K',
        //                    'likes' => 420,
        //                    'date' => 'منذ شهر',
        //                    'tags' => ['كوليسترول', 'ستاتين', 'شرايين القلب'],
        //                ],
        //                [
        //                    'id' => 5,
        //                    'category_id' => 'meds',
        //                    'q' => 'ماذا أفعل إذا نسيت تناول جرعة مسيل الدم (مثل الأسبرين أو البلافيكس)؟',
        //                    'preview' => 'تناول الجرعة فور تذكرها، إلا إذا اقترب موعد الجرعة التالية...',
        //                    'a' => 'إذا تذكرت الجرعة في نفس اليوم فتناولها مباشرة. وإذا تذكرت في اليوم التالي أو قرب موعد الجرعة التالية، خذ جرعتك العادية فقط ولا تضاعف الجرعة مطلقاً لتجنب مخاطر النزيف الحاد.',
        //                    'doctor_note' => 'استخدم منبه الأدوية المدمج في تطبيق العيادة لجدولة التنبيهات الدقيقة.',
        //                    'views' => '2.9K',
        //                    'likes' => 198,
        //                    'date' => 'منذ شهر',
        //                    'tags' => ['مسيلات الدم', 'الجرعات المنسية', 'إرشادات دوائية'],
        //                ],
        //                [
        //                    'id' => 6,
        //                    'category_id' => 'diet',
        //                    'q' => 'ما هي كمية الملح المسموح بها يومياً لمريض قصور عضلة القلب وضغط الدم؟',
        //                    'preview' => 'الحد الأقصى الموصى به عالمياً هو أقل من ملعقة شاي صغيرة يومياً...',
        //                    'a' => 'الكمية المثالية هي أقل من 1500 إلى 2000 ملغ من الصوديوم (حوالي نصف إلى ثلثي ملعقة صغيرة من ملح الطعام موزعة على وجبات اليوم بالكامل). انتبه للأملاح الخفية في الصلصات والأجبان والمأكولات المصنعة.',
        //                    'doctor_note' => 'استبدل الملح بالليمون والبهارات والأعشاب الطبيعية مثل الزعتر والريحان لتعزيز النكهة دون ضرر.',
        //                    'views' => '4.1K',
        //                    'likes' => 376,
        //                    'date' => 'منذ شهرين',
        //                    'tags' => ['تغذية صحية', 'أملاح الطعام', 'قصور القلب'],
        //                ],
        //            ],
        //        ];

        $patientId = auth()->guard('patient')->id();

        return app(PatientQaService::class)->getOverview($patientId);

    }

    /**
     * Get Telehealth Pre-Call Check Data
     */
    public function getPreCallCheckData(): array
    {
        $clinic = $this->resolveClinic();
        $doctorName = $this->resolveDoctorName($clinic);

        return [
            'doctor_name' => $doctorName,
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
