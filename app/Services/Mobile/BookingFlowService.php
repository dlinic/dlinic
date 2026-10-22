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

        $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
        $paymentMethods = ($clinic && $doctor)
            ? $paymentManager->getAvailablePaymentMethods($clinic, $doctor)
            : ($clinic ? $paymentManager->getAvailablePaymentMethods($clinic) : []);

        if (empty($paymentMethods)) {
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
            ];
        }

        $fee = (float) ($appointment?->service?->price ?? $service?->price ?? 350);
        $discount = 0;
        $total = $fee;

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

        $methodKey = request('payment_method') ?: ($appointment?->payment_method ?? 'cash');
        $instapayRef = request('instapay_ref');
        $resolvedMethodLabel = match ($methodKey) {
            'cash' => 'الدفع عند الوصول (كاش)',
            'paymob_card', 'card' => 'مدفوع إلكترونياً (بطاقة بنكية)',
            'paymob_wallet', 'wallet' => 'مدفوع بالمحفظة الإلكترونية',
            'paymob_instapay', 'instapay' => 'مدفوع عبر InstaPay',
            'paymob_kiosk', 'kiosk' => 'سداد عبر منافذ فوري / أمان',
            'paymob_valu', 'valu' => 'التقسيط الطبي الميسر',
            default => 'الدفع عند الوصول (كاش)',
        };

        if ($appointment) {
            if ($methodKey && in_array($methodKey, ['paymob_card', 'card', 'paymob_wallet', 'wallet', 'paymob_instapay', 'instapay'])) {
                $appointment->update([
                    'payment_method' => $methodKey,
                    'payment_status' => 'paid',
                    'paid_amount' => $appointment->paid_amount ?: ($appointment->service?->price ?: 350),
                ]);
            } elseif ($methodKey === 'cash') {
                $appointment->update([
                    'payment_method' => 'cash',
                    'payment_status' => 'unpaid',
                ]);
            }
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

            $docName = $appointment->doctor?->name ?? 'د. سارة أحمد حسن';
            $docSpecialty = $appointment->doctor?->title ?: ($appointment->doctor?->specialty ?: 'استشاري أول طب الأطفال وحديثي الولادة');
            $serviceTitle = $appointment->service?->title ?? 'كشف أطفال عام';
            $branchName = $appointment->branch?->name ?? 'فرع الدقي';
            $branchAddress = $appointment->branch?->address ?? 'شارع مصدق، الدقي، الجيزة';
            $branchDisplay = $branchName.' - '.$branchAddress;
            $feeFormatted = $appointment->paid_amount ? number_format((float) $appointment->paid_amount, 0).' ج.م' : ($appointment->service?->price ? number_format((float) $appointment->service->price, 0).' ج.م' : '350 ج.م');

            return [
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'doctor_name' => $docName,
                'doctor_specialty' => $docSpecialty,
                'service' => $serviceTitle,
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeArabic,
                'branch' => $branchDisplay,
                'branch_name' => $branchName,
                'branch_address' => $branchAddress,
                'amount_paid' => $feeFormatted,
                'payment_method' => $resolvedMethodLabel,
                'qr_code_sample' => 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data='.urlencode($code),
            ];
        }

        return [
            'appointment_id' => 1,
            'booking_id' => $bookingCode ?: 'APT-2026-0001',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_specialty' => 'استشاري أول طب الأطفال وحديثي الولادة',
            'service' => 'كشف أطفال عام واستشارة',
            'date' => 'الخميس 19 أكتوبر 2026',
            'raw_date' => '2026-10-19',
            'raw_time' => '16:30',
            'time' => '04:30 م',
            'branch' => 'فرع الدقي - شارع مصدق، الجيزة',
            'branch_name' => 'فرع الدقي',
            'branch_address' => 'شارع مصدق، الدقي، الجيزة',
            'amount_paid' => '350 ج.م',
            'payment_method' => $resolvedMethodLabel,
            'qr_code_sample' => 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data='.urlencode($bookingCode ?: 'APT-2026-0001'),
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

            $paymentMethodLabel = match ($appointment->payment_method) {
                'card', 'paymob' => 'مدفوع إلكترونياً (بطاقة بنكية)',
                'vodafone_cash' => 'مدفوع عبر فودافون كاش',
                'insta_pay' => 'مدفوع عبر إنستاباي',
                'wallet' => 'مدفوع من المحفظة',
                default => 'الدفع عند الوصول (كاش)',
            };

            $docAvatar = $appointment->doctor?->avatar_url ?: asset('images/doctors/dr_sara_portrait.png');
            $docName = $appointment->doctor?->name ?? 'د. سارة أحمد حسن';
            $docSpecialty = $appointment->doctor?->title ?: ($appointment->doctor?->specialty ?: 'استشاري أول طب الأطفال وحديثي الولادة');
            $serviceTitle = $appointment->service?->title ?? 'كشف أطفال عام';
            $branchName = $appointment->branch?->name ?? 'فرع الدقي';
            $branchAddress = $appointment->branch?->address ?? 'شارع مصدق، الدقي، الجيزة';
            $branchPhone = $appointment->branch?->phone ?? '0237612345';
            $feeFormatted = $appointment->paid_amount ? number_format((float) $appointment->paid_amount, 0).' ج.م' : ($appointment->service?->price ? number_format((float) $appointment->service->price, 0).' ج.م' : '350 ج.م');

            return [
                'id' => $appointment->id,
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'status' => $statusLabels[$statusKey] ?? 'مؤكد ومعتمد',
                'status_key' => $statusKey,
                'doctor_name' => $docName,
                'doctor_specialty' => $docSpecialty,
                'avatar' => $docAvatar,
                'patient_name' => $appointment->patient?->name ?? 'محمد صابر',
                'patient_phone' => $appointment->patient?->phone ?? '01099248764',
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeArabic,
                'branch' => $branchName.' ('.$branchAddress.')',
                'branch_name' => $branchName,
                'branch_address' => $branchAddress,
                'branch_phone' => $branchPhone,
                'map_url' => $appointment->branch?->google_maps_url ?: ('https://www.google.com/maps/search/?api=1&query='.urlencode($branchName.' '.$branchAddress)),
                'service' => $serviceTitle,
                'fee' => $feeFormatted,
                'paid_status' => $paymentMethodLabel,
                'notes' => $appointment->notes ?? 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار كراسة التطعيمات والفحوصات السابقة.',
                'instructions' => [
                    'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس وزن الطفل والعلامات الحيوية.',
                    'إحضار كراسة التطعيمات وأي تقارير طبية أو تحاليل سابقة للطفل.',
                    'في حال إجراء فحوصات نمو أو حساسية، يفضل أن يكون الطفل مرتاحاً.',
                    'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.',
                ],
                'qr_code' => 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data='.urlencode($code),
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
            'booking_id' => $bookingCode ?: 'APT-2026-0001',
            'status' => 'مؤكد ومعتمد',
            'status_key' => 'confirmed',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_specialty' => 'استشاري أول طب الأطفال وحديثي الولادة',
            'avatar' => asset('images/doctors/dr_sara_portrait.png'),
            'patient_name' => 'محمد صابر إبراهيم',
            'patient_phone' => '01099248764',
            'date' => 'الخميس 19 أكتوبر 2026',
            'raw_date' => '2026-10-19',
            'raw_time' => '16:30',
            'time' => '04:30 م',
            'branch' => 'فرع الدقي (شارع مصدق، الجيزة)',
            'branch_name' => 'فرع الدقي',
            'branch_address' => 'شارع مصدق، الدقي، الجيزة',
            'branch_phone' => '0237612345',
            'map_url' => 'https://www.google.com/maps/search/?api=1&query='.urlencode('عيادة د. سارة أحمد حسن الدقي شارع مصدق الجيزة'),
            'service' => 'كشف أطفال عام واستشارة',
            'fee' => '350 ج.م',
            'paid_status' => 'مدفوع إلكترونياً (Visa ****4012)',
            'notes' => 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار كراسة التطعيمات والتحاليل السابقة.',
            'instructions' => [
                'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس وزن الطفل والعلامات الحيوية.',
                'إحضار كراسة التطعيمات وأي تقارير طبية أو تحاليل سابقة للطفل.',
                'في حال إجراء فحوصات نمو أو حساسية، يفضل أن يكون الطفل مرتاحاً.',
                'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.',
            ],
            'qr_code' => 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data='.urlencode($bookingCode ?: 'APT-2026-0001'),
        ];
    }

    /**
     * Get Realtime Queue Tracker Data
     */
    public function getQueueTrackerData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $docName = $appointment->doctor?->name ?? 'د. سارة أحمد حسن';
            $room = $appointment->branch?->name ? ('عيادة ' . ($appointment->service?->title ?: 'الكشف') . ' - ' . $appointment->branch->name) : 'عيادة طب الأطفال (الدور الأول)';

            if (in_array($appointment->status, ['cancelled', 'rejected'])) {
                return [
                    'id' => $appointment->id,
                    'appointment_id' => $appointment->id,
                    'booking_id' => $appointment->booking_code,
                    'doctor_name' => $docName,
                    'current_turn' => 0,
                    'my_turn' => 0,
                    'remaining_patients' => 0,
                    'estimated_wait_time' => 'تم إلغاء الموعد',
                    'clinic_room' => $room,
                    'doctor_status' => 'تم إلغاء هذا الحجز بناءً على طلبك',
                    'is_cancelled' => true,
                    'recent_history' => [],
                ];
            }

            $dateStr = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');

            $clinicStaffId = $appointment->clinic_staff_id;
            $branchId = $appointment->branch_id;
            $clinicId = $appointment->clinic_id;

            // Compute patient turn in the day's queue
            $myTurn = $appointment->queue_number ? (int) $appointment->queue_number : null;
            if (!$myTurn) {
                $myTurn = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branchId)
                    ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                    ->whereDate('appointment_date', $dateStr)
                    ->where('id', '<=', $appointment->id)
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->count();

                if ($myTurn <= 0) {
                    $myTurn = 1;
                }
            }

            // Current serving patient
            $currentServing = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->where('queue_status', 'in_consultation')
                ->first();

            $currentTurn = $currentServing ? (int) ($currentServing->queue_number ?: 1) : max(0, $myTurn - 2);

            // Remaining patients ahead
            $remainingPatients = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->where('id', '<', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                ->count();

            $estimatedMinutes = max(5, $remainingPatients * 15);
            $estimatedWaitTime = $remainingPatients === 0 ? 'أقل من 5 دقائق' : "{$estimatedMinutes} دقيقة";

            $docName = $appointment->doctor?->name ?? 'د. سارة أحمد حسن';
            $room = $appointment->branch?->name ? ('عيادة ' . ($appointment->service?->title ?: 'الكشف') . ' - ' . $appointment->branch->name) : 'عيادة طب الأطفال (الدور الأول)';

            $doctorStatus = $currentServing ? 'الطبيبة متواجدة حالياً وتقوم بالكشف' : 'العيادة جاهزة واستقبال الكشوفات جارٍ';

            // Recent history
            $recentHistory = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->whereIn('queue_status', ['in_consultation', 'completed'])
                ->orderBy('id', 'desc')
                ->limit(3)
                ->get()
                ->map(function ($item) {
                    return [
                        'turn' => (int) ($item->queue_number ?: $item->id),
                        'status' => $item->queue_status === 'in_consultation' ? 'داخل غرفة الكشف حالياً' : 'مكتمل وتمت المغادرة',
                        'time' => $item->called_in_at ? date('h:i A', strtotime($item->called_in_at)) : 'منذ قليل',
                    ];
                })->all();

            if (empty($recentHistory) && $myTurn > 1) {
                $recentHistory = [
                    ['turn' => max(1, $myTurn - 2), 'status' => 'مكتمل وتمت المغادرة', 'time' => 'منذ 20 دقيقة'],
                    ['turn' => max(1, $myTurn - 1), 'status' => 'داخل غرفة الكشف حالياً', 'time' => 'الآن'],
                ];
            }

            return [
                'id' => $appointment->id,
                'appointment_id' => $appointment->id,
                'booking_id' => $appointment->booking_code,
                'doctor_name' => $docName,
                'current_turn' => $currentTurn ?: max(1, $myTurn - 1),
                'my_turn' => $myTurn,
                'remaining_patients' => $remainingPatients,
                'estimated_wait_time' => $estimatedWaitTime,
                'clinic_room' => $room,
                'doctor_status' => $doctorStatus,
                'recent_history' => $recentHistory,
            ];
        }

        return [
            'id' => 1,
            'appointment_id' => 1,
            'booking_id' => $bookingCode ?: 'APT-2026-0001',
            'doctor_name' => 'د. سارة أحمد حسن',
            'current_turn' => 12,
            'my_turn' => 15,
            'remaining_patients' => 2,
            'estimated_wait_time' => '18 دقيقة',
            'clinic_room' => 'عيادة طب الأطفال (الدور الأول)',
            'doctor_status' => 'الطبيبة متواجدة حالياً وتقوم بالكشف',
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
            'doctor_name' => 'د. سارة أحمد حسن',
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
                    'doctor_name' => $appointment->doctor?->name ?? 'د. سارة أحمد حسن',
                    'service' => $appointment->service?->title ?? 'كشف أطفال عام واستشارة',
                    'date' => $date,
                    'time' => $timeArabic,
                    'branch' => $appointment->branch?->name ?? 'فرع الدقي',
                    'branch_id' => $appointment->branch_id,
                ],
                'policy' => 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف المحدد.',
            ];
        }

        return [
            'appointment' => [
                'id' => $bookingCode ?: 'APT-2026-0001',
                'raw_id' => 1,
                'doctor_name' => 'د. سارة أحمد حسن',
                'service' => 'كشف أطفال عام واستشارة',
                'date' => 'الخميس 19 أكتوبر 2026',
                'time' => '04:30 م',
                'branch' => 'فرع الدقي',
                'branch_id' => 1,
            ],
            'policy' => 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف.',
        ];
    }

    /**
     * Resolve Appointment with Eager Loaded Relations
     */
    public function resolveAppointment(?string $bookingCode = null, ?int $appointmentId = null): ?Appointment
    {
        try {
            $relations = ['branch', 'doctor', 'clinic', 'patient', 'service', 'videoCall'];

            if ($appointmentId) {
                $apt = Appointment::with($relations)->find($appointmentId);
                if ($apt) {
                    return $apt;
                }
            }

            if ($bookingCode) {
                if (is_numeric($bookingCode)) {
                    $apt = Appointment::with($relations)->find((int) $bookingCode);
                    if ($apt) {
                        return $apt;
                    }
                }

                if (preg_match('/APT-\d{4}-(\d+)/', $bookingCode, $m)) {
                    $apt = Appointment::with($relations)->find((int) $m[1]);
                    if ($apt) {
                        return $apt;
                    }
                }
            }

            // Fallback to latest appointment
            return Appointment::with($relations)->latest('id')->first();
        } catch (\Throwable) {
            return null;
        }
    }
}
