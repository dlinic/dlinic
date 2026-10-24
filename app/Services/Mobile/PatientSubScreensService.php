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
                    'name' => 'ارتفاع ضغط الدم المزمن (Hypertension)',
                    'since' => '2021',
                    'status' => 'مستقر ومتابع',
                    'icon' => 'cardiology',
                    'color' => 'blue',
                    'treatment' => 'منتظم على كونكور 5 مجم ومتابعة قراءات الضغط أسبوعياً',
                    'tracker_url' => '/mobile/profile/blood-pressure',
                    'tracker_label' => 'عرض سجل القياسات',
                ],
                [
                    'id' => 'dis-2',
                    'name' => 'ارتفاع نسبة الدهون الثلاثية (Hyperlipidemia)',
                    'since' => '2023',
                    'status' => 'تحت السيطرة',
                    'icon' => 'water_drop',
                    'color' => 'purple',
                    'treatment' => 'نظام DASH قليل الدهون + أتورفاستاتين 20 مجم يومياً',
                    'tracker_url' => '/mobile/profile/lab-reports',
                    'tracker_label' => 'عرض تحليل الدهون',
                ],
            ],
            'surgeries' => [
                [
                    'id' => 'surg-1',
                    'title' => 'استئصال الزائدة الدودية بالمنظار (Appendectomy)',
                    'year' => '2018',
                    'hospital' => 'مستشفى دار الفؤاد',
                    'doctor' => 'د. خالد توفيق',
                    'icon' => 'medical_services',
                ],
                [
                    'id' => 'surg-2',
                    'title' => 'قسطرة تشخيصية لشرايين القلب (Coronary Angio)',
                    'year' => '2022',
                    'hospital' => 'مركز القلب التخصصي',
                    'doctor' => $doctorName,
                    'icon' => 'ecg_heart',
                ],
            ],
            'family_history' => [
                [
                    'condition' => 'أمراض القلب وارتفاع الضغط',
                    'relation' => 'الوالد',
                    'icon' => 'cardiology',
                ],
                [
                    'condition' => 'داء السكري (النوع الثاني)',
                    'relation' => 'الوالدة',
                    'icon' => 'water_drop',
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
                    'diagnosis' => 'متابعة ضغط الدم الدوري وضبط الدهون',
                    'medications' => [
                        [
                            'name' => 'كونكور 5 مجم (Concor 5mg)',
                            'dose' => 'قرص واحد يومياً',
                            'timing' => 'صباحاً بعد الإفطار',
                            'duration' => 'مستمر لمدة شهر',
                            'remaining_days' => 14,
                        ],
                        [
                            'name' => 'أسبوسيد 75 مجم (Aspocid 75mg)',
                            'dose' => 'قرص واحد يومياً',
                            'timing' => 'بعد الغداء',
                            'duration' => 'مستمر',
                            'remaining_days' => 20,
                        ],
                        [
                            'name' => 'أتور 20 مجم (Ator 20mg)',
                            'dose' => 'قرص واحد يومياً',
                            'timing' => 'مساءً قبل النوم',
                            'duration' => 'لمدة 3 شهور',
                            'remaining_days' => 45,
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
                    'diagnosis' => 'علاج التهاب الشعب الهوائية وكحة جافة حادة',
                    'image_url' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=800&auto=format&fit=crop&q=80',
                    'summary_notes' => 'روشتة ورقية بخط يد الطبيب - تم تصويرها وأرشفتها في ملف المريض بواسطة العيادة.',
                    'medications_count' => '3 أصناف مدونة بالروشتة',
                    'can_refill' => true,
                    'is_pdf_available' => false,
                ],
                [
                    'id' => 'RX-PATIENT-2026-104',
                    'type' => 'patient_upload', // Uploaded by patient from external doctor/clinic
                    'source_label' => 'روشتة خارجية مرفوعة من المريض',
                    'doctor_name' => 'د. سامح عبد العزيز',
                    'doctor_specialty' => 'استشاري جراحة العظام والمفاصل (خارجي)',
                    'date' => Carbon::now()->subMonths(2)->translatedFormat('d F Y'),
                    'status' => 'منتهية',
                    'diagnosis' => 'مسكنات ومضادات التهاب بعد التواء الكاحل',
                    'image_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=800&auto=format&fit=crop&q=80',
                    'summary_notes' => 'قام المريض بتصويرها ورفعها لتوثيق تاريخه العلاجي مع أطباء العظام.',
                    'medications_count' => 'صنفين مسكن وباسط عضلات',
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
                    'diagnosis' => 'كشف دوري وموجات صوتية على القلب',
                    'medications' => [
                        [
                            'name' => 'كابوتن 25 مجم (Capoten 25mg)',
                            'dose' => 'قرص عند اللزوم',
                            'timing' => 'في حالة ارتفاع الضغط فوق 140/90',
                            'duration' => 'عند اللزوم',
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
            'total_files' => 5,
            'categories' => ['الكل', 'تحاليل دم', 'أشعة وموجات', 'رسم قلب'],
            'reports' => [
                [
                    'id' => 'LAB-8812',
                    'title' => 'تحليل دهون الدم الشامل (Lipid Profile)',
                    'lab_name' => 'معامل البرج - فرع التجمع',
                    'date' => Carbon::now()->subDays(3)->translatedFormat('d F Y'),
                    'type' => 'تحليل دم',
                    'icon' => 'science',
                    'color' => 'purple',
                    'status' => 'طبيعي',
                    'file_size' => '1.8 MB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1579154204601-01588f351e67?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'RAD-5501',
                    'title' => 'موجات صوتية على القلب (Echocardiogram - إيكو)',
                    'lab_name' => 'مركز كايرو سكان للأشعة',
                    'date' => Carbon::now()->subMonths(1)->translatedFormat('d F Y'),
                    'type' => 'أشعة وموجات',
                    'icon' => 'ecg_heart',
                    'color' => 'blue',
                    'status' => 'تم الفحص',
                    'file_size' => '4.2 MB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1516549655169-df83a0774514?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'ECG-3390',
                    'title' => 'تخطيط كهربية القلب (Resting 12-Lead ECG)',
                    'lab_name' => 'عيادة '.$doctorName,
                    'date' => Carbon::now()->subMonths(1)->translatedFormat('d F Y'),
                    'type' => 'رسم قلب',
                    'icon' => 'vital_signs',
                    'color' => 'emerald',
                    'status' => 'سليم',
                    'file_size' => '950 KB',
                    'file_type' => 'PDF',
                    'preview_image_url' => 'https://images.unsplash.com/photo-1530497610245-94d3c16cda28?w=1000&auto=format&fit=crop&q=80',
                    'download_url' => '#',
                ],
                [
                    'id' => 'LAB-7740',
                    'title' => 'وظائف كبد وكلى كاملة (Liver & Kidney Function)',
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
                'active_prescriptions' => 1,
            ],
            'members' => [
                [
                    'id' => 1,
                    'name' => 'فاطمة أحمد',
                    'relationship' => 'الزوجة',
                    'category' => 'adult',
                    'age' => '39 سنة',
                    'blood_type' => 'A+',
                    'file_number' => '#8473',
                    'national_id' => '28509120102984',
                    'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=150&auto=format&fit=crop&q=80',
                    'allergies' => 'لا توجد حساسية معروفة',
                    'chronic_condition' => 'سليمة - متابعة سنوية دورية',
                    'active_prescriptions' => 1,
                    'active_prescription_label' => 'كونكور 5 مجم (علاج منتظم)',
                    'upcoming_appointments' => 0,
                    'has_insurance' => true,
                    'insurance_provider' => 'بوبا للتأمين الطبي (Bupa)',
                ],
                [
                    'id' => 2,
                    'name' => 'يوسف محمد عبد الله',
                    'relationship' => 'الابن',
                    'category' => 'child',
                    'age' => '12 سنة',
                    'blood_type' => 'O+',
                    'file_number' => '#8474',
                    'national_id' => '31204150103817',
                    'avatar' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150&auto=format&fit=crop&q=80',
                    'allergies' => 'حساسية بنسلين (حرج)',
                    'chronic_condition' => 'حساسية صدرية موسمية',
                    'vaccinations_status' => 'تطعيمات المدارس محدثة',
                    'active_prescriptions' => 0,
                    'upcoming_appointments' => 1,
                    'upcoming_appointment_details' => 'كشف أطفال وأنف وأذن • د. ريهام الشافعي • الخميس 06:00 م',
                    'has_insurance' => true,
                    'insurance_provider' => 'بوبا للتأمين الطبي (Bupa)',
                ],
                [
                    'id' => 3,
                    'name' => 'سلمى محمد عبد الله',
                    'relationship' => 'الابنة',
                    'category' => 'child',
                    'age' => '6 سنوات',
                    'blood_type' => 'A+',
                    'file_number' => '#8475',
                    'national_id' => '31808220104921',
                    'avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=150&auto=format&fit=crop&q=80',
                    'allergies' => 'لا توجد حساسية مسجلة',
                    'chronic_condition' => 'سليمة - متابعة نمو دورية',
                    'vaccinations_status' => 'الجرعة التنشيطية لمرحلة الروضة',
                    'active_prescriptions' => 0,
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
            'prescription_id' => 'RX-2026-894',
            'doctor_name' => $doctorName,
            'clinic_branch' => 'فرع العيادة الرئيسي',
            'allowed_refills' => 2,
            'refills_used' => 0,
            'medications' => [
                [
                    'id' => 1,
                    'name' => 'كونكور 5 مجم (Concor 5mg)',
                    'current_package' => 'شريطين (30 قرص)',
                    'price' => '85 ج.م',
                    'selected' => true,
                ],
                [
                    'id' => 2,
                    'name' => 'أسبوسيد 75 مجم (Aspocid 75mg)',
                    'current_package' => 'شريطين (30 قرص)',
                    'price' => '25 ج.م',
                    'selected' => true,
                ],
                [
                    'id' => 3,
                    'name' => 'أتور 20 مجم (Ator 20mg)',
                    'current_package' => 'علبة كاملة (30 قرص)',
                    'price' => '110 ج.م',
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
