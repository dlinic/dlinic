<?php

namespace App\Services\Mobile;

class AppointmentsService
{
    /**
     * Get patient's comprehensive appointments & consultations lifecycle data
     */
    public function getAppointmentsData(): array
    {
        $user = auth('patient')->user() ?? request()->user();
        if ($user instanceof \App\Models\Patient) {
            $appointmentService = app(\App\Services\Booking\AppointmentService::class);
            $realData = $appointmentService->getPatientAppointments($user);
            if ($realData['counts']['upcoming'] > 0 || $realData['counts']['past'] > 0 || $realData['counts']['cancelled'] > 0) {
                return $realData;
            }
        }

        return [
            'counts' => [
                'upcoming' => 3,
                'past' => 3,
                'cancelled' => 3
            ],
            'upcoming' => [
                [
                    'id' => 'APT-2026-904',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => 'الخميس 19 أكتوبر 2026',
                    'time' => '04:30 م',
                    'branch' => 'الفرع الرئيسي - المعادي (شارع النصر)',
                    'service' => 'كشف استشاري وموجات صوتية (Echo)',
                    'status' => 'مؤكد',
                    'status_key' => 'confirmed',
                    'queue_number' => null,
                    'cost' => '450 ج.م',
                    'badge_icon' => 'check_circle',
                    'badge_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20'
                ],
                [
                    'id' => 'APT-2026-908',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => 'اليوم - الثلاثاء 01 سبتمبر',
                    'time' => '02:15 م',
                    'branch' => 'الفرع الرئيسي - المعادي',
                    'service' => 'فحص ضغط الدم ورسم قلب سريع',
                    'status' => 'حاضر بالعيادة',
                    'status_key' => 'checked_in',
                    'queue_number' => 3,
                    'queue_note' => 'أنت في استراحة العيادة - دورك القادم: 3',
                    'cost' => '350 ج.م',
                    'badge_icon' => 'how_to_reg',
                    'badge_class' => 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/30'
                ],
                [
                    'id' => 'APT-2026-918',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => 'الأحد 22 أكتوبر 2026',
                    'time' => '10:00 ص',
                    'branch' => 'فرع التجمع الخامس - عيادة 204',
                    'service' => 'متابعة رسم قلب بالمجهود',
                    'status' => 'قيد المراجعة والتأكيد',
                    'status_key' => 'pending',
                    'queue_number' => null,
                    'cost' => '300 ج.م',
                    'badge_icon' => 'hourglass_top',
                    'badge_class' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20'
                ]
            ],
            'past' => [
                [
                    'id' => 'APT-2026-782',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => '15 سبتمبر 2026',
                    'time' => '06:00 م',
                    'branch' => 'الفرع الرئيسي - المعادي',
                    'service' => 'كشف دوري ومتابعة ضغط الدم',
                    'status' => 'مكتمل',
                    'status_key' => 'completed',
                    'diagnosis' => 'حالة مستقرة - تم صرف روشتة علاجية لشهر',
                    'prescription_id' => 'RX-2026-712',
                    'badge_icon' => 'task_alt',
                    'badge_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20'
                ],
                [
                    'id' => 'APT-2026-710',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => '28 أغسطس 2026',
                    'time' => '07:30 م',
                    'branch' => 'الفرع الرئيسي - المعادي',
                    'service' => 'إعادة كشف واستشارة طبية',
                    'status' => 'استشارة مجانية مكتملة',
                    'status_key' => 'follow_up',
                    'diagnosis' => 'مراجعة نتائج تحاليل إنزيمات القلب والدهون الثلاثية',
                    'prescription_id' => null,
                    'badge_icon' => 'autorenew',
                    'badge_class' => 'bg-teal-500/10 text-teal-600 dark:text-teal-400 border-teal-500/20'
                ],
                [
                    'id' => 'APT-2026-650',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => '10 أغسطس 2026',
                    'time' => '05:30 م',
                    'branch' => 'فرع المهندسين',
                    'service' => 'رسم قلب هولتر 24 ساعة',
                    'status' => 'مكتمل',
                    'status_key' => 'completed',
                    'diagnosis' => 'انتظام ضربات القلب بعد ضبط الجرعات',
                    'prescription_id' => null,
                    'badge_icon' => 'task_alt',
                    'badge_class' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20'
                ]
            ],
            'cancelled' => [
                [
                    'id' => 'APT-2026-880',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => '05 أكتوبر 2026',
                    'time' => '05:00 م',
                    'branch' => 'الفرع الرئيسي - المعادي',
                    'service' => 'كشف استشاري عيادة',
                    'status' => 'اعتذار من العيادة (ظرف طارئ)',
                    'status_key' => 'clinic_cancelled',
                    'cancel_reason' => 'اعتذر الطبيب لوجود عملية قسطرة قلبية عاجلة - يحق لك إعادة الجدولة مجاناً',
                    'can_instant_reschedule' => true,
                    'badge_icon' => 'event_busy',
                    'badge_class' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400 border-orange-500/20'
                ],
                [
                    'id' => 'APT-2026-302',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => '20 أبريل 2026',
                    'time' => '03:30 م',
                    'branch' => 'الفرع الرئيسي - المعادي',
                    'service' => 'كشف استشاري',
                    'status' => 'ملغي بواسطة المريض',
                    'status_key' => 'patient_cancelled',
                    'cancel_reason' => 'تم إلغاء الموعد بناءً على رغبة المريض لظروف السفر',
                    'can_instant_reschedule' => false,
                    'badge_icon' => 'cancel',
                    'badge_class' => 'bg-slate-500/10 text-slate-600 dark:text-slate-400 border-slate-500/20'
                ],
                [
                    'id' => 'APT-2026-190',
                    'doctor_name' => 'د. أحمد خليل',
                    'doctor_specialty' => 'استشاري القلب والأوعية الدموية',
                    'avatar' => 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80',
                    'date' => '12 مارس 2026',
                    'time' => '06:00 م',
                    'branch' => 'فرع التجمع الخامس',
                    'service' => 'فحص كفاءة القلب',
                    'status' => 'لم يتم الحضور (No-Show)',
                    'status_key' => 'no_show',
                    'cancel_reason' => 'انتهى وقت الموعد ولم يحضر المريض دون إشعار مسبق',
                    'can_instant_reschedule' => false,
                    'badge_icon' => 'person_off',
                    'badge_class' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20'
                ]
            ]
        ];
    }
}
