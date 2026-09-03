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
                    'color' => 'bg-clinic-primary-soft text-clinic-primary',
                ],
                [
                    'title' => 'زمالة الكلية الأمريكية لأمراض القلب (FACC)',
                    'institution' => 'American College of Cardiology - الولايات المتحدة',
                    'year' => '2016',
                    'icon' => 'workspace_premium',
                    'color' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                ],
                [
                    'title' => 'عضو الجمعية الأوروبية لطب وجراحة القلب (ESC)',
                    'institution' => 'European Society of Cardiology - فرنسا',
                    'year' => '2018',
                    'icon' => 'verified',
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
            'stories' => [
                [
                    'id' => 1,
                    'title' => 'أهم 5 علامات لسلامة عضلة القلب وضغط الدم',
                    'duration' => '02:45',
                    'thumbnail' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=400&auto=format&fit=crop&q=80',
                    'category' => 'نصائح طبية',
                    'views' => '4.8K',
                    'likes' => '1.2K',
                ],
                [
                    'id' => 2,
                    'title' => 'كيف تتعامل مع آلام الصدر المفاجئة وخفقان القلب؟',
                    'duration' => '03:15',
                    'thumbnail' => 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=400&auto=format&fit=crop&q=80',
                    'category' => 'إرشادات طوارئ',
                    'views' => '9.3K',
                    'likes' => '3.1K',
                ],
                [
                    'id' => 3,
                    'title' => 'شرح تفصيلي: متى تحتاج لعمل قسطرة قلبية تشخيصية؟',
                    'duration' => '04:10',
                    'thumbnail' => 'https://images.unsplash.com/photo-1532938911079-1b06ac7ceec7?w=400&auto=format&fit=crop&q=80',
                    'category' => 'إجراءات علاجية',
                    'views' => '6.7K',
                    'likes' => '2.4K',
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
    public function getBookingPaymentData(): array
    {
        return [
            'appointment' => [
                'doctor_name' => 'د. أحمد خليل',
                'service' => 'كشف استشاري قلب وأوعية دموية',
                'date' => 'الخميس 19 أكتوبر 2026',
                'time' => '04:30 م',
                'branch' => 'الفرع الرئيسي - المعادي',
            ],
            'pricing' => [
                'consultation_fee' => 450,
                'discount' => 50,
                'vat' => 0,
                'total' => 400,
            ],
            'payment_methods' => [
                ['id' => 'card', 'title' => 'بطاقة بنكية (فيزا / ماستركارد / ميزة)', 'icon' => 'credit_card', 'badge' => 'سريع وآمن'],
                ['id' => 'wallet', 'title' => 'محافظ إلكترونية (فودافون كاش / إنستاباي)', 'icon' => 'account_balance_wallet', 'badge' => 'لحظي'],
                ['id' => 'clinic', 'title' => 'الدفع عند الوصول في مقر العيادة (كاش أو POS)', 'icon' => 'payments', 'badge' => 'بدون دفع مسبق'],
            ],
        ];
    }

    /**
     * Get Booking Success Data
     */
    public function getBookingSuccessData(?string $bookingCode = null, ?int $appointmentId = null): array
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
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'doctor_name' => $appointment->doctor?->name ?? 'د. الطبيب المعالج',
                'doctor_specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                'service' => 'كشف عيادة واستشارة أولى',
                'date' => $date,
                'raw_date' => $date,
                'raw_time' => $appointment->start_time,
                'time' => $timeArabic,
                'branch' => ($appointment->branch?->name ?? 'فرع العيادة') . ' - ' . ($appointment->branch?->address ?? ''),
                'branch_name' => $appointment->branch?->name ?? 'فرع العيادة',
                'branch_address' => $appointment->branch?->address ?? 'مقر العيادة الرئيسي',
                'amount_paid' => '450 ج.م',
                'payment_method' => 'الدفع عند الوصول في مقر العيادة',
                'qr_code_sample' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($code),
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
            'payment_method' => 'بطاقة ائتمانية (مدفوع أونلاين)',
            'qr_code_sample' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($bookingCode ?: 'APT-2026-908'),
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
                'branch' => ($appointment->branch?->name ?? 'فرع العيادة') . ' (' . ($appointment->branch?->address ?? '') . ')',
                'branch_name' => $appointment->branch?->name ?? 'فرع العيادة',
                'branch_address' => $appointment->branch?->address ?? 'شارع رئيسي',
                'branch_phone' => $appointment->branch?->phone ?? '19XXX',
                'map_url' => 'https://maps.google.com/?q=' . urlencode(($appointment->branch?->name ?? '') . ' ' . ($appointment->branch?->address ?? '')),
                'service' => 'كشف عيادة واستشارة أولى',
                'fee' => '450 ج.م',
                'paid_status' => 'الدفع عند الوصول في مقر العيادة',
                'notes' => $appointment->notes ?? 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار أي تحاليل أو فحوصات سابقة.',
                'instructions' => [
                    'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس العلامات الحيوية.',
                    'إحضار كافة الفحوصات والتحاليل والأشعة السابقة أو قائمة الأدوية الحالية.',
                    'في حال إجراء موجات صوتية أو رسم قلب، يفضل ارتداء ملابس مريحة.',
                    'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.'
                ],
                'qr_code' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($code),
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
            'map_url' => 'https://maps.google.com/?q=' . urlencode('شارع النصر المعادي القاهرة'),
            'service' => 'كشف استشاري قلب وقسطرة',
            'fee' => '450 ج.م',
            'paid_status' => 'مدفوع إلكترونياً (Visa ****4012)',
            'notes' => 'يرجى الحضور قبل الموعد بـ 15 دقيقة وإحضار أي تحاليل أو أشعة سابقة.',
            'instructions' => [
                'الحضور قبل الموعد بـ 15 دقيقة لتسجيل الدخول وقياس العلامات الحيوية.',
                'إحضار كافة الفحوصات والتحاليل والأشعة السابقة أو قائمة الأدوية الحالية.',
                'في حال إجراء موجات صوتية أو رسم قلب، يفضل ارتداء ملابس مريحة.',
                'يتاح إلغاء أو تعديل الموعد مجاناً حتى ساعتين قبل الموعد المحدد.'
            ],
            'qr_code' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($bookingCode ?: 'APT-2026-908'),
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
        if ($appointmentId) {
            return Appointment::with(['branch', 'doctor', 'clinic', 'patient'])->find($appointmentId);
        }

        if ($bookingCode) {
            $appointment = Appointment::with(['branch', 'doctor', 'clinic', 'patient'])
                ->where('booking_code', $bookingCode)
                ->first();

            if ($appointment) {
                return $appointment;
            }

            if (preg_match('/APT-\d{4}-(\d+)/', $bookingCode, $m)) {
                return Appointment::with(['branch', 'doctor', 'clinic', 'patient'])->find((int)$m[1]);
            }
        }

        return null;
    }
}
