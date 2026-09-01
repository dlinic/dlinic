<?php

namespace App\Services\Mobile;

class PatientSubScreensService
{
    /**
     * Get patient profile edit form data
     */
    public function getEditProfileData(): array
    {
        return [
            'name' => 'محمد عبد الله',
            'phone' => '01012345678',
            'email' => 'mohamed.abdullah@example.com',
            'blood_type' => 'O+',
            'birth_date' => '1981-05-14',
            'gender' => 'ذكر',
            'national_id' => '28105140102345',
            'address' => 'القاهرة، التجمع الخامس، النرجس',
            'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
            'emergency_contact' => [
                'name' => 'فاطمة أحمد (الزوجة)',
                'phone' => '01123456789'
            ]
        ];
    }

    /**
     * Get comprehensive medical history data
     */
    public function getMedicalHistoryData(): array
    {
        return [
            'patient' => [
                'name' => 'محمد عبد الله',
                'file_number' => '#8472',
                'last_updated' => '15 أكتوبر 2026',
                'status' => 'معتمد'
            ],
            'allergies' => [
                [
                    'name' => 'حساسية البنسلين (Penicillin Allergy)',
                    'type' => 'دوائية',
                    'severity' => 'شديدة (High Risk)',
                    'notes' => 'تسبب طفح جلدي وضيق تنفس'
                ],
                [
                    'name' => 'أدوية السلفا (Sulfonamides)',
                    'type' => 'دوائية',
                    'severity' => 'متوسطة',
                    'notes' => 'تجنب أي مشتقات للسلفا'
                ]
            ],
            'chronic_diseases' => [
                [
                    'name' => 'ارتفاع ضغط الدم المزمن (Hypertension)',
                    'since' => '2021',
                    'status' => 'مستقر',
                    'treatment' => 'منتظم على العلاج الدوائي ومتابعة أسبوعية'
                ],
                [
                    'name' => 'ارتفاع نسبة الدهون الثلاثية (Hyperlipidemia)',
                    'since' => '2023',
                    'status' => 'تحت السيطرة',
                    'treatment' => 'نظام غذائي قليل الدهون ومكملات أوميجا 3'
                ]
            ],
            'surgeries' => [
                [
                    'title' => 'استئصال الزائدة الدودية (Appendectomy)',
                    'year' => '2018',
                    'hospital' => 'مستشفى دار الفؤاد',
                    'doctor' => 'د. خالد توفيق'
                ],
                [
                    'title' => 'قسطرة تشخيصية لشرايين القلب',
                    'year' => '2022',
                    'hospital' => 'مركز القلب التخصصي',
                    'doctor' => 'د. أحمد خليل'
                ]
            ],
            'family_history' => [
                'أمراض القلب والشرايين (الوالد)',
                'داء السكري النوع الثاني (الوالدة)'
            ]
        ];
    }

    /**
     * Get prescriptions and active medications archive
     */
    public function getPrescriptionsData(): array
    {
        return [
            'active_count' => 3,
            'total_count' => 8,
            'categories' => ['الكل (8)', 'النشطة حالياً (3)', 'روشتات إلكترونية (5)', 'روشتات ورقية مصورة (3)'],
            'prescriptions' => [
                [
                    'id' => 'RX-2026-894',
                    'type' => 'digital', // digital | scanned | patient_upload
                    'source_label' => 'روشتة إلكترونية معتمدة',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                    'date' => '28 أكتوبر 2026',
                    'status' => 'نشطة',
                    'diagnosis' => 'متابعة ضغط الدم الدوري وضبط الدهون',
                    'medications' => [
                        [
                            'name' => 'كونكور 5 مجم (Concor 5mg)',
                            'dose' => 'قرص واحد يومياً',
                            'timing' => 'صباحاً بعد الإفطار',
                            'duration' => 'مستمر لمدة شهر',
                            'remaining_days' => 14
                        ],
                        [
                            'name' => 'أسبوسيد 75 مجم (Aspocid 75mg)',
                            'dose' => 'قرص واحد يومياً',
                            'timing' => 'بعد الغداء',
                            'duration' => 'مستمر',
                            'remaining_days' => 20
                        ],
                        [
                            'name' => 'أتور 20 مجم (Ator 20mg)',
                            'dose' => 'قرص واحد يومياً',
                            'timing' => 'مساءً قبل النوم',
                            'duration' => 'لمدة 3 شهور',
                            'remaining_days' => 45
                        ]
                    ],
                    'can_refill' => true,
                    'is_pdf_available' => true
                ],
                [
                    'id' => 'RX-PAPER-2026-519',
                    'type' => 'scanned', // Scanned paper prescription from clinic doctor
                    'source_label' => 'روشتة ورقية مصورة من العيادة',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                    'date' => '10 أكتوبر 2026',
                    'status' => 'نشطة',
                    'diagnosis' => 'علاج التهاب الشعب الهوائية وكحة جافة حادة',
                    'image_url' => 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=800&auto=format&fit=crop&q=80',
                    'summary_notes' => 'روشتة ورقية بخط يد الطبيب - تم تصويرها وأرشفتها في ملف المريض بواسطة العيادة.',
                    'medications_count' => '3 أصناف مدونة بالروشتة',
                    'can_refill' => true,
                    'is_pdf_available' => false
                ],
                [
                    'id' => 'RX-PATIENT-2026-104',
                    'type' => 'patient_upload', // Uploaded by patient from external doctor/clinic
                    'source_label' => 'روشتة خارجية مرفوعة من المريض',
                    'doctor_name' => 'د. سامح عبد العزيز',
                    'doctor_specialty' => 'استشاري جراحة العظام والمفاصل (خارجي)',
                    'date' => '12 أغسطس 2026',
                    'status' => 'منتهية',
                    'diagnosis' => 'مسكنات ومضادات التهاب بعد التواء الكاحل',
                    'image_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=800&auto=format&fit=crop&q=80',
                    'summary_notes' => 'قام المريض بتصويرها ورفعها لتوثيق تاريخه العلاجي مع أطباء العظام.',
                    'medications_count' => 'صنفين مسكن وباسط عضلات',
                    'can_refill' => false,
                    'is_pdf_available' => false
                ],
                [
                    'id' => 'RX-2026-712',
                    'type' => 'digital',
                    'source_label' => 'روشتة إلكترونية منتهية',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                    'date' => '15 سبتمبر 2026',
                    'status' => 'منتهية',
                    'diagnosis' => 'كشف دوري وموجات صوتية على القلب',
                    'medications' => [
                        [
                            'name' => 'كابوتن 25 مجم (Capoten 25mg)',
                            'dose' => 'قرص عند اللزوم',
                            'timing' => 'في حالة ارتفاع الضغط فوق 140/90',
                            'duration' => 'عند اللزوم',
                            'remaining_days' => 0
                        ]
                    ],
                    'can_refill' => false
                ]
            ]
        ];
    }

    /**
     * Get lab tests & radiology reports data
     */
    public function getLabReportsData(): array
    {
        return [
            'total_files' => 5,
            'categories' => ['الكل', 'تحاليل دم', 'أشعة وموجات', 'رسم قلب'],
            'reports' => [
                [
                    'id' => 'LAB-8812',
                    'title' => 'تحليل دهون الدم الشامل (Lipid Profile)',
                    'lab_name' => 'معامل البرج - فرع التجمع',
                    'date' => '20 أكتوبر 2026',
                    'type' => 'تحليل دم',
                    'icon' => 'science',
                    'color' => 'purple',
                    'status' => 'طبيعي',
                    'file_size' => '1.8 MB',
                    'file_type' => 'PDF',
                    'download_url' => '#'
                ],
                [
                    'id' => 'RAD-5501',
                    'title' => 'موجات صوتية على القلب (Echocardiogram - إيكو)',
                    'lab_name' => 'مركز كايرو سكان للأشعة',
                    'date' => '15 سبتمبر 2026',
                    'type' => 'أشعة وموجات',
                    'icon' => 'ecg_heart',
                    'color' => 'blue',
                    'status' => 'تم الفحص',
                    'file_size' => '4.2 MB',
                    'file_type' => 'PDF',
                    'download_url' => '#'
                ],
                [
                    'id' => 'ECG-3390',
                    'title' => 'تخطيط كهربية القلب (Resting 12-Lead ECG)',
                    'lab_name' => 'عيادة د. أحمد خليل',
                    'date' => '15 سبتمبر 2026',
                    'type' => 'رسم قلب',
                    'icon' => 'vital_signs',
                    'color' => 'emerald',
                    'status' => 'سليم',
                    'file_size' => '950 KB',
                    'file_type' => 'PDF',
                    'download_url' => '#'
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
                    'download_url' => '#'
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
                    'download_url' => '#'
                ]
            ]
        ];
    }

    /**
     * Get care instructions and diet guides data
     */
    public function getDietInstructionsData(): array
    {
        return [
            'doctor' => [
                'name' => 'د. أحمد خليل',
                'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80'
            ],
            'instructions' => [
                [
                    'title' => 'نظام DASH الغذائي لصحة القلب والشرايين',
                    'category' => 'الحمية والتغذية',
                    'icon' => 'restaurant',
                    'color' => 'emerald',
                    'summary' => 'تقليل ملح الصوديوم لأقل من 2 جرام يومياً، والإكثار من الخضروات الورقية وزيت الزيتون.',
                    'tips' => [
                        'الامتناع التام عن الأطعمة المصنعة والوجبات السريعة عالية الصوديوم.',
                        'استبدال ملح الطعام بالأعشاب والليمون والبهارات الطبيعية.',
                        'تناول حفنة من المكسرات النيئة (جوز أو لوز) يومياً.'
                    ]
                ],
                [
                    'title' => 'برنامج النشاط البدني والمشي اليومي',
                    'category' => 'النشاط البدني',
                    'icon' => 'directions_walk',
                    'color' => 'blue',
                    'summary' => 'المشي السريع لمدة 30 دقيقة يومياً بمعدل 5 أيام في الأسبوع.',
                    'tips' => [
                        'المشي في أوقات الطقس المعتدل (الصباح الباكر أو بعد الغروب).',
                        'شرب كميات كافية من الماء قبل وبعد النشاط.',
                        'التوقف فوراً عند الشعور بأي نهجان زائد أو ألم في الصدر.'
                    ]
                ],
                [
                    'title' => 'مواعيد تناول الأدوية والانتظام اليومي',
                    'category' => 'الأدوية',
                    'icon' => 'medication',
                    'color' => 'purple',
                    'summary' => 'تثبيت مواعيد حبوب الضغط والسيولة وتجنب تفويت أي جرعة.',
                    'tips' => [
                        'أخذ دواء كونكور يومياً في نفس الساعة صباحاً.',
                        'عدم التوقف عن أي دواء بدون استشارة الطبيب مسبقاً.'
                    ]
                ]
            ]
        ];
    }

    /**
     * Get family members data
     */
    public function getFamilyMembersData(): array
    {
        return [
            'members' => [
                [
                    'id' => 1,
                    'name' => 'فاطمة أحمد',
                    'relationship' => 'الزوجة',
                    'age' => '39 سنة',
                    'blood_type' => 'A+',
                    'file_number' => '#8473',
                    'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=150&auto=format&fit=crop&q=80',
                    'active_prescriptions' => 1,
                    'upcoming_appointments' => 0
                ],
                [
                    'id' => 2,
                    'name' => 'يوسف محمد عبد الله',
                    'relationship' => 'الابن',
                    'age' => '12 سنة',
                    'blood_type' => 'O+',
                    'file_number' => '#8474',
                    'avatar' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=150&auto=format&fit=crop&q=80',
                    'active_prescriptions' => 0,
                    'upcoming_appointments' => 1
                ]
            ]
        ];
    }

    /**
     * Get medication refill request data
     */
    public function getMedicationRefillData(): array
    {
        return [
            'prescription_id' => 'RX-2026-894',
            'doctor_name' => 'د. أحمد خليل',
            'clinic_branch' => 'فرع التجمع الخامس - القاهرة',
            'allowed_refills' => 2,
            'refills_used' => 0,
            'medications' => [
                [
                    'id' => 1,
                    'name' => 'كونكور 5 مجم (Concor 5mg)',
                    'current_package' => 'شريطين (30 قرص)',
                    'price' => '85 ج.م',
                    'selected' => true
                ],
                [
                    'id' => 2,
                    'name' => 'أسبوسيد 75 مجم (Aspocid 75mg)',
                    'current_package' => 'شريطين (30 قرص)',
                    'price' => '25 ج.م',
                    'selected' => true
                ],
                [
                    'id' => 3,
                    'name' => 'أتور 20 مجم (Ator 20mg)',
                    'current_package' => 'علبة كاملة (30 قرص)',
                    'price' => '110 ج.م',
                    'selected' => false
                ]
            ],
            'delivery_options' => [
                [
                    'id' => 'pharmacy_pickup',
                    'title' => 'استلام من صيدلية العيادة',
                    'subtitle' => 'جاهز للاستلام خلال ساعتين مجاناً',
                    'icon' => 'storefront',
                    'cost' => 'مجاناً'
                ],
                [
                    'id' => 'home_delivery',
                    'title' => 'توصيل للمنزل عبر الصيدلية الشريكة',
                    'subtitle' => 'يصلك خلال 3 ساعات لمنزلك',
                    'icon' => 'local_shipping',
                    'cost' => '30 ج.م'
                ]
            ]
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
                    'brand_color' => 'from-blue-600 to-indigo-800'
                ],
                [
                    'id' => 'pm_2',
                    'type' => 'mastercard',
                    'title' => 'بطاقة بنك CIB الائتمانية',
                    'last_four' => '8921',
                    'expiry' => '12/27',
                    'is_default' => false,
                    'brand_color' => 'from-slate-800 to-slate-950'
                ]
            ],
            'wallets' => [
                [
                    'id' => 'vf_cash',
                    'title' => 'محفظة فودافون كاش',
                    'phone' => '01012345678',
                    'icon' => 'account_balance_wallet',
                    'color' => 'red'
                ],
                [
                    'id' => 'instapay',
                    'title' => 'إنستاباي (InstaPay IPA)',
                    'account' => 'mohamed@instapay',
                    'icon' => 'bolt',
                    'color' => 'purple'
                ]
            ]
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
            'approvals_needed' => 'الكشف بدون موافقة مسبقة • العمليات والأشعة تتطلب موافقة العيادة'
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
                    'icon' => 'redeem'
                ],
                [
                    'title' => 'كشف استشاري مجاني كامل',
                    'points_required' => 400,
                    'can_redeem' => false,
                    'icon' => 'stars'
                ],
                [
                    'title' => 'خصم 20% على التحاليل في المعامل الشريكة',
                    'points_required' => 150,
                    'can_redeem' => true,
                    'icon' => 'local_offer'
                ]
            ],
            'history' => [
                [
                    'description' => 'دعوة صديق: أحمد علي (حجز كشف)',
                    'date' => '25 أكتوبر 2026',
                    'points' => '+50 نقطة'
                ],
                [
                    'description' => 'إتمام كشف بالعيادة والتقييم',
                    'date' => '15 أكتوبر 2026',
                    'points' => '+25 نقطة'
                ]
            ]
        ];
    }

    /**
     * Get Blood Pressure & Vitals Tracker Data
     */
    public function getBloodPressureData(): array
    {
        return [
            'latest' => [
                'systolic' => 120,
                'diastolic' => 80,
                'heart_rate' => 74,
                'status' => 'طبيعي ومثالي',
                'badge_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                'time' => 'اليوم 08:30 ص',
            ],
            'chart_points' => [
                ['day' => 'السبت', 'sys' => 125, 'dia' => 82],
                ['day' => 'الأحد', 'sys' => 122, 'dia' => 80],
                ['day' => 'الإثنين', 'sys' => 118, 'dia' => 78],
                ['day' => 'الثلاثاء', 'sys' => 130, 'dia' => 85],
                ['day' => 'الأربعاء', 'sys' => 124, 'dia' => 81],
                ['day' => 'الخميس', 'sys' => 120, 'dia' => 80],
            ],
            'history' => [
                ['date' => 'اليوم 08:30 ص', 'bp' => '120/80', 'hr' => '74 bpm', 'status' => 'طبيعي', 'note' => 'بعد الاستيقاظ مباشرة'],
                ['date' => 'أمس 09:15 م', 'bp' => '124/82', 'hr' => '78 bpm', 'status' => 'طبيعي', 'note' => 'قبل النوم'],
                ['date' => '27 أكتوبر 08:00 ص', 'bp' => '130/85', 'hr' => '82 bpm', 'status' => 'مرتفع قليلاً', 'note' => 'بعد مجهود صعود الدرج'],
            ],
        ];
    }

    /**
     * Get Emergency SOS & Cardiac Triage Data
     */
    public function getEmergencySosData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'emergency_hotline' => '123',
            'clinic_emergency_phone' => '01099998888',
            'doctor_emergency_line' => '01234567890',
            'immediate_guidelines' => [
                'التزام الهدوء والجلوس في وضع مائل بزاوية 45 درجة',
                'تناول قرص أسبرين أطفال (مضغ) إذا لم يكن لديك حساسية',
                'فك أي ملابس ضيقة حول العنق والصدر فوراً',
                'عدم قيادة السيارة بنفسك تحت أي ظرف',
            ],
            'nearest_hospitals' => [
                ['name' => 'مستشفى دار الفؤاد - مصر الجديدة', 'distance' => '4.2 كم', 'phone' => '16555'],
                ['name' => 'مستشفى السلام الدولي - المعادي', 'distance' => '2.8 كم', 'phone' => '19097'],
            ],
        ];
    }
}
