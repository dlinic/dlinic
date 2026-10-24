<?php

namespace App\Services\Mobile;

use App\Models\Clinic;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PatientSubScreensService
{
    /**
     * Resolve active authenticated patient, clinic, and doctor context.
     *
     * @return array{0: ?Patient, 1: ?Clinic, 2: string, 3: string, 4: string}
     */
    protected function resolveContext(?Request $request = null): array
    {
        $request = $request ?? request();

        /** @var Patient|null $patient */
        $patient = auth('patient')->user() ?? auth()->user();

        if (! $patient) {
            $patient = Patient::with(['clinic', 'globalProfile'])->first();
        }

        $clinicId = $request->query('clinic_id')
            ?? session('active_clinic_id')
            ?? $request->cookie('active_clinic_id')
            ?? $patient?->clinic_id;

        $clinic = null;
        if ($clinicId) {
            $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();
        }

        if (! $clinic && $patient?->clinic) {
            $clinic = $patient->clinic;
        }

        if (! $clinic) {
            $clinic = Clinic::where('status', 'active')->first();
        }

        $doctor = \App\Models\ClinicStaff::where('clinic_id', $clinic?->id)->where('staff_type', 'doctor')->first()
            ?? \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();

        $doctorName = $doctor?->name ?? 'د. سارة أحمد حسن';
        $specialty = $doctor?->specialty ?? 'استشاري أول طب الأطفال وحديثي الولادة';
        $clinicName = $clinic?->name ?? 'مجمع الأمل الطبي للأطفال';

        return [$patient, $clinic, $doctorName, $specialty, $clinicName];
    }

    /**
     * Get patient profile edit form data
     */
    public function getEditProfileData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $patientNotes = is_array($patient?->notes) ? $patient->notes : [];

        return [
            'name' => $patient?->name ?? 'محمد عبد الله',
            'phone' => $patient?->phone ?? '01012345678',
            'email' => $patient?->email ?? ($patient?->globalProfile?->email ?? 'mohamed.abdullah@example.com'),
            'blood_type' => $patientNotes['blood_type'] ?? 'O+',
            'birth_date' => $patient?->birth_date?->format('Y-m-d') ?? '1981-05-14',
            'gender' => $patient?->gender ?? ($patient?->globalProfile?->gender ?? 'ذكر'),
            'national_id' => $patientNotes['national_id'] ?? '28105140102345',
            'address' => $patientNotes['address'] ?? 'القاهرة، التجمع الخامس، النرجس',
            'avatar_url' => $patientNotes['avatar_url'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
            'emergency_contact' => [
                'name' => $patientNotes['emergency_contact_name'] ?? 'فاطمة أحمد (الزوجة)',
                'phone' => $patientNotes['emergency_contact_phone'] ?? '01123456789',
            ],
        ];
    }

    /**
     * Get comprehensive medical history data
     */
    public function getMedicalHistoryData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);
        $patientId = $patient?->id;
        $fileNumber = '#'.($patientId ? str_pad((string) $patientId, 4, '0', STR_PAD_LEFT) : '8472');
        $ageValue = $patient?->age ?? $patient?->globalProfile?->age;
        $ageText = $ageValue ? $ageValue.' سنة' : '42 سنة';

        return [
            'patient' => [
                'name' => $patient?->name ?? 'محمد عبد الله',
                'file_number' => $fileNumber,
                'blood_type' => $patient?->notes['blood_type'] ?? 'A+',
                'age' => $ageText,
                'last_updated' => Carbon::now()->translatedFormat('d F Y'),
                'status' => 'معتمد وموثق',
            ],
            'categories' => ['الكل (6)', 'الحساسية (2)', 'الأمراض المزمنة (2)', 'العمليات (2)', 'التاريخ العائلي'],
            'allergies' => [
                [
                    'id' => 'alg-1',
                    'name' => 'حساسية البنسلين (Penicillin Allergy)',
                    'type' => 'حساسية دوائية',
                    'severity' => 'شديدة الخطورة (حرجة)',
                    'severity_level' => 'critical',
                    'icon' => 'medication',
                    'notes' => 'تسبب طفحاً جلدياً حاداً وضيقاً في التنفس - يمنع منعاً باتاً إعطاء البنسلين أو الأموكسيسيلين',
                ],
                [
                    'id' => 'alg-2',
                    'name' => 'أدوية السلفا (Sulfonamides)',
                    'type' => 'حساسية دوائية',
                    'severity' => 'متوسطة الخطورة',
                    'severity_level' => 'medium',
                    'icon' => 'vaccines',
                    'notes' => 'تجنب أي مشتقات للسلفا ومدرات البول الثيازيدية',
                ],
            ],
            'chronic_diseases' => [
                [
                    'id' => 'dis-1',
                    'name' => 'حساسية الصدر والربو الشعبي (Bronchial Asthma)',
                    'since' => '2023',
                    'status' => 'مستقر ومتابع',
                    'icon' => 'pulmonology',
                    'color' => 'blue',
                    'treatment' => 'جلسات نيبولايزر عند نوبات البرد + بخاخ وقائي قبل النوم',
                    'tracker_url' => '/mobile/profile/prescriptions',
                    'tracker_label' => 'عرض بروتوكول الصدر',
                ],
                [
                    'id' => 'dis-2',
                    'name' => 'أنيميا نقص الحديد الخفيفة (Iron Deficiency)',
                    'since' => '2025',
                    'status' => 'تحت العلاج والتحسن',
                    'icon' => 'water_drop',
                    'color' => 'purple',
                    'treatment' => 'شراب حديد يومياً بعد الغداء مع فيتامين سي لتعزيز الامتصاص',
                    'tracker_url' => '/mobile/profile/lab-reports',
                    'tracker_label' => 'عرض تحليل صورة الدم',
                ],
            ],
            'surgeries' => [
                [
                    'id' => 'surg-1',
                    'title' => 'جراحة استئصال اللحمية (Adenoidectomy)',
                    'year' => '2024',
                    'hospital' => 'مستشفى الأطفال التخصصي',
                    'doctor' => 'د. حسام عثمان',
                    'icon' => 'medical_services',
                ],
                [
                    'id' => 'surg-2',
                    'title' => 'علاج ضيق مجرى التنفس بالحضانة لحديثي الولادة',
                    'year' => '2022',
                    'hospital' => 'حضانة مجمع الأمل الطبي',
                    'doctor' => $doctorName,
                    'icon' => 'child_care',
                ],
            ],
            'family_history' => [
                [
                    'condition' => 'حساسية الصدر والأنف الوراثية',
                    'relation' => 'الوالد',
                    'icon' => 'pulmonology',
                ],
                [
                    'condition' => 'أنيميا البحر المتوسط (حامل للجين)',
                    'relation' => 'الوالدة',
                    'icon' => 'bloodtype',
                ],
            ],
        ];
    }

    /**
     * Get prescriptions and active medications archive
     */
    public function getPrescriptionsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);

        return [
            'doctor_name' => $doctorName,
            'specialty' => $specialty,
            'active_count' => 3,
            'total_count' => 8,
            'categories' => ['الكل (8)', 'النشطة حالياً (3)', 'روشتات إلكترونية (5)', 'روشتات ورقية مصورة (3)'],
            'prescriptions' => [
                [
                    'id' => 'RX-2026-894',
                    'type' => 'digital', // digital | scanned | patient_upload
                    'source_label' => 'روشتة إلكترونية معتمدة',
                    'doctor_name' => $doctorName,
                    'doctor_specialty' => $specialty,
                    'date' => Carbon::now()->translatedFormat('d F Y'),
                    'status' => 'نشطة',
                    'diagnosis' => 'نزلة شعبية حادة مع حساسية صدر وسعال ليلي',
                    'medications' => [
                        [
                            'name' => 'سيتال شراب 250 مجم (Cetal 250mg)',
                            'dose' => '5 مل كل 6 ساعات',
                            'timing' => 'عند ارتفاع الحرارة',
                            'duration' => 'لمدة 5 أيام',
                            'remaining_days' => 4,
                        ],
                        [
                            'name' => 'أوجمنتين 312 مجم شراب (Augmentin 312mg)',
                            'dose' => '5 مل كل 12 ساعة',
                            'timing' => 'بعد وجبة الرضاعة أو الطعام',
                            'duration' => 'مستمر لمدة 7 أيام',
                            'remaining_days' => 5,
                        ],
                        [
                            'name' => 'فنتولين شراب (Ventolin Syrup)',
                            'dose' => '2.5 مل ثلاث مرات يومياً',
                            'timing' => 'عند النهجان وضيق الصدر',
                            'duration' => 'لمدة أسبوع',
                            'remaining_days' => 6,
                        ],
                    ],
                    'can_refill' => true,
                    'is_pdf_available' => true,
                ],
                [
                    'id' => 'RX-PAPER-2026-519',
                    'type' => 'scanned', // Scanned paper prescription from clinic doctor
                    'source_label' => 'روشتة ورقية مصورة من العيادة',
                    'doctor_name' => $doctorName,
                    'doctor_specialty' => $specialty,
                    'date' => Carbon::now()->subDays(5)->translatedFormat('d F Y'),
                    'status' => 'نشطة',
                    'diagnosis' => 'علاج نزلة معوية حادة وإسهال مع جفاف خفيف',
                    'image_url' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=800&auto=format&fit=crop&q=80',
                    'summary_notes' => 'روشتة ورقية بخط يد الطبيب - تم تصويرها وأرشفتها في ملف الطفل بواسطة العيادة.',
                    'medications_count' => '3 أصناف (محلول جفاف + زنك + مطهر معوي)',
                    'can_refill' => true,
                    'is_pdf_available' => false,
                ],
                [
                    'id' => 'RX-PATIENT-2026-104',
                    'type' => 'patient_upload', // Uploaded by patient from external doctor/clinic
                    'source_label' => 'روشتة خارجية مرفوعة من الأم',
                    'doctor_name' => 'د. سامح عبد العزيز',
                    'doctor_specialty' => 'استشاري جراحة الأطفال والمسالك (خارجي)',
                    'date' => Carbon::now()->subMonths(2)->translatedFormat('d F Y'),
                    'status' => 'منتهية',
                    'diagnosis' => 'مسكنات ومطهرات موضعية بعد جراحة الفتق الإربي',
                    'image_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=800&auto=format&fit=crop&q=80',
                    'summary_notes' => 'قامت الأم بتصويرها ورفعها لتوثيق التاريخ الجراحي والعلاجي للطفل.',
                    'medications_count' => 'صنفين مسكن ومضاد للالتهاب',
                    'can_refill' => false,
                    'is_pdf_available' => false,
                ],
                [
                    'id' => 'RX-2026-712',
                    'type' => 'digital',
                    'source_label' => 'روشتة إلكترونية منتهية',
                    'doctor_name' => $doctorName,
                    'doctor_specialty' => $specialty,
                    'date' => Carbon::now()->subMonth()->translatedFormat('d F Y'),
                    'status' => 'منتهية',
                    'diagnosis' => 'كشف حديثي الولادة ومتابعة الصفراء والوزن',
                    'medications' => [
                        [
                            'name' => 'فيتامين د3 نقط (Vi-Drop Oral Drops)',
                            'dose' => '4 نقاط بالفم يومياً',
                            'timing' => 'صباحاً بعد الرضاعة',
                            'duration' => 'مستمر حتى سن عامين',
                            'remaining_days' => 0,
                        ],
                    ],
                    'can_refill' => false,
                ],
            ],
        ];
    }

    /**
     * Get lab tests & radiology reports data
     */
    public function getLabReportsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);

        return [
            'doctor_name' => $doctorName,
            'total_files' => 4,
            'categories' => ['الكل', 'تحاليل دم', 'فحوصات صفراء', 'أشعة وتحاليل دورية'],
            'reports' => [
                [
                    'id' => 'LAB-8812',
                    'title' => 'تحليل صورة دم كاملة للطفل (CBC with Differential)',
                    'lab_name' => 'معامل البرج - فرع التجمع',
                    'date' => Carbon::now()->subDays(3)->translatedFormat('d F Y'),
                    'type' => 'تحليل دم',
                    'icon' => 'bloodtype',
                    'color' => 'purple',
                    'status' => 'طبيعي',
                    'file_size' => '1.8 MB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1579154204601-01588f351e67?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'RAD-5501',
                    'title' => 'أشعة سينية على الصدر للطفل (Chest X-Ray)',
                    'lab_name' => 'مركز كايرو سكان للأشعة',
                    'date' => Carbon::now()->subMonths(1)->translatedFormat('d F Y'),
                    'type' => 'أشعة وتحاليل دورية',
                    'icon' => 'pulmonology',
                    'color' => 'blue',
                    'status' => 'تم الفحص',
                    'file_size' => '3.5 MB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1516549655169-df83a0774514?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'BIL-3390',
                    'title' => 'قياس نسبة الصفراء بالدم للرضع (Total & Direct Bilirubin)',
                    'lab_name' => 'عيادة '.$doctorName,
                    'date' => Carbon::now()->subMonths(1)->translatedFormat('d F Y'),
                    'type' => 'فحوصات صفراء',
                    'icon' => 'child_care',
                    'color' => 'emerald',
                    'status' => 'ضمن المعدل الآمن',
                    'file_size' => '650 KB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1530497610245-94d3c16cda28?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'LAB-7740',
                    'title' => 'فيتامين د ومستوى الكالسيوم ومخزون الحديد (Ferritin & Vit D)',
                    'lab_name' => 'معامل المختبر',
                    'date' => '10 أغسطس 2026',
                    'type' => 'تحليل دم',
                    'icon' => 'science',
                    'color' => 'purple',
                    'status' => 'طبيعي',
                    'file_size' => '1.2 MB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'LAB-6210',
                    'title' => 'السكر التراكمي (HbA1c & Fasting Blood Sugar)',
                    'lab_name' => 'معامل ألفا',
                    'date' => '01 يونيو 2026',
                    'type' => 'تحليل دم',
                    'icon' => 'water_drop',
                    'color' => 'amber',
                    'status' => '5.6% (طبيعي)',
                    'file_size' => '1.1 MB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
            ],
        ];
    }

    /**
     * Get care instructions and diet guides data
     */
    public function getDietInstructionsData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);

        return [
            'doctor' => [
                'name' => $doctorName,
                'specialty' => $specialty,
                'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                'clinic_name' => $clinicName,
                'last_updated' => Carbon::now()->subDays(10)->translatedFormat('d F Y'),
            ],
            'categories' => ['الكل', 'الحمية والتغذية', 'النشاط البدني', 'الأدوية'],
            'instructions' => [
                [
                    'id' => 'diet-pediatric',
                    'title' => 'دليل التغذية السليمة والفطام الصحي للطفل',
                    'category' => 'الحمية والتغذية',
                    'icon' => 'restaurant',
                    'color' => 'emerald',
                    'goal_label' => 'الهدف اليومي الموصى به',
                    'summary' => 'تقديم وجبات متوازنة غنية بالحديد والبروتين والخضار المهروس وتجنب السكر والملح قبل العام الأول.',
                    'tips' => [
                        'الاعتماد على الرضاعة الطبيعية المطلقة في أول 6 أشهر من عمر الطفل.',
                        'إدخال نوع واحد من الخضار المسلوق ومراقبته 3 أيام لاستبعاد أي حساسية طعام.',
                        'الامتناع التام عن إعطاء عسل النحل أو حليب الأبقار قبل إتمام السنة الأولى.',
                        'تقديم الماء بانتظام مع بدء إدخال الطعام التكميلي.',
                    ],
                    'completed_today' => 3,
                    'total_today' => 4,
                ],
                [
                    'id' => 'activity-play',
                    'title' => 'النشاط الحركي والنوم الصحي لتطور الدماغ',
                    'category' => 'النشاط البدني',
                    'icon' => 'child_care',
                    'color' => 'blue',
                    'goal_label' => 'المعدل اليومي المستهدف',
                    'summary' => 'تنظيم 10-12 ساعة نوم ليلاً للطفل مع وقت يومي للعب التفاعلي الحركي (Tummy Time للرضع).',
                    'tips' => [
                        'وضع الرضيع على بطنه أثناء الاستيقاظ (Tummy Time) لتقوية عضلات الرقبة والظهر.',
                        'منع الشاشات والهواتف تماماً للأطفال دون سن العامين لحماية تطور النطق والتركيز.',
                        'تثبيت روتين نوم هادئ ومظلم ومريح في نفس الموعد يومياً.',
                    ],
                    'completed_today' => 2,
                    'total_today' => 3,
                ],
                [
                    'id' => 'meds-routine',
                    'title' => 'فيتامينات الأطفال وجدول الجرعات اليومية',
                    'category' => 'الأدوية',
                    'icon' => 'medication',
                    'color' => 'purple',
                    'goal_label' => 'الالتزام التام بالجرعات',
                    'summary' => 'الانتظام في نقط فيتامين د اليومية ومكملات الحديد حسب وزن الطفل وتوصية الطبيبة.',
                    'tips' => [
                        'إعطاء 4 نقاط فيتامين د3 (400 وحدة دولية) يومياً للرضع من عمر يوم.',
                        'إعطاء مكملات الحديد بجرعة دقيقة مناسبة لوزن الطفل بعد وجبة رضاعة.',
                        'استخدام قطارة أو سرنجة معيارية مدرجة لتحديد الجرعة بدقة تامة.',
                    ],
                    'completed_today' => 2,
                    'total_today' => 3,
                ],
            ],
        ];
    }

    /**
     * Get family members data
     */
    public function getFamilyMembersData(): array
    {
        return [
            'summary' => [
                'total_members' => 3,
                'upcoming_appointments' => 1,
                'active_prescriptions' => 2,
            ],
            'members' => [
                [
                    'id' => 1,
                    'name' => 'فاطمة أحمد (الأم)',
                    'relationship' => 'الأم والولي الطبيعي',
                    'category' => 'adult',
                    'age' => '32 سنة',
                    'blood_type' => 'A+',
                    'file_number' => '#8473',
                    'national_id' => '29209120102984',
                    'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=150&auto=format&fit=crop&q=80',
                    'allergies' => 'لا توجد حساسية معروفة',
                    'chronic_condition' => 'سليمة - ولي الأمر المسجل',
                    'active_prescriptions' => 0,
                    'active_prescription_label' => 'لا توجد روشتات نشطة',
                    'upcoming_appointments' => 0,
                    'has_insurance' => true,
                    'insurance_provider' => 'بوبا للتأمين الطبي (Bupa)',
                ],
                [
                    'id' => 2,
                    'name' => 'آدم محمد عبد الله',
                    'relationship' => 'الابن (طفل)',
                    'category' => 'child',
                    'age' => '4 سنوات',
                    'blood_type' => 'O+',
                    'file_number' => '#8474',
                    'national_id' => '32004150103817',
                    'avatar' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150&auto=format&fit=crop&q=80',
                    'allergies' => 'حساسية بنسلين (حرج)',
                    'chronic_condition' => 'حساسية صدرية وسعال ليلي',
                    'vaccinations_status' => 'تطعيمات الـ 4 سنوات مكتملة',
                    'active_prescriptions' => 1,
                    'active_prescription_label' => 'فنتولين وسيتال شراب',
                    'upcoming_appointments' => 1,
                    'upcoming_appointment_details' => 'كشف استشاري ومتابعة حساسية • د. سارة أحمد حسن • الخميس 06:00 م',
                    'has_insurance' => true,
                    'insurance_provider' => 'بوبا للتأمين الطبي (Bupa)',
                ],
                [
                    'id' => 3,
                    'name' => 'مريم محمد عبد الله',
                    'relationship' => 'الابنة (رضيعة)',
                    'category' => 'child',
                    'age' => '6 أشهر',
                    'blood_type' => 'A+',
                    'file_number' => '#8475',
                    'national_id' => '32408220104921',
                    'avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=150&auto=format&fit=crop&q=80',
                    'allergies' => 'لا توجد حساسية مسجلة',
                    'chronic_condition' => 'سليمة - متابعة رضاعة وفطام',
                    'vaccinations_status' => 'موعد تطعيم الـ 6 أشهر القادم',
                    'active_prescriptions' => 1,
                    'active_prescription_label' => 'فيتامين د3 نقط يومياً',
                    'upcoming_appointments' => 0,
                    'has_insurance' => true,
                    'insurance_provider' => 'بوبا للتأمين الطبي (Bupa)',
                ],
            ],
        ];
    }

    /**
     * Get medication refill request data
     */
    public function getMedicationRefillData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);

        return [
            'prescription_id' => 'RX-2026-904',
            'doctor_name' => $doctorName,
            'clinic_branch' => 'الفرع الرئيسي - مجمع الأمل الطبي للأطفال',
            'allowed_refills' => 2,
            'refills_used' => 0,
            'medications' => [
                [
                    'id' => 1,
                    'name' => 'سيتال شراب 250 مجم (Cetal Suspension)',
                    'current_package' => 'زجاجة شراب 120 مل',
                    'price' => '25 ج.م',
                    'selected' => true,
                ],
                [
                    'id' => 2,
                    'name' => 'أوجمنتين 312 مجم شراب (Augmentin 312mg)',
                    'current_package' => 'بودرة لتحضير معلق 80 مل',
                    'price' => '65 ج.م',
                    'selected' => true,
                ],
                [
                    'id' => 3,
                    'name' => 'فنتولين شراب موسع للشعب (Ventolin Syrup)',
                    'current_package' => 'زجاجة شراب 120 مل',
                    'price' => '35 ج.م',
                    'selected' => false,
                ],
            ],
            'delivery_options' => [
                [
                    'id' => 'pharmacy_pickup',
                    'title' => 'استلام من صيدلية العيادة',
                    'subtitle' => 'جاهز للاستلام خلال ساعتين مجاناً',
                    'icon' => 'storefront',
                    'cost' => 'مجاناً',
                ],
                [
                    'id' => 'home_delivery',
                    'title' => 'توصيل للمنزل عبر الصيدلية الشريكة',
                    'subtitle' => 'يصلك خلال 3 ساعات لمنزلك',
                    'icon' => 'local_shipping',
                    'cost' => '30 ج.م',
                ],
            ],
        ];
    }

    /**
     * Get payment methods and electronic wallets data
     */
    public function getPaymentMethodsData(): array
    {
        return [
            'cards' => [
                [
                    'id' => 'pm_1',
                    'type' => 'visa',
                    'title' => 'بطاقة البنك الأهلي المصري',
                    'last_four' => '4128',
                    'expiry' => '08/28',
                    'is_default' => true,
                    'brand_color' => 'from-blue-600 to-indigo-800',
                ],
                [
                    'id' => 'pm_2',
                    'type' => 'mastercard',
                    'title' => 'بطاقة بنك CIB الائتمانية',
                    'last_four' => '8921',
                    'expiry' => '12/27',
                    'is_default' => false,
                    'brand_color' => 'from-slate-800 to-slate-950',
                ],
            ],
            'wallets' => [
                [
                    'id' => 'vf_cash',
                    'title' => 'محفظة فودافون كاش',
                    'phone' => '01012345678',
                    'icon' => 'account_balance_wallet',
                    'color' => 'red',
                ],
                [
                    'id' => 'instapay',
                    'title' => 'إنستاباي (InstaPay IPA)',
                    'account' => 'mohamed@instapay',
                    'icon' => 'bolt',
                    'color' => 'purple',
                ],
            ],
        ];
    }

    /**
     * Get medical insurance data
     */
    public function getInsuranceData(): array
    {
        return [
            'provider' => 'بوبا مصر للتأمين الطبي (Bupa Egypt)',
            'policy_number' => 'BUP-EG-998241',
            'card_number' => '8492 0019 4482',
            'patient_name' => 'محمد عبد الله',
            'network_tier' => 'الشبكة الذهبية (Gold VIP Network)',
            'coverage_rate' => '85%',
            'copay_amount' => '15% من قيمة الكشف والعلاج',
            'expiry_date' => '31 ديسمبر 2026',
            'status' => 'ساري ونشط',
            'approvals_needed' => 'الكشف بدون موافقة مسبقة • العمليات والأشعة تتطلب موافقة العيادة',
        ];
    }

    /**
     * Get loyalty referral and points data
     */
    public function getReferralData(): array
    {
        return [
            'total_points' => 350,
            'cash_value' => '175 ج.م',
            'referral_code' => 'CLINIC-MOHAMED-84',
            'successful_referrals' => 7,
            'rewards' => [
                [
                    'title' => 'خصم 50 ج.م على الكشف القادم',
                    'points_required' => 100,
                    'can_redeem' => true,
                    'icon' => 'redeem',
                ],
                [
                    'title' => 'كشف استشاري مجاني كامل',
                    'points_required' => 400,
                    'can_redeem' => false,
                    'icon' => 'stars',
                ],
                [
                    'title' => 'خصم 20% على التحاليل في المعامل الشريكة',
                    'points_required' => 150,
                    'can_redeem' => true,
                    'icon' => 'local_offer',
                ],
            ],
            'history' => [
                [
                    'description' => 'دعوة صديق: أحمد علي (حجز كشف)',
                    'date' => '25 أكتوبر 2026',
                    'points' => '+50 نقطة',
                ],
                [
                    'description' => 'إتمام كشف بالعيادة والتقييم',
                    'date' => '15 أكتوبر 2026',
                    'points' => '+25 نقطة',
                ],
            ],
        ];
    }

    /**
     * Get Blood Pressure & Vitals Tracker Data
     */
    public function getBloodPressureData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);

        return [
            'summary_stats' => [
                'average_bp' => '121/80',
                'average_pulse' => 74,
                'status_overall' => 'مستقر وضمن المعدل الطبيعي',
                'compliance_rate' => '96%',
                'compliance_text' => 'التزام عالي بالقياس الدوري',
                'total_readings' => 28,
            ],
            'latest' => [
                'systolic' => 120,
                'diastolic' => 80,
                'heart_rate' => 74,
                'status' => 'طبيعي ومثالي',
                'status_key' => 'optimal',
                'badge_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                'time' => 'اليوم 08:30 ص',
                'context' => 'بعد الاستيقاظ مباشرة وقبل الإفطار',
                'device' => 'جهاز Omron M3 معتمد',
            ],
            'chart_points' => [
                ['day' => 'السبت', 'sys' => 125, 'dia' => 82, 'hr' => 76, 'status' => 'طبيعي', 'time' => '08:30 ص'],
                ['day' => 'الأحد', 'sys' => 122, 'dia' => 80, 'hr' => 72, 'status' => 'طبيعي', 'time' => '08:15 ص'],
                ['day' => 'الإثنين', 'sys' => 118, 'dia' => 78, 'hr' => 70, 'status' => 'مثالي', 'time' => '09:00 ص'],
                ['day' => 'الثلاثاء', 'sys' => 130, 'dia' => 85, 'hr' => 82, 'status' => 'مرتفع طفيفاً', 'time' => '08:00 ص'],
                ['day' => 'الأربعاء', 'sys' => 124, 'dia' => 81, 'hr' => 75, 'status' => 'طبيعي', 'time' => '08:30 ص'],
                ['day' => 'الخميس', 'sys' => 120, 'dia' => 80, 'hr' => 74, 'status' => 'طبيعي', 'time' => '08:30 ص'],
                ['day' => 'الجمعة', 'sys' => 119, 'dia' => 79, 'hr' => 71, 'status' => 'مثالي', 'time' => '09:30 ص'],
            ],
            'timeframe_tabs' => ['أسبوعي', 'شهري', '3 أشهر'],
            'history' => [
                [
                    'date' => 'اليوم 08:30 ص',
                    'bp' => '120/80',
                    'sys' => 120,
                    'dia' => 80,
                    'hr' => '74 bpm',
                    'status' => 'طبيعي ومثالي',
                    'category' => 'optimal',
                    'color' => 'emerald',
                    'note' => 'بعد الاستيقاظ مباشرة وقبل الإفطار',
                ],
                [
                    'date' => 'أمس 09:15 م',
                    'bp' => '124/82',
                    'sys' => 124,
                    'dia' => 82,
                    'hr' => '78 bpm',
                    'status' => 'طبيعي',
                    'category' => 'normal',
                    'color' => 'emerald',
                    'note' => 'قبل النوم وبعد الاسترخاء',
                ],
                [
                    'date' => '27 أكتوبر 08:00 ص',
                    'bp' => '130/85',
                    'sys' => 130,
                    'dia' => 85,
                    'hr' => '82 bpm',
                    'status' => 'مرتفع طفيفاً',
                    'category' => 'elevated',
                    'color' => 'amber',
                    'note' => 'بعد مجهود صعود الدرج',
                ],
                [
                    'date' => '26 أكتوبر 07:45 ص',
                    'bp' => '118/78',
                    'sys' => 118,
                    'dia' => 78,
                    'hr' => '70 bpm',
                    'status' => 'مثالي',
                    'category' => 'optimal',
                    'color' => 'emerald',
                    'note' => 'قياس الصباح الاعتيادي',
                ],
                [
                    'date' => '25 أكتوبر 09:00 م',
                    'bp' => '122/80',
                    'sys' => 122,
                    'dia' => 80,
                    'hr' => '73 bpm',
                    'status' => 'طبيعي',
                    'category' => 'normal',
                    'color' => 'emerald',
                    'note' => 'بعد العشاء بساعتين',
                ],
            ],
            'categories_guide' => [
                ['label' => 'طبيعي ومثالي', 'range' => 'أقل من 120 / أقل من 80', 'color' => 'emerald', 'desc' => 'المعدل الصحي الأمثل لشرايين القلب'],
                ['label' => 'ما قبل الارتفاع', 'range' => '120 - 129 / أقل من 80', 'color' => 'blue', 'desc' => 'مقبول مع مراقبة الملح وممارسة الرياضة'],
                ['label' => 'ارتفاع مرحلة أولى', 'range' => '130 - 139 / 80 - 89', 'color' => 'amber', 'desc' => 'ينصح بالمتابعة الدورية ومراجعة الجرعة'],
                ['label' => 'ارتفاع مرحلة ثانية', 'range' => '140 فأكثر / 90 فأكثر', 'color' => 'rose', 'desc' => 'يتطلب التواصل العاجل مع عيادة القلب'],
            ],
            'doctor_advice' => [
                'doctor_name' => $doctorName,
                'doctor_specialty' => $specialty,
                'advice_summary' => 'معدلات ضغطك مستقرة وممتازة هذا الأسبوع، استمر على نفس الجرعة الدوائية الصباحية والمشي 30 دقيقة يومياً.',
                'rules' => [
                    'الجلوس باسترخاء والهدوء لمدة 5 دقائق قبل بدء أخذ القياس.',
                    'وضع كفة الجهاز على الذراع مباشرة وفي نفس مستوى القلب تماماً.',
                    'الامتناع عن الكافيين (القهوة والشاي) والتدخين قبل القياس بـ 30 دقيقة.',
                    'أخذ القياس مرتين متتاليتين يفصل بينهما دقيقة واعتماد المتوسط.',
                ],
            ],
        ];
    }

    /**
     * Get Emergency SOS & Pediatric Triage Data
     */
    public function getEmergencySosData(?Request $request = null): array
    {
        [$patient, $clinic, $doctorName, $specialty, $clinicName] = $this->resolveContext($request);

        return [
            'doctor_name' => $doctorName,
            'emergency_hotline' => '123',
            'clinic_emergency_phone' => $clinic?->phone ?? '01099998888',
            'doctor_emergency_line' => $clinic?->phone ?? '01234567890',
            'immediate_guidelines' => [
                'عند ارتفاع الحرارة المفاجئ: استخدام كمادات ماء فاتر فوراً وإعطاء خافض حرارة مناسب لوزن الطفل',
                'في حالات ضيق التنفس أو سرعة النهجان: إبقاء الطفل في وضع الجلوس الرأسي وتجنب الاستلقاء',
                'في حالات التشنج الحراري: وضع الطفل على جانبه الأيسر برفق وتأمين مجرى الهواء دون وضع أي شيء بالفم',
                'في حالات الإسهال والقيء الشديد: البدء فوراً بتقديم محلول الجفاف بالملعقة تدريجياً لتعويض السوائل',
            ],
            'nearest_hospitals' => [
                ['name' => 'مستشفى الأطفال التخصصي (أبو الريش)', 'distance' => '3.5 كم', 'phone' => '0223654060'],
                ['name' => 'طوارئ مستشفى أطفال مصر', 'distance' => '4.8 كم', 'phone' => '16555'],
            ],
        ];
    }
}
