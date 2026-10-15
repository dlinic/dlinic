<?php

namespace App\Services\Mobile;

use App\Models\Appointment;

class BookingFlowService
{
    /**
     * Get Doctor Certificates, Awards & Qualifications Data
     */
    public function getDoctorCertificatesData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'doctor_title' => 'استشاري أمراض القلب والقسطرة التداخلية',
            'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
            'stats' => [
                ['value' => '+18', 'label' => 'عاماً من الخبرة'],
                ['value' => '+12K', 'label' => 'كشفاً ناجحاً'],
                ['value' => '+3.5K', 'label' => 'قسطرة تداخلية'],
            ],
            'degrees' => [
                [
                    'title' => 'دكتوراه أمراض القلب والأوعية الدموية',
                    'institution' => 'كلية الطب - جامعة القاهرة (قصر العيني)',
                    'year' => '2012',
                    'icon' => 'school',
                    'color' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                ],
                [
                    'title' => 'زمالة الكلية الأمريكية لأمراض القلب (FACC)',
                    'institution' => 'American College of Cardiology - الولايات المتحدة',
                    'year' => '2016',
                    'icon' => 'military_tech',
                    'color' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                ],
                [
                    'title' => 'عضو الجمعية الأوروبية لطب وجراحة القلب (ESC)',
                    'institution' => 'European Society of Cardiology - فرنسا',
                    'year' => '2018',
                    'icon' => 'verified_user',
                    'color' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                ],
                [
                    'title' => 'دبلوم قسطرة الشرايين التاجية الدقيقة',
                    'institution' => 'جامعة هامبورغ - ألمانيا',
                    'year' => '2019',
                    'icon' => 'cardiology',
                    'color' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                ],
            ],
            'awards' => [
                [
                    'title' => 'جائزة التميز الطبي في جراحات القلب والقسطرة',
                    'giver' => 'نقابة أطباء مصر',
                    'year' => '2022',
                ],
                [
                    'title' => 'أفضل بحث إكلينيكي في علاج احتشاء عضلة القلب',
                    'giver' => 'المؤتمر السنوي لجمعية القلب المصرية',
                    'year' => '2024',
                ],
            ],
        ];
    }

    /**
     * Get Doctor Stories & Video Tips
     */
    public function getDoctorStoriesData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'doctor_title' => 'استشاري أمراض القلب والقسطرة التداخلية',
            'doctor_avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80',
            'stats' => [
                ['label' => 'فيديوهات توعوية', 'value' => '24+'],
                ['label' => 'مشاهدة إجمالية', 'value' => '65.4K'],
                ['label' => 'محتوى معتمد', 'value' => '100%'],
            ],
            'reels' => [
                [
                    'id' => 1,
                    'title' => 'نصيحة اليوم',
                    'icon' => 'favorite',
                    'color' => 'from-rose-500 via-pink-500 to-amber-400',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=300&auto=format&fit=crop&q=80',
                    'duration' => '0:45',
                    'views' => '1.2K',
                    'category' => 'نصائح طبية',
                ],
                [
                    'id' => 2,
                    'title' => 'أخطاء الضغط',
                    'icon' => 'vital_signs',
                    'color' => 'from-blue-500 via-indigo-500 to-cyan-400',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=300&auto=format&fit=crop&q=80',
                    'duration' => '0:58',
                    'views' => '2.5K',
                    'category' => 'إرشادات طوارئ',
                ],
                [
                    'id' => 3,
                    'title' => 'يوم بالعمليات',
                    'icon' => 'medical_services',
                    'color' => 'from-purple-500 via-fuchsia-500 to-pink-500',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1551076805-e1869033e561?w=300&auto=format&fit=crop&q=80',
                    'duration' => '1:12',
                    'views' => '4.1K',
                    'category' => 'إجراءات علاجية',
                ],
                [
                    'id' => 4,
                    'title' => 'قصة تعافي',
                    'icon' => 'health_and_safety',
                    'color' => 'from-emerald-500 via-teal-500 to-cyan-400',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1579684385127-1ef15d508118?w=300&auto=format&fit=crop&q=80',
                    'duration' => '1:30',
                    'views' => '3.8K',
                    'category' => 'قصص شفاء',
                ],
                [
                    'id' => 5,
                    'title' => 'سؤال وجواب',
                    'icon' => 'quiz',
                    'color' => 'from-amber-500 via-orange-500 to-rose-400',
                    'seen' => true,
                    'image' => 'https://images.unsplash.com/photo-1532938911079-1b06ac7ceec7?w=300&auto=format&fit=crop&q=80',
                    'duration' => '0:50',
                    'views' => '5.0K',
                    'category' => 'أسئلة شائعة',
                ],
            ],
            'categories' => [
                ['id' => 'all', 'label' => 'الكل', 'icon' => 'grid_view'],
                ['id' => 'tips', 'label' => 'نصائح طبية', 'icon' => 'verified'],
                ['id' => 'emergency', 'label' => 'إرشادات طوارئ', 'icon' => 'e911_emergency'],
                ['id' => 'procedures', 'label' => 'إجراءات علاجية', 'icon' => 'medical_services'],
                ['id' => 'prevention', 'label' => 'وقاية وتغذية', 'icon' => 'nutrition'],
            ],
            'stories' => [
                [
                    'id' => 1,
                    'title' => 'أهم 5 علامات لسلامة عضلة القلب ومعدل ضغط الدم الطبيعي',
                    'synopsis' => 'دليل عملي لفهم إشارات الجسم المبكرة ومؤشرات كفاءة النبض أثناء الراحة والجهد البدني.',
                    'duration' => '02:45',
                    'thumbnail' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&auto=format&fit=crop&q=80',
                    'category' => 'نصائح طبية',
                    'category_slug' => 'tips',
                    'views' => '4.8K',
                    'likes' => '1.2K',
                    'likes_count' => 1240,
                    'time_ago' => 'منذ يومين',
                    'badge' => 'الأكثر مشاهدة 🔥',
                    'tags' => ['صحة_القلب', 'ضغط_الدم', 'نبضات_القلب'],
                ],
                [
                    'id' => 2,
                    'title' => 'كيف تتعامل مع آلام الصدر المفاجئة وخفقان القلب السريع؟',
                    'synopsis' => 'إسعافات أولية عاجلة وخطوات التصرف الصحيح عند الشعور بضيق التنفس أو ألم منتصف الصدر.',
                    'duration' => '03:15',
                    'thumbnail' => 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=600&auto=format&fit=crop&q=80',
                    'category' => 'إرشادات طوارئ',
                    'category_slug' => 'emergency',
                    'views' => '9.3K',
                    'likes' => '3.1K',
                    'likes_count' => 3120,
                    'time_ago' => 'منذ 4 أيام',
                    'badge' => 'إرشادات عاجلة ⚠️',
                    'tags' => ['طوارئ', 'ألم_الصدر', 'خفقان_القلب'],
                ],
                [
                    'id' => 3,
                    'title' => 'شرح تفصيلي ومبسط: متى تحتاج لعمل قسطرة قلبية تشخيصية؟',
                    'synopsis' => 'كل ما تود معرفته عن خطوات فحص الشرايين التاجية بالقسطرة وكيفية التحضير ليوم الإجراء.',
                    'duration' => '04:10',
                    'thumbnail' => 'https://images.unsplash.com/photo-1551076805-e1869033e561?w=600&auto=format&fit=crop&q=80',
                    'category' => 'إجراءات علاجية',
                    'category_slug' => 'procedures',
                    'views' => '6.7K',
                    'likes' => '2.4K',
                    'likes_count' => 2410,
                    'time_ago' => 'منذ أسبوع',
                    'badge' => 'فيديو توضيحي 🩺',
                    'tags' => ['قسطرة_القلب', 'الشرايين_التاجية'],
                ],
                [
                    'id' => 4,
                    'title' => 'نظام غذائي متوازن لمرضى الضغط المرتفع وتقليل الكوليسترول',
                    'synopsis' => 'أفضل الأطعمة التي تساهم في حماية بطانة الشرايين وتقليل استهلاك الصوديوم دون حرمان.',
                    'duration' => '03:40',
                    'thumbnail' => 'https://images.unsplash.com/photo-1498837167922-ddd27525d352?w=600&auto=format&fit=crop&q=80',
                    'category' => 'وقاية وتغذية',
                    'category_slug' => 'prevention',
                    'views' => '5.2K',
                    'likes' => '1.9K',
                    'likes_count' => 1930,
                    'time_ago' => 'منذ أسبوعين',
                    'badge' => 'نصيحة غذائية 🥗',
                    'tags' => ['تغذية_صحية', 'الكوليسترول', 'الضغط'],
                ],
            ],
        ];
    }

    /**
     * Get Home Visit Booking Data
     */
    public function getHomeVisitData(): array
    {
        return [
            'fee' => '1,200 ج.م',
            'duration' => '45 - 60 دقيقة',
            'includes' => [
                'كشف إكلينيكي كامل من الطبيب الاستشاري بالمنزل',
                'رسم قلب سريع (ECG) متنقل وفحص النبض',
                'قياس ضغط الدم ونسبة الأكسجين والسكر العشوائي',
                'كتابة الروشتة العلاجية وتوجيه الرعاية التمريضية',
            ],
            'available_zones' => [
                'المعادي والمقطم والتجمع الخامس',
                'الشيخ زايد ومدينة 6 أكتوبر',
                'مدينة نصر ومصر الجديدة والدقي',
            ],
        ];
    }

    /**
     * Get Booking Payment Screen Data
     */
    public function getBookingPaymentData(?int $clinicId = null, ?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        // If not found by query, attempt to resolve latest appointment for authenticated patient or system latest
        if (! $appointment) {
            $patientId = auth('patient')->id() ?? session('patient_id');
            if ($patientId) {
                $appointment = \App\Models\Appointment::with(['branch', 'doctor', 'clinic', 'service'])
                    ->where('patient_id', $patientId)
                    ->latest()
                    ->first();
            }
        }

        // Resolve real Clinic, Doctor, Service and Branch dynamically from DB
        $clinic = $appointment?->clinic
            ?? \App\Models\Clinic::find($clinicId ?? tenant_id() ?? \App\Models\Clinic::first()?->id)
            ?? \App\Models\Clinic::first();

        $activeClinicId = $clinic?->id ?? 1;

        $doctor = $appointment?->doctor
            ?? \App\Models\ClinicStaff::where('clinic_id', $activeClinicId)->where('staff_type', 'doctor')->first()
            ?? \App\Models\ClinicStaff::where('staff_type', 'doctor')->first()
            ?? \App\Models\ClinicStaff::first();

        $service = $appointment?->service
            ?? \App\Models\Service::where('clinic_id', $activeClinicId)->first()
            ?? \App\Models\Service::first();

        $branch = $appointment?->branch
            ?? \App\Models\Branch::where('clinic_id', $activeClinicId)->first()
            ?? \App\Models\Branch::first();

        $paymentMethods = [
            [
                'id' => 'cash',
                'title' => 'الدفع عند الوصول في مقر العيادة (كاش)',
                'icon' => 'payments',
                'badge' => 'الافتراضي',
                'provider' => 'clinic',
                'is_online' => false,
                'subtitle' => 'سداد القيمة نقداً لموظف الاستقبال عند الحضور لمقر العيادة دون الحاجة لبطاقة بنكية',
            ],
            [
                'id' => 'paymob_card',
                'title' => 'بطاقة بنكية وكروت ميزة (Visa / Mastercard / Meeza)',
                'icon' => 'credit_card',
                'badge' => 'سداد فوري ومؤكد',
                'provider' => 'card',
                'is_online' => true,
                'subtitle' => 'دفع إلكتروني فوري ومحمي بأعلى معايير التشفير والأمان البنكي المصرفي (3D Secure)',
            ],
            [
                'id' => 'paymob_wallet',
                'title' => 'المحافظ الإلكترونية (فودافون كاش، أورنج، اتصالات، WE Pay)',
                'icon' => 'account_balance_wallet',
                'badge' => 'سداد لحظي عبر الهاتف',
                'provider' => 'wallet',
                'is_online' => true,
                'subtitle' => 'خصم فوري مباشر من رصيد محفظتك الرقمية برقم الهاتف المسجل بطلب تأكيد سريع',
            ],
            [
                'id' => 'paymob_instapay',
                'title' => 'إنستاباي (InstaPay - شبكة المدفوعات اللحظية)',
                'icon' => 'bolt',
                'badge' => 'تحويل بنكي لحظي IPA',
                'provider' => 'instapay',
                'is_online' => true,
                'subtitle' => 'الدفع المباشر والآمن عبر حسابك البنكي وتطبيق InstaPay بدون أي رسوم إضافية',
            ],
            [
                'id' => 'paymob_kiosk',
                'title' => 'منافذ التحصيل الإلكتروني (فوري، أمان، مصاري، Bee)',
                'icon' => 'storefront',
                'badge' => 'كود سداد 24 ساعة',
                'provider' => 'kiosk',
                'is_online' => true,
                'subtitle' => 'استخراج كود دفع رقمي فوري صالح للسداد في أي منفذ تجاري أو كشك قريب منك',
            ],
            [
                'id' => 'paymob_valu',
                'title' => 'التقسيط الطبي الميسر (ValU / البنوك المتعاقدة)',
                'icon' => 'calendar_month',
                'badge' => 'تقسيط حتى 12 شهراً',
                'provider' => 'valu',
                'is_online' => true,
                'subtitle' => 'قسّط قيمة الكشف والخدمات الطبية على دفعات شهرية ميسرة وبدون فوائد إضافية',
            ],
        ];

        $fee = (float) ($appointment?->service?->price ?? $service?->price ?? 450);
        $discount = min(50, (float) ($fee * 0.15));
        $total = max(0, $fee - $discount);

        if ($appointment) {
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '04:30 PM';
            $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

            return [
                'appointment_id' => $appointment->id,
                'booking_code' => $appointment->booking_code,
                'appointment' => [
                    'doctor_name' => $appointment->doctor?->name ?? $doctor?->name ?? $clinic?->doctor_name ?? 'طبيب العيادة',
                    'service' => $appointment->service?->title ?? $appointment->service?->name ?? $service?->title ?? $service?->name ?? 'كشف استشاري',
                    'date' => $date,
                    'time' => $timeArabic,
                    'branch' => ($appointment->branch?->name ?? $branch?->name ?? 'فرع العيادة').($branch?->address ? ' - '.$branch->address : ''),
                ],
                'pricing' => [
                    'consultation_fee' => (int) $fee,
                    'discount' => (int) $discount,
                    'vat' => 0,
                    'total' => (int) $total,
                ],
                'payment_methods' => $paymentMethods,
            ];
        }

        // Dynamic fallback built purely from real database entities
        $dateFormatted = now()->addDay()->locale('ar')->isoFormat('dddd D MMMM Y');
        $resolvedCode = $bookingCode ?: 'APT-'.date('Y').'-'.str_pad((string) rand(100, 999), 4, '0', STR_PAD_LEFT);

        return [
            'appointment_id' => $appointmentId ?? 1,
            'booking_code' => $resolvedCode,
            'appointment' => [
                'doctor_name' => $doctor?->name ?? $clinic?->doctor_name ?? 'طبيب العيادة',
                'service' => $service?->title ?? $service?->name ?? 'كشف عيادة واستشارة أولى',
                'date' => $dateFormatted,
                'time' => '05:00 م',
                'branch' => ($branch?->name ?? 'الفرع الرئيسي').($branch?->address ? ' - '.$branch->address : ''),
            ],
            'pricing' => [
                'consultation_fee' => (int) $fee,
                'discount' => (int) $discount,
                'vat' => 0,
                'total' => (int) $total,
            ],
            'payment_methods' => $paymentMethods,
        ];
    }

    /**
     * Get Booking Success Data
     */
    public function getBookingSuccessData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        $methodKey = request('payment_method');
        $resolvedMethodLabel = match ($methodKey) {
            'cash' => 'الدفع عند الوصول في مقر العيادة (كاش)',
            'paymob_card', 'card' => 'مدفوع إلكترونياً (بطاقة بنكية / كروت ميزة)',
            'paymob_wallet', 'wallet' => 'مدفوع بالمحفظة الإلكترونية',
            'paymob_instapay', 'instapay' => 'مدفوع عبر شبكة المدفوعات اللحظية (InstaPay)',
            'paymob_kiosk', 'kiosk' => 'سداد عبر منافذ التحصيل (فوري / أمان)',
            'paymob_valu', 'valu' => 'التقسيط الطبي الميسر',
            default => 'سداد إلكتروني مؤكد وموثق',
        };

        if ($appointment) {
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

            return [
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'doctor_name' => $appointment->doctor?->name ?? 'د. الطبيب المعالج',
                'doctor_specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                'service' => 'كشف عيادة واستشارة أولى',
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeArabic,
                'branch' => ($appointment->branch?->name ?? 'فرع العيادة').' - '.($appointment->branch?->address ?? ''),
                'branch_name' => $appointment->branch?->name ?? 'فرع العيادة',
                'branch_address' => $appointment->branch?->address ?? 'مقر العيادة الرئيسي',
                'amount_paid' => '450 ج.م',
                'payment_method' => $resolvedMethodLabel,
                'qr_code_sample' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='.urlencode($code),
            ];
        }

        return [
            'appointment_id' => 1,
            'booking_id' => $bookingCode ?: 'APT-2026-908',
            'doctor_name' => 'د. أحمد خليل',
            'doctor_specialty' => 'استشاري القلب والقسطرة التداخلية',
            'service' => 'كشف استشاري قلب وقسطرة',
            'date' => 'الخميس 19 أكتوبر 2026',
            'raw_date' => '2026-10-19',
            'raw_time' => '16:30',
            'time' => '04:30 م',
            'branch' => 'الفرع الرئيسي - المعادي (شارع النصر)',
            'branch_name' => 'فرع المعادي الرئيسي',
            'branch_address' => 'شارع النصر، المعادي، القاهرة',
            'amount_paid' => '400 ج.م',
            'payment_method' => $resolvedMethodLabel,
            'qr_code_sample' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='.urlencode($bookingCode ?: 'APT-2026-908'),
        ];
    }

    /**
     * Get Appointment Details & QR Code Data
     */
    public function getAppointmentDetailsData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

            $statusKey = $appointment->status ?? 'confirmed';
            $statusLabels = [
                'confirmed' => 'مؤكد ومعتمد',
                'pending' => 'قيد الانتظار والتأكيد',
                'rescheduled' => 'تم تعديل الموعد',
                'completed' => 'مكتمل ومنتهي',
                'cancelled' => 'ملغي',
                'rejected' => 'مرفوض',
            ];

            return [
                'id' => $appointment->id,
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'status' => $statusLabels[$statusKey] ?? 'مؤكد ومعتمد',
                'status_key' => $statusKey,
                'doctor_name' => $appointment->doctor?->name ?? 'د. الطبيب المعالج',
                'doctor_specialty' => 'استشاري القلب والقسطرة التداخلية',
                'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                'patient_name' => $appointment->patient?->name ?? 'مريض العيادة',
                'patient_phone' => $appointment->patient?->phone ?? '01012345678',
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeArabic,
                'branch' => ($appointment->branch?->name ?? 'فرع العيادة').' ('.($appointment->branch?->address ?? '').')',
                'branch_name' => $appointment->branch?->name ?? 'فرع العيادة',
                'branch_address' => $appointment->branch?->address ?? 'شارع رئيسي',
                'branch_phone' => $appointment->branch?->phone ?? '19XXX',
                'map_url' => 'https://maps.google.com/?q='.urlencode(($appointment->branch?->name ?? '').' '.($appointment->branch?->address ?? '')),
                'service' => 'كشف عيادة واستشارة أولى',
                'fee' => '450 ج.م',
                'paid_status' => 'الدفع عند الوصول في مقر العيادة',
                'notes' => $appointment->notes ?? 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار أي تحاليل أو فحوصات سابقة.',
                'instructions' => [
                    'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس العلامات الحيوية.',
                    'إحضار كافة الفحوصات والتحاليل والأشعة السابقة أو قائمة الأدوية الحالية.',
                    'في حال إجراء موجات صوتية أو رسم قلب، يفضل ارتداء ملابس مريحة.',
                    'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.',
                ],
                'qr_code' => url('/mobile/booking/appointment-details?appointment_id='.$appointment->id.'&booking_code='.rawurlencode((string) $code)),
                'video_call' => $appointment->videoCall ? [
                    'is_video_call' => true,
                    'id' => $appointment->videoCall->id,
                    'room_id' => $appointment->videoCall->room_id,
                    'status' => $appointment->videoCall->status,
                    'call_status' => $appointment->videoCall->call_status,
                    'call_url' => $appointment->videoCall->room_id
                        ? url('/mobile/telehealth/video-call/room/'.rawurlencode((string) $appointment->videoCall->room_id))
                        : null,
                ] : ['is_video_call' => false],
            ];
        }

        return [
            'id' => 1,
            'appointment_id' => 1,
            'booking_id' => $bookingCode ?: 'APT-2026-908',
            'status' => 'مؤكد ومعتمد',
            'status_key' => 'confirmed',
            'doctor_name' => 'د. أحمد خليل',
            'doctor_specialty' => 'استشاري القلب والقسطرة التداخلية',
            'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
            'patient_name' => 'محمد صابر إبراهيم',
            'patient_phone' => '01012345678',
            'date' => 'الخميس 19 أكتوبر 2026',
            'raw_date' => '2026-10-19',
            'raw_time' => '16:30',
            'time' => '04:30 م',
            'branch' => 'الفرع الرئيسي - المعادي (شارع النصر)',
            'branch_name' => 'فرع المعادي الرئيسي',
            'branch_address' => 'شارع النصر، المعادي، القاهرة',
            'branch_phone' => '19XXX',
            'map_url' => 'https://maps.google.com/?q='.urlencode('شارع النصر المعادي القاهرة'),
            'service' => 'كشف استشاري قلب وقسطرة',
            'fee' => '450 ج.م',
            'paid_status' => 'مدفوع إلكترونياً (Visa ****4012)',
            'notes' => 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار أي تحاليل أو أشعة سابقة.',
            'instructions' => [
                'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس العلامات الحيوية.',
                'إحضار كافة الفحوصات والتحاليل والأشعة السابقة أو قائمة الأدوية الحالية.',
                'في حال إجراء موجات صوتية أو رسم قلب، يفضل ارتداء ملابس مريحة.',
                'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.',
            ],
            'qr_code' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data='.urlencode($bookingCode ?: 'APT-2026-908'),
        ];
    }

    /**
     * Get Realtime Queue Tracker Data
     */
    public function getQueueTrackerData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'current_turn' => 12,
            'my_turn' => 15,
            'remaining_patients' => 2,
            'estimated_wait_time' => '18 دقيقة',
            'clinic_room' => 'غرفة الكشف 1 (الدور الثاني)',
            'doctor_status' => 'الطبيب متواجد حالياً ويقوم بالكشف',
            'recent_history' => [
                ['turn' => 10, 'status' => 'مكتمل وتمت المغادرة', 'time' => '04:05 م'],
                ['turn' => 11, 'status' => 'مكتمل وتمت المغادرة', 'time' => '04:18 م'],
                ['turn' => 12, 'status' => 'داخل غرفة الكشف حالياً', 'time' => '04:30 م (الآن)'],
            ],
        ];
    }

    /**
     * Get Smart Waitlist Data
     */
    public function getWaitlistData(): array
    {
        return [
            'doctor_name' => 'د. أحمد خليل',
            'requested_date' => 'الأحد 22 أكتوبر 2026',
            'waitlist_position' => 2,
            'status' => 'على قائمة الانتظار الذكية',
            'alert_policy' => 'سيتم إشعارك فوراً عبر الـ SMS وواتساب في حال اعتذار أي مريض أو توفر موعد شاغر.',
        ];
    }

    /**
     * Get Reschedule & Cancel Data
     */
    public function getRescheduleCancelData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

            return [
                'appointment' => [
                    'id' => $code,
                    'raw_id' => $appointment->id,
                    'doctor_name' => $appointment->doctor?->name ?? 'د. الطبيب المعالج',
                    'service' => 'كشف عيادة واستشارة أولى',
                    'date' => $date,
                    'time' => $timeArabic,
                    'branch' => $appointment->branch?->name ?? 'فرع العيادة',
                    'branch_id' => $appointment->branch_id,
                ],
                'policy' => 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف المحدد.',
            ];
        }

        return [
            'appointment' => [
                'id' => $bookingCode ?: 'APT-2026-908',
                'raw_id' => 1,
                'doctor_name' => 'د. أحمد خليل',
                'service' => 'كشف استشاري قلب وقسطرة',
                'date' => 'الخميس 19 أكتوبر 2026',
                'time' => '04:30 م',
                'branch' => 'الفرع الرئيسي - المعادي',
                'branch_id' => 1,
            ],
            'policy' => 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف.',
        ];
    }

    /**
     * Resolve Appointment with Eager Loaded Relations
     */
    protected function resolveAppointment(?string $bookingCode = null, ?int $appointmentId = null): ?Appointment
    {
        try {
            if ($appointmentId) {
                return Appointment::with(['branch', 'doctor', 'clinic', 'patient', 'videoCall'])->find($appointmentId);
            }

            if ($bookingCode) {
                $appointment = Appointment::with(['branch', 'doctor', 'clinic', 'patient', 'videoCall'])
                    ->where('booking_code', $bookingCode)
                    ->first();

                if ($appointment) {
                    return $appointment;
                }

                if (preg_match('/APT-\d{4}-(\d+)/', $bookingCode, $m)) {
                    return Appointment::with(['branch', 'doctor', 'clinic', 'patient', 'videoCall'])->find((int) $m[1]);
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
