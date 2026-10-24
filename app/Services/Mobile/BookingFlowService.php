<?php

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\ClinicStaff;
use App\Models\Patient;

class BookingFlowService
{
    /**
     * Get Doctor Certificates, Awards & Qualifications Data
     */
    public function getDoctorCertificatesData(): array
    {
        $doctor = \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();
        $doctorName = $doctor?->name ?? 'د. سارة أحمد حسن';
        $doctorTitle = $doctor?->title ?? 'استشاري أول طب الأطفال وحديثي الولادة';
        $avatar = $doctor?->avatar ?? '/images/doctors/dr_sara_portrait.png';
        $expYears = $doctor?->experience_years ?? 16;

        return [
            'doctor_name' => $doctorName,
            'doctor_title' => $doctorTitle,
            'avatar' => $avatar,
            'stats' => [
                ['value' => "+{$expYears}", 'label' => 'عاماً من الخبرة'],
                ['value' => '+15K', 'label' => 'طفلاً معافى'],
                ['value' => '100%', 'label' => 'اعتماد دولي'],
            ],
            'degrees' => [
                [
                    'title' => 'دكتوراه طب الأطفال والمبتسرين',
                    'institution' => 'كلية الطب - جامعة القاهرة (قصر العيني)',
                    'year' => '2014',
                    'icon' => 'school',
                    'color' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                ],
                [
                    'title' => 'الزمالة البريطانية لطب الأطفال وصحة الطفل (MRCPCH)',
                    'institution' => 'الكلية الملكية لطب الأطفال - لندن، المملكة المتحدة',
                    'year' => '2017',
                    'icon' => 'military_tech',
                    'color' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                ],
                [
                    'title' => 'عضو الجمعية الأوروبية لطب حديثي الولادة (ESPR)',
                    'institution' => 'European Society for Paediatric Research - سويسرا',
                    'year' => '2019',
                    'icon' => 'verified_user',
                    'color' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                ],
                [
                    'title' => 'دبلوم متقدم في تغذية الرضع وحساسية الصدر',
                    'institution' => 'المعهد الطبي المتخصص - لندن',
                    'year' => '2021',
                    'icon' => 'child_care',
                    'color' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                ],
            ],
            'awards' => [
                [
                    'title' => 'جائزة التميز الإكلينيكي في رعاية الخدج والمبتسرين',
                    'giver' => 'الجمعية المصرية لطب الأطفال',
                    'year' => '2023',
                ],
                [
                    'title' => 'درع الريادة الطبية في مكافحة حساسية الصدر لدى الأطفال',
                    'giver' => 'المؤتمر السنوي لطب الأطفال وحديثي الولادة',
                    'year' => '2025',
                ],
            ],
        ];
    }

    /**
     * Get Doctor Stories & Video Tips
     */
    public function getDoctorStoriesData(): array
    {
        $doctor = \App\Models\ClinicStaff::where('staff_type', 'doctor')->first();
        $doctorName = $doctor?->name ?? 'د. سارة أحمد حسن';
        $doctorTitle = $doctor?->title ?? 'استشاري أول طب الأطفال وحديثي الولادة';
        $avatar = $doctor?->avatar ?? '/images/doctors/dr_sara_portrait.png';

        return [
            'doctor_name' => $doctorName,
            'doctor_title' => $doctorTitle,
            'doctor_avatar' => $avatar,
            'stats' => [
                ['label' => 'فيديوهات توعوية', 'value' => '24+'],
                ['label' => 'مشاهدة إجمالية', 'value' => '65.4K'],
                ['label' => 'محتوى معتمد', 'value' => '100%'],
            ],
            'reels' => [
                [
                    'id' => 1,
                    'title' => 'نصيحة اليوم',
                    'icon' => 'child_care',
                    'color' => 'from-rose-500 via-pink-500 to-amber-400',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=300&auto=format&fit=crop&q=80',
                    'duration' => '0:45',
                    'views' => '2.4K',
                    'category' => 'نصائح طبية',
                ],
                [
                    'id' => 2,
                    'title' => 'حرارة الرضيع',
                    'icon' => 'device_thermostat',
                    'color' => 'from-blue-500 via-indigo-500 to-cyan-400',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=300&auto=format&fit=crop&q=80',
                    'duration' => '0:58',
                    'views' => '4.2K',
                    'category' => 'إرشادات طوارئ',
                ],
                [
                    'id' => 3,
                    'title' => 'جلسات الاستنشاق',
                    'icon' => 'pulmonology',
                    'color' => 'from-purple-500 via-fuchsia-500 to-pink-500',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1551076805-e1869033e561?w=300&auto=format&fit=crop&q=80',
                    'duration' => '1:12',
                    'views' => '3.9K',
                    'category' => 'إجراءات علاجية',
                ],
                [
                    'id' => 4,
                    'title' => 'فطام الطفل',
                    'icon' => 'restaurant',
                    'color' => 'from-emerald-500 via-teal-500 to-cyan-400',
                    'seen' => false,
                    'image' => 'https://images.unsplash.com/photo-1579684385127-1ef15d508118?w=300&auto=format&fit=crop&q=80',
                    'duration' => '1:30',
                    'views' => '5.1K',
                    'category' => 'وقاية وتغذية',
                ],
                [
                    'id' => 5,
                    'title' => 'سؤال وجواب',
                    'icon' => 'quiz',
                    'color' => 'from-amber-500 via-orange-500 to-rose-400',
                    'seen' => true,
                    'image' => 'https://images.unsplash.com/photo-1532938911079-1b06ac7ceec7?w=300&auto=format&fit=crop&q=80',
                    'duration' => '0:50',
                    'views' => '6.8K',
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
                    'title' => 'أهم 5 علامات لسلامة نمو الطفل ومتابعة منحنيات الوزن والطول',
                    'synopsis' => 'دليل عملي للأمهات لفهم تطور المهارات الحركية والإدراكية ومتابعة جدول أوزان الأطفال المعتمدة.',
                    'duration' => '02:45',
                    'thumbnail' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&auto=format&fit=crop&q=80',
                    'category' => 'نصائح طبية',
                    'category_slug' => 'tips',
                    'views' => '5.8K',
                    'likes' => '1.8K',
                    'likes_count' => 1840,
                    'time_ago' => 'منذ يومين',
                    'badge' => 'الأكثر مشاهدة 🔥',
                    'tags' => ['صحة_الأطفال', 'منحنيات_النمو', 'حديثي_الولادة'],
                ],
                [
                    'id' => 2,
                    'title' => 'كيف تتعاملين مع ارتفاع الحرارة المفاجئ والتشنج الحراري؟',
                    'synopsis' => 'خطوات الإسعاف الأولي العاجل في المنزل وطريقة الكمادات الصحيحة وجرعات خافض الحرارة حسب وزن الطفل.',
                    'duration' => '03:15',
                    'thumbnail' => 'https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=600&auto=format&fit=crop&q=80',
                    'category' => 'إرشادات طوارئ',
                    'category_slug' => 'emergency',
                    'views' => '11.4K',
                    'likes' => '4.2K',
                    'likes_count' => 4210,
                    'time_ago' => 'منذ 3 أيام',
                    'badge' => 'إرشادات عاجلة ⚠️',
                    'tags' => ['طوارئ', 'حرارة_الأطفال', 'التشنج_الحراري'],
                ],
                [
                    'id' => 3,
                    'title' => 'شرح تفصيلي ومبسط: متى يحتاج الطفل جلسة استنشاق (نيبولايزر)؟',
                    'synopsis' => 'الفرق بين نزلات البرد العادية والتهاب الشعب الهوائية، وكيفية استخدام جهاز الاستنشاق بأمان في البيت.',
                    'duration' => '04:10',
                    'thumbnail' => 'https://images.unsplash.com/photo-1551076805-e1869033e561?w=600&auto=format&fit=crop&q=80',
                    'category' => 'إجراءات علاجية',
                    'category_slug' => 'procedures',
                    'views' => '8.2K',
                    'likes' => '3.1K',
                    'likes_count' => 3120,
                    'time_ago' => 'منذ أسبوع',
                    'badge' => 'فيديو توضيحي 🩺',
                    'tags' => ['حساسية_الصدر', 'النيبولايزر', 'صحة_الطفل'],
                ],
                [
                    'id' => 4,
                    'title' => 'الدليل الغذائي المتكامل لتقوية مناعة الأطفال والوقاية من نزلات البرد',
                    'synopsis' => 'أفضل الأطعمة الطبيعية الغنية بالزنك وفيتامين سي لدعم الجهاز المناعي في فترات تغيير الفصول والمدارس.',
                    'duration' => '03:40',
                    'thumbnail' => 'https://images.unsplash.com/photo-1498837167922-ddd27525d352?w=600&auto=format&fit=crop&q=80',
                    'category' => 'وقاية وتغذية',
                    'category_slug' => 'prevention',
                    'views' => '7.5K',
                    'likes' => '2.8K',
                    'likes_count' => 2830,
                    'time_ago' => 'منذ أسبوعين',
                    'badge' => 'نصيحة غذائية 🥗',
                    'tags' => ['تغذية_الأطفال', 'المناعة', 'فيتامينات'],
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
            'fee' => '800 ج.م',
            'duration' => '40 - 50 دقيقة',
            'includes' => [
                'كشف إكلينيكي كامل من الطبيب الاستشاري بالمنزل للطفل',
                'فحص الصدر بالسماعة وقياس نسبة الأكسجين والحرارة والوزن',
                'جلسة استنشاق موسعة للشعب الهوائية متنقلة عند اللزوم',
                'كتابة الروشتة العلاجية وإرشادات التغذية والمتابعة للأم',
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

        if (! $appointment) {
            return [
                'appointment_id' => null,
                'booking_code' => null,
                'appointment' => [
                    'doctor_name' => 'لا يوجد موعد محدد',
                    'service' => 'لا توجد خدمة محددة',
                    'date' => 'غير محدد',
                    'time' => '--',
                    'branch' => 'غير محدد',
                ],
                'pricing' => [
                    'consultation_fee' => 0,
                    'discount' => 0,
                    'vat' => 0,
                    'total' => 0,
                ],
                'payment_methods' => [],
            ];
        }

        // Resolve real Clinic, Doctor, Service and Branch dynamically from DB
        $clinic = $appointment?->clinic
            ?? ($clinicId ? \App\Models\Clinic::whereKey($clinicId)->where('status', 'active')->first() : null);

        $activeClinicId = $clinic?->id;

        $doctor = $appointment?->doctor
            ?? ($activeClinicId ? ClinicStaff::where('clinic_id', $activeClinicId)->where('staff_type', 'doctor')->first() : null);

        $service = $appointment?->service
            ?? ($activeClinicId ? \App\Models\Service::where('clinic_id', $activeClinicId)->where('is_active', true)->first() : null);

        $branch = $appointment?->branch
            ?? ($activeClinicId ? \App\Models\Branch::where('clinic_id', $activeClinicId)->where('status', 'active')->first() : null);

        $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
        $paymentMethods = ($clinic && $doctor)
            ? $paymentManager->getAvailablePaymentMethods($clinic, $doctor)
            : ($clinic ? $paymentManager->getAvailablePaymentMethods($clinic) : []);

        $fee = (float) ($appointment->service?->price ?? $service?->price ?? 0);
        $discount = 0;
        $total = $fee;

        if ($appointment) {
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '--';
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

        return [];
    }

    /**
     * Get Booking Success Data
     */
    public function getBookingSuccessData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        $methodKey = $appointment?->payment_method ?? 'cash';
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
            if (in_array($appointment->payment_status, ['paid', 'partial_paid'], true)) {
                $resolvedMethodLabel = match ($methodKey) {
                    'paymob_card', 'card', 'online_paymob' => 'مدفوع إلكترونياً (بطاقة بنكية)',
                    'paymob_wallet', 'wallet' => 'مدفوع بالمحفظة الإلكترونية',
                    default => 'تم السداد',
                };
            } elseif (in_array($methodKey, ['paymob_card', 'card', 'online_paymob', 'paymob_wallet', 'wallet'], true)) {
                $resolvedMethodLabel = 'في انتظار تأكيد الدفع الإلكتروني';
            } else {
                $resolvedMethodLabel = 'الدفع عند الوصول (كاش)';
            }
            $code = $appointment->booking_code;
            $date = is_string($appointment->appointment_date)
                ? $appointment->appointment_date
                : $appointment->appointment_date->format('Y-m-d');
            $time = date('h:i A', strtotime($appointment->start_time));
            $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

            $docName = $appointment->doctor?->name ?? 'طبيب العيادة';
            $docSpecialty = $appointment->doctor?->title ?: ($appointment->doctor?->specialty ?: 'التخصص الطبي');
            $serviceTitle = $appointment->service?->title ?? $appointment->service?->name ?? 'الخدمة الطبية';
            $branchName = $appointment->branch?->name ?? 'غير محدد';
            $branchAddress = $appointment->branch?->address;
            $branchDisplay = $branchName.' - '.$branchAddress;
            $feeFormatted = $appointment->paid_amount ? number_format((float) $appointment->paid_amount, 0).' ج.م' : ($appointment->service?->price ? number_format((float) $appointment->service->price, 0).' ج.م' : 'غير متاح');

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
                'qr_code_sample' => $this->localQrCode($code),
            ];
        }

        return [
            'appointment_id' => null,
            'booking_id' => $bookingCode,
            'doctor_name' => 'طبيب العيادة',
            'doctor_specialty' => 'التخصص الطبي',
            'service' => 'الخدمة الطبية',
            'date' => 'غير محدد',
            'raw_date' => null,
            'raw_time' => null,
            'time' => '--',
            'branch' => 'غير محدد',
            'branch_name' => 'غير محدد',
            'branch_address' => null,
            'amount_paid' => 'غير متاح',
            'payment_method' => $resolvedMethodLabel,
            'qr_code_sample' => null,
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

            $docAvatar = $appointment->doctor?->avatar_url;
            $docName = $appointment->doctor?->name ?? 'طبيب العيادة';
            $docSpecialty = $appointment->doctor?->title ?: ($appointment->doctor?->specialty ?: 'التخصص الطبي');
            $serviceTitle = $appointment->service?->title ?? $appointment->service?->name ?? 'الخدمة الطبية';
            $branchName = $appointment->branch?->name ?? 'غير محدد';
            $branchAddress = $appointment->branch?->address;
            $branchPhone = $appointment->branch?->phone;
            $feeFormatted = $appointment->paid_amount ? number_format((float) $appointment->paid_amount, 0).' ج.م' : ($appointment->service?->price ? number_format((float) $appointment->service->price, 0).' ج.م' : 'غير متاح');

            return [
                'id' => $appointment->id,
                'appointment_id' => $appointment->id,
                'booking_id' => $code,
                'status' => $statusLabels[$statusKey] ?? 'مؤكد ومعتمد',
                'status_key' => $statusKey,
                'doctor_name' => $docName,
                'doctor_specialty' => $docSpecialty,
                'avatar' => $docAvatar,
                'patient_name' => $appointment->patient?->name,
                'patient_phone' => $appointment->patient?->phone,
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
                'qr_code' => $this->localQrCode($code),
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
            'id' => null,
            'appointment_id' => null,
            'booking_id' => $bookingCode,
            'status' => 'لا يوجد موعد محدد',
            'status_key' => 'unknown',
            'doctor_name' => 'طبيب العيادة',
            'doctor_specialty' => 'التخصص الطبي',
            'avatar' => null,
            'patient_name' => null,
            'patient_phone' => null,
            'date' => 'غير محدد',
            'raw_date' => null,
            'raw_time' => null,
            'time' => '--',
            'branch' => 'غير محدد',
            'branch_name' => 'غير محدد',
            'branch_address' => null,
            'branch_phone' => null,
            'map_url' => null,
            'service' => 'الخدمة الطبية',
            'fee' => 'غير متاح',
            'paid_status' => 'لا توجد عملية دفع مؤكدة',
            'notes' => null,
            'instructions' => [],
            'qr_code' => null,
        ];
    }

    /**
     * Get Realtime Queue Tracker Data
     */
    public function getQueueTrackerData(?string $bookingCode = null, ?int $appointmentId = null): array
    {
        $appointment = $this->resolveAppointment($bookingCode, $appointmentId);

        if ($appointment) {
            $docName = $appointment->doctor?->name ?? 'طبيب العيادة';
            $room = $appointment->branch?->name
                ? ('عيادة '.($appointment->service?->title ?: 'الكشف').' - '.$appointment->branch->name)
                : 'غير محدد';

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
            if (! $myTurn) {
                $myTurn = Appointment::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branchId)
                    ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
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
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->where('queue_status', 'in_consultation')
                ->first();

            $currentTurn = $currentServing ? (int) ($currentServing->queue_number ?: 1) : max(0, $myTurn - 2);

            // Remaining patients ahead
            $remainingPatients = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereDate('appointment_date', $dateStr)
                ->where('id', '<', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'rejected', 'completed', 'no_show'])
                ->count();

            $estimatedMinutes = max(5, $remainingPatients * 15);
            $estimatedWaitTime = $remainingPatients === 0 ? 'أقل من 5 دقائق' : "{$estimatedMinutes} دقيقة";

            $docName = $appointment->doctor?->name ?? 'طبيب العيادة';
            $room = $appointment->branch?->name
                ? ('عيادة '.($appointment->service?->title ?: 'الكشف').' - '.$appointment->branch->name)
                : 'غير محدد';

            $doctorStatus = $currentServing ? 'الطبيب متواجد حالياً ويقوم بالكشف' : 'لا توجد حالة مباشرة متاحة حالياً';

            // Recent history
            $recentHistory = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinicId)
                ->where('branch_id', $branchId)
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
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
            'id' => null,
            'appointment_id' => null,
            'booking_id' => $bookingCode,
            'doctor_name' => 'غير محدد',
            'current_turn' => 0,
            'my_turn' => 0,
            'remaining_patients' => 0,
            'estimated_wait_time' => 'لا يوجد موعد مرتبط بهذا الحساب',
            'clinic_room' => 'غير محدد',
            'doctor_status' => 'سجّل الدخول لعرض حالة الموعد والطابور',
            'recent_history' => [],
        ];
    }

    /**
     * Get Smart Waitlist Data
     */
    public function getWaitlistData(): array
    {
        return [
            'doctor_name' => 'غير محدد',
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
                    'doctor_name' => $appointment->doctor?->name ?? 'طبيب العيادة',
                    'service' => $appointment->service?->title ?? $appointment->service?->name ?? 'الخدمة الطبية',
                    'date' => $date,
                    'time' => $timeArabic,
                    'branch' => $appointment->branch?->name ?? 'غير محدد',
                    'branch_id' => $appointment->branch_id,
                ],
                'policy' => 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف المحدد.',
            ];
        }

        return [
            'appointment' => [
                'id' => $bookingCode,
                'raw_id' => null,
                'doctor_name' => 'طبيب العيادة',
                'service' => 'الخدمة الطبية',
                'date' => 'غير محدد',
                'time' => '--',
                'branch' => 'غير محدد',
                'branch_id' => null,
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
            $actor = $this->authenticatedActor();

            // Appointment pages are not public lookup endpoints. Without an authenticated
            // patient/staff actor, never resolve a real appointment from a guessable ID/code.
            if (! $actor) {
                return null;
            }

            if ($appointmentId) {
                $apt = Appointment::with($relations)->find($appointmentId);
                if ($apt && $this->canViewAppointment($apt, $actor)) {
                    return $apt;
                }
            }

            if ($bookingCode) {
                if (is_numeric($bookingCode)) {
                    $apt = Appointment::with($relations)->find((int) $bookingCode);
                    if ($apt && $this->canViewAppointment($apt, $actor)) {
                        return $apt;
                    }
                }

                if (preg_match('/APT-\d{4}-(\d+)/', $bookingCode, $m)) {
                    $apt = Appointment::with($relations)->find((int) $m[1]);
                    if ($apt && $this->canViewAppointment($apt, $actor)) {
                        return $apt;
                    }
                }
            }

            if ($actor instanceof Patient) {
                return Appointment::with($relations)
                    ->whereIn('patient_id', $this->patientIds($actor))
                    ->latest('id')
                    ->first();
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function authenticatedActor(): mixed
    {
        return auth('patient')->user() ?? auth('staff')->user() ?? request()->user();
    }

    private function canViewAppointment(Appointment $appointment, mixed $actor): bool
    {
        if ($actor instanceof ClinicStaff) {
            return (int) $appointment->clinic_id === (int) $actor->clinic_id;
        }

        if ($actor instanceof Patient) {
            return in_array((int) $appointment->patient_id, $this->patientIds($actor), true);
        }

        return false;
    }

    /** @return array<int, int> */
    private function patientIds(Patient $patient): array
    {
        $ids = [(int) $patient->id];
        if ($patient->global_profile_id) {
            $linked = Patient::withoutGlobalScopes()
                ->where('global_profile_id', $patient->global_profile_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_unique(array_merge($ids, $linked));
        }

        return $ids;
    }

    private function localQrCode(?string $bookingCode): ?string
    {
        if (! $bookingCode) {
            return null;
        }

        try {
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(250)
                ->generate($bookingCode);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (\Throwable) {
            return null;
        }
    }
}
