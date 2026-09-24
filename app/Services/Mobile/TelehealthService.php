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
        return [
            'doctor_name' => 'د. أحمد خليل',
            'specialty'   => 'استشاري أمراض القلب والقسطرة التداخلية',
            'avatar'      => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80',
            'badge'       => 'موثق ومعتمد طبياً',
            'stats'       => [
                'total_answers' => '1,420+',
                'patients_helped' => '18.5K',
                'avg_response' => 'أقل من ساعتين',
            ],
            'categories' => [
                ['id' => 'all', 'name' => 'الكل', 'icon' => 'apps', 'count' => 6],
                ['id' => 'bp', 'name' => 'ضغط الدم', 'icon' => 'vital_signs', 'count' => 2],
                ['id' => 'meds', 'name' => 'أدوية القلب', 'icon' => 'medication', 'count' => 2],
                ['id' => 'cath', 'name' => 'القسطرة والشرايين', 'icon' => 'cardiology', 'count' => 1],
                ['id' => 'diet', 'name' => 'التغذية والرياضة', 'icon' => 'nutrition', 'count' => 1],
            ],
            'faqs' => [
                [
                    'id' => 1,
                    'category_id' => 'bp',
                    'q' => 'هل نغزات الصدر تعني بالضرورة وجود مشكلة خطيرة في الشرايين التاجية؟',
                    'preview' => 'ليست كل نغزة تعني مشكلة بالشرايين التاجية...',
                    'a' => 'ليست كل نغزة بالصدر تعني مشكلة بالشرايين. أغلب النغزات العابرة والسطحية سببها تقلصات عضلية بجدار الصدر أو ارتداد حمضي مريئي أو توتر نفسي وعصبي. لكن يجب التوجه للطوارئ فوراً إذا كان الألم ضاغطاً كحجر على منتصف الصدر وممتداً للكتف الأيسر أو الفك ومصحوباً بتعرق بارد.',
                    'doctor_note' => 'أنصح بإجراء رسم قلب إلكتروني واختبار جهد إذا كان الألم يتكرر أثناء المشي أو صعود الدرج.',
                    'views' => '4.8K',
                    'likes' => 342,
                    'date' => 'منذ 3 أيام',
                    'tags' => ['آلام الصدر', 'الشرايين', 'رسم قلب'],
                ],
                [
                    'id' => 2,
                    'category_id' => 'bp',
                    'q' => 'ما هو الوقت الأنسب لتناول أدوية علاج ضغط الدم في اليوم؟',
                    'preview' => 'يُفضل عادة تناول أدوية الضغط في الصباح الباكر مع وجبة الإفطار...',
                    'a' => 'القاعدة العامة تفضل تناول أدوية الضغط صباحاً، لكن الدراسات الحديثة أثبتت أن المرضى الذين يعانون من ارتفاع الضغط الليلي (Nocturnal Hypertension) يستفيدون أكثر من تناول جرعة المساء قبل النوم لتقليل مخاطر الجلطات الصباحية.',
                    'doctor_note' => 'يجب الرجوع لجرعتك المحددة ومراقبة قياسات جهاز الضغط المنزلي أسبوعياً وتسجيلها بملفك.',
                    'views' => '3.6K',
                    'likes' => 289,
                    'date' => 'منذ أسبوع',
                    'tags' => ['أدوية الضغط', 'الجرعات', 'متابعة منزلية'],
                ],
                [
                    'id' => 3,
                    'category_id' => 'cath',
                    'q' => 'كم المدة اللازمة للراحة والتعافي بعد إجراء القسطرة التشخيصية؟',
                    'preview' => 'القسطرة من شريان اليد (الرسغ) تسمح بالعودة للمنزل في نفس اليوم...',
                    'a' => 'إذا كانت القسطرة عبر الشريان الكعبري بالرسغ (Radial)، فيمكن للمريض المشي مباشرة والخروج من المستشفى بعد 4-6 ساعات، والعودة للعمل المكتبي بعد 48 ساعة مع تجنب رفع أوزان ثقيلة باليد المعالجة لمدة 5 أيام.',
                    'doctor_note' => 'في حال حدوث أي تورم أو نزيف موضعي بمكان الشك يجب الضغط عليه والتواصل المباشر مع طوارئ العيادة.',
                    'views' => '6.2K',
                    'likes' => 512,
                    'date' => 'منذ أسبوعين',
                    'tags' => ['قسطرة قلبية', 'التعافي', 'تعليمات الخروج'],
                ],
                [
                    'id' => 4,
                    'category_id' => 'meds',
                    'q' => 'هل يمكن التوقف عن أدوية الكوليسترول (الستاتينات) عند انتظام التحليل؟',
                    'preview' => 'الجواب القاطع هو: لا يجب إيقافها دون مراجعة الطبيب المعالج...',
                    'a' => 'انتظام نسبة الكوليسترول بالدم هو نتيجة مباشرة لتناول الدواء وليس شفاءً نهائياً من القابلية لترسب الدهون. أدوية الستاتين تحمي بطانة الشرايين وتثبت اللويحات الدهنية لمنع حدوث الجلطات حتى مع ثبات الأرقام الطبيعية.',
                    'doctor_note' => 'إيقاف الدواء المفاجئ يسبب قفزة عكسية في مستويات الدهون الضارة (LDL).',
                    'views' => '5.1K',
                    'likes' => 420,
                    'date' => 'منذ شهر',
                    'tags' => ['كوليسترول', 'ستاتين', 'شرايين القلب'],
                ],
                [
                    'id' => 5,
                    'category_id' => 'meds',
                    'q' => 'ماذا أفعل إذا نسيت تناول جرعة مسيل الدم (مثل الأسبرين أو البلافيكس)؟',
                    'preview' => 'تناول الجرعة فور تذكرها، إلا إذا اقترب موعد الجرعة التالية...',
                    'a' => 'إذا تذكرت الجرعة في نفس اليوم فتناولها مباشرة. وإذا تذكرت في اليوم التالي أو قرب موعد الجرعة التالية، خذ جرعتك العادية فقط ولا تضاعف الجرعة مطلقاً لتجنب مخاطر النزيف الحاد.',
                    'doctor_note' => 'استخدم منبه الأدوية المدمج في تطبيق العيادة لجدولة التنبيهات الدقيقة.',
                    'views' => '2.9K',
                    'likes' => 198,
                    'date' => 'منذ شهر',
                    'tags' => ['مسيلات الدم', 'الجرعات المنسية', 'إرشادات دوائية'],
                ],
                [
                    'id' => 6,
                    'category_id' => 'diet',
                    'q' => 'ما هي كمية الملح المسموح بها يومياً لمريض قصور عضلة القلب وضغط الدم؟',
                    'preview' => 'الحد الأقصى الموصى به عالمياً هو أقل من ملعقة شاي صغيرة يومياً...',
                    'a' => 'الكمية المثالية هي أقل من 1500 إلى 2000 ملغ من الصوديوم (حوالي نصف إلى ثلثي ملعقة صغيرة من ملح الطعام موزعة على وجبات اليوم بالكامل). انتبه للأملاح الخفية في الصلصات والأجبان والمأكولات المصنعة.',
                    'doctor_note' => 'استبدل الملح بالليمون والبهارات والأعشاب الطبيعية مثل الزعتر والريحان لتعزيز النكهة دون ضرر.',
                    'views' => '4.1K',
                    'likes' => 376,
                    'date' => 'منذ شهرين',
                    'tags' => ['تغذية صحية', 'أملاح الطعام', 'قصور القلب'],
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
