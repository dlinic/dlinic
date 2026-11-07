<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Schedule;
use App\Models\Service;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\DoctorAward;
use Modules\Clinic\Models\DoctorCertificate;
use Modules\Clinic\Models\Role;
use Modules\Clinic\Models\StoreFavorite;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreOrderItem;
use Modules\Clinic\Models\StoreProduct;
use Modules\Clinic\Models\StoreReview;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\PatientDependent;
use Modules\Patient\Models\Prescription;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\VideoCall\Services\VideoCallBookingService;

/**
 * Idempotent fixtures for the five mobile patient sections.
 * Run after tenant migrations with:
 * php artisan db:seed --class="Database\\Seeders\\MobileJourneyDemoSeeder"
 */
class MobileJourneyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MoSaberE2ESeeder::class);

        $clinic = Clinic::where('slug', 'elamal-pediatrics')->firstOrFail();
        $tenantManager = app(TenantManager::class);
        $tenantManager->switchDatabase($clinic->getDatabaseName());

        try {
            $requiredTables = ['clinic_staff', 'branches', 'services', 'schedules', 'appointments', 'patients', 'prescriptions', 'lab_reports', 'qa_categories', 'qa_questions', 'chat_conversations', 'chat_messages', 'video_calls', 'clinic_store_products', 'clinic_store_orders', 'medication_refill_requests', 'patient_dependents', 'mobile_patient_notifications'];
            $missing = array_values(array_filter($requiredTables, fn (string $table) => ! Schema::connection('tenant')->hasTable($table)));
            if ($missing) {
                throw new \RuntimeException('Tenant migrations are pending. Run `php artisan tenants:migrate --clinic='.$clinic->slug.'` before this seeder. Missing: '.implode(', ', $missing));
            }

            $patient = Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('phone', '01099248764')->firstOrFail();
            $doctor = $this->seedDoctors($clinic);
            $branches = Branch::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('status', 'active')->orderBy('id')->get();
            $services = Service::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('is_active', true)->orderBy('id')->get();

            if ($branches->isEmpty() || $services->isEmpty()) {
                throw new \RuntimeException('Demo clinic needs at least one active branch and service.');
            }

            $this->seedSchedules($clinic, $doctor, $branches);
            $this->seedPatientProfile($clinic, $patient);
            $this->seedMedicalRecords($clinic, $patient, $doctor);
            $this->seedAppointments($clinic, $patient, $doctor, $branches->first(), $services->first());
            $this->seedQa($clinic, $patient, $doctor);
            $this->seedChat($clinic, $patient, $doctor);
            $this->seedStore($clinic, $patient);
            $this->seedNotifications($clinic, $patient);
            $this->seedVideoSchedules($clinic, $doctor);

            $this->command?->info("Mobile journey demo data is ready for clinic '{$clinic->slug}' and patient '{$patient->phone}'.");
        } finally {
            $tenantManager->switchCentral();
        }
    }

    private function seedDoctors(Clinic $clinic): ClinicStaff
    {
        $role = Role::withoutGlobalScopes()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'name' => 'Demo Doctor'],
            ['is_default' => true]
        );

        $doctor = ClinicStaff::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'phone' => $clinic->doctor_phone ?: '01234567890'],
            [
                'role_id' => $role->id,
                'staff_type' => 'doctor',
                'name' => $clinic->doctor_name ?: 'د. سارة أحمد حسن',
                'title' => 'استشاري طب الأطفال وحديثي الولادة',
                'specialty' => 'طب الأطفال',
                'experience_years' => 16,
                'featured_certificate' => 'دكتوراه طب الأطفال - جامعة القاهرة',
                'bio' => 'ملف تعريفي تجريبي للعيادة. تُحدّث البيانات المهنية من لوحة الطبيب.',
                'avatar' => 'images/doctors/dr_sara_portrait.png',
                'email' => $clinic->doctor_email ?: 'sara.demo@example.test',
                'password' => Hash::make('demo-doctor-password'),
                'is_active' => true,
            ]
        );

        foreach ([
            ['name' => 'دكتوراه طب الأطفال ورعاية حديثي الولادة', 'institution' => 'كلية الطب - جامعة القاهرة', 'year' => 2012],
            ['name' => 'زمالة طب الأطفال وصحة الطفل', 'institution' => 'الكلية الملكية - لندن', 'year' => 2015],
        ] as $certificate) {
            DoctorCertificate::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'clinic_staff_id' => $doctor->id, 'name' => $certificate['name']],
                ['institution' => $certificate['institution'], 'year' => $certificate['year']]
            );
        }

        DoctorAward::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'clinic_staff_id' => $doctor->id, 'title' => 'جائزة التميز في رعاية الأطفال'],
            ['organization' => 'بيانات تعريفية تجريبية', 'year' => 2022]
        );

        return $doctor;
    }

    private function seedSchedules(Clinic $clinic, ClinicStaff $doctor, $branches): void
    {
        $days = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        foreach ($branches as $branch) {
            foreach ($days as $day) {
                Schedule::withoutGlobalScopes()->updateOrCreate(
                    ['clinic_id' => $clinic->id, 'branch_id' => $branch->id, 'clinic_staff_id' => $doctor->id, 'day_of_week' => $day],
                    ['start_time' => '10:00:00', 'end_time' => '18:00:00', 'slot_duration' => 30, 'capacity' => 20, 'is_active' => true]
                );
            }
        }

        ClinicAppointmentSetting::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id],
            ['is_time_slot_enabled' => true, 'booking_window_days' => 30, 'requires_approval' => false, 'payment_timeout_hours' => 10]
        );
    }

    private function seedPatientProfile(Clinic $clinic, Patient $patient): void
    {
        $notes = is_array($patient->notes) ? $patient->notes : [];
        $notes = array_merge([
            'blood_type' => 'O+',
            'allergies' => [['name' => 'حساسية موسمية', 'notes' => 'بيانات تجريبية قابلة للتعديل']],
            'chronic_diseases' => [['name' => 'لا توجد حالة مزمنة مسجلة', 'status' => 'بيانات ملف تجريبي']],
            'surgeries' => [],
            'family_history' => [],
            'care_instructions' => [['title' => 'تعليمات متابعة تجريبية', 'description' => 'هذه بيانات عرض للحساب التجريبي؛ راجع الطبيب لتعليماتك الطبية الفعلية.', 'category' => 'عام', 'date' => now()->toDateString()]],
            'blood_pressure_readings' => [[
                'systolic' => 118,
                'diastolic' => 76,
                'heart_rate' => 72,
                'context' => 'قراءة توضيحية للحساب التجريبي، وليست قياساً طبياً للمستخدم.',
                'created_at' => now()->subDays(2)->toIso8601String(),
            ]],
            'insurance' => ['provider' => 'ملف تجريبي', 'policy_number' => 'DEMO-001', 'status' => 'غير معتمدة للتغطية'],
            'referral' => ['total_points' => 0, 'cash_value' => '0', 'referral_code' => 'DEMO-MO', 'successful_referrals' => 0, 'rewards' => [], 'history' => []],
        ], $notes);

        // Keep sample data visibly marked and preserve any data the developer already entered.
        $notes['demo_data_notice'] = 'بيانات تجريبية — لا تستخدم لاتخاذ قرار طبي.';
        $patient->update([
            'notes' => $notes,
            'birth_date' => $patient->birth_date ?: '1995-05-15',
            'gender' => $patient->gender ?: 'male',
            'phone_verified_at' => $patient->phone_verified_at ?: now(),
        ]);

        PatientDependent::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'name' => 'ليلى محمد صابر'],
            ['relationship' => 'ابنة', 'age' => 5, 'blood_type' => 'غير معروف', 'medical_notes' => 'ملف تابع تجريبي.']
        );
    }

    private function seedMedicalRecords(Clinic $clinic, Patient $patient, ClinicStaff $doctor): Prescription
    {
        $reportPath = 'demo/mobile-journey-lab-report.txt';
        $prescriptionPath = 'demo/mobile-journey-prescription.txt';
        Storage::disk('public')->put($reportPath, "DEMO MEDICAL FILE\nبيانات تقرير مختبر تجريبي. لا يحتوي على نتيجة طبية تخص شخصاً حقيقياً.\n");
        Storage::disk('public')->put($prescriptionPath, "DEMO PRESCRIPTION\nروشتة تجريبية للتأكد من تنزيل الملفات. لا تستخدم للعلاج.\n");

        LabReport::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'title' => 'تقرير تحليل تجريبي'],
            ['doctor_id' => $doctor->id, 'lab_name' => 'معمل تجريبي', 'report_date' => now()->subDays(5)->toDateString(), 'status' => 'ملف تجريبي', 'file_path' => $reportPath, 'file_name' => 'demo-lab-report.txt', 'file_type' => 'txt', 'file_size' => Storage::disk('public')->size($reportPath), 'notes' => 'ملف توضيحي للاختبار فقط.']
        );

        $prescription = Prescription::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'title' => 'روشتة متابعة تجريبية'],
            ['doctor_id' => $doctor->id, 'prescription_date' => now()->subDays(3)->toDateString(), 'file_path' => $prescriptionPath, 'file_name' => 'demo-prescription.txt', 'file_type' => 'txt', 'file_size' => Storage::disk('public')->size($prescriptionPath), 'notes' => 'محتوى توضيحي غير صالح للاستخدام الطبي.', 'is_refillable' => true, 'refills_allowed' => 2, 'refills_used' => 0]
        );

        return $prescription;
    }

    private function seedAppointments(Clinic $clinic, Patient $patient, ClinicStaff $doctor, Branch $branch, Service $service): void
    {
        $yesterday = Carbon::yesterday()->toDateString();
        Appointment::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'appointment_date' => $yesterday, 'start_time' => '10:00:00', 'consultation_type' => 'in_clinic'],
            ['branch_id' => $branch->id, 'clinic_staff_id' => $doctor->id, 'service_id' => $service->id, 'end_time' => '10:30:00', 'status' => 'completed', 'payment_method' => 'cash', 'payment_status' => 'paid', 'paid_amount' => $service->price, 'notes' => 'موعد مكتمل تجريبي.']
        );

        $futureDate = Carbon::today()->addDays(2)->toDateString();
        $appointment = Appointment::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'appointment_date' => $futureDate, 'start_time' => '10:00:00', 'consultation_type' => 'in_clinic'],
            ['branch_id' => $branch->id, 'clinic_staff_id' => $doctor->id, 'service_id' => $service->id, 'end_time' => '10:30:00', 'status' => 'confirmed', 'payment_method' => 'cash', 'payment_status' => 'unpaid', 'paid_amount' => 0, 'notes' => 'موعد تجريبي قابل للإلغاء أو إعادة الجدولة.']
        );

        $videoAppointment = Appointment::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'appointment_date' => $futureDate, 'start_time' => '11:00:00', 'consultation_type' => 'video_call'],
            ['branch_id' => $branch->id, 'clinic_staff_id' => $doctor->id, 'service_id' => $service->id, 'end_time' => '11:30:00', 'status' => 'confirmed', 'payment_method' => 'cash', 'payment_status' => 'unpaid', 'paid_amount' => 0, 'notes' => 'موعد فيديو تجريبي.']
        );
        app(VideoCallBookingService::class)->createForAppointment($videoAppointment, 'patient', $patient->id);

        if (Schema::hasColumn('appointments', 'queue_number')) {
            $appointment->update(['queue_number' => 1, 'queue_status' => 'waiting']);
        }
    }

    private function seedQa(Clinic $clinic, Patient $patient, ClinicStaff $doctor): void
    {
        $categories = [];
        foreach ([
            ['slug' => 'child-health-demo', 'name' => 'صحة الطفل', 'icon' => 'child_care', 'sort_order' => 1],
            ['slug' => 'appointments-demo', 'name' => 'المواعيد والخدمات', 'icon' => 'event', 'sort_order' => 2],
            ['slug' => 'general-demo', 'name' => 'استفسارات عامة', 'icon' => 'help', 'sort_order' => 3],
        ] as $category) {
            $categories[$category['slug']] = QaCategory::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'slug' => $category['slug']],
                $category + ['is_active' => true]
            );
        }

        $faqs = [
            ['category' => 'child-health-demo', 'question' => 'كيف أضيف فرداً من الأسرة إلى ملفي التجريبي؟', 'answer' => 'افتح الملف الشخصي ثم أفراد الأسرة وأرسل بيانات التابع. تظهر البيانات بعد حفظها في حسابك.'],
            ['category' => 'appointments-demo', 'question' => 'كيف أعدّل موعداً قادماً؟', 'answer' => 'من شاشة مواعيدي افتح الموعد واختر وقتاً متاحاً جديداً. يرسل التعديل للعيادة ويحفظ على الموعد نفسه.'],
            ['category' => 'general-demo', 'question' => 'هل محتوى الحساب التجريبي يمثل سجلاً طبياً حقيقياً؟', 'answer' => 'لا، السجلات المعلّمة كتجريبية مخصصة لاختبار التطبيق ولا تُستخدم لاتخاذ قرار طبي.'],
        ];
        foreach ($faqs as $faq) {
            $category = $categories[$faq['category']];
            QaQuestion::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'question' => $faq['question']],
                ['category_id' => $category->id, 'doctor_id' => $doctor->id, 'patient_id' => null, 'details' => null, 'answer' => $faq['answer'], 'status' => 'answered', 'is_published' => true, 'is_anonymous' => true, 'published_at' => now(), 'views_count' => 0, 'likes_count' => 0, 'shares_count' => 0]
            );
        }
    }

    private function seedChat(Clinic $clinic, Patient $patient, ClinicStaff $doctor): void
    {
        $conversation = ChatConversation::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id],
            ['clinic_staff_id' => $doctor->id, 'last_message_at' => now()->subMinutes(4)]
        );
        ChatMessage::updateOrCreate(
            ['chat_conversation_id' => $conversation->id, 'sender_type' => 'staff', 'sender_id' => $doctor->id, 'message' => 'مرحباً بك في حساب العيادة التجريبي. كيف يمكننا مساعدتك؟'],
            ['type' => 'text', 'is_read' => true, 'read_at' => now()]
        );
        ChatMessage::updateOrCreate(
            ['chat_conversation_id' => $conversation->id, 'sender_type' => 'patient', 'sender_id' => $patient->id, 'message' => 'هذه رسالة تجريبية لاختبار المحادثة.'],
            ['type' => 'text', 'is_read' => false]
        );
    }

    private function seedStore(Clinic $clinic, Patient $patient): void
    {
        $products = [];
        foreach ([
            ['name' => 'ميزان حرارة رقمي - عينة تجريبية', 'category' => 'أجهزة منزلية', 'description' => 'منتج تجريبي لاختبار كتالوج العيادة والطلب.', 'price' => 180, 'stock' => 20, 'image' => '/images/store/thermometer.svg', 'features' => ['بيانات عرض تجريبية']],
            ['name' => 'حقيبة إسعافات أولية - عينة تجريبية', 'category' => 'مستلزمات', 'description' => 'منتج تجريبي لاختبار السلة وتدفق الطلب.', 'price' => 250, 'stock' => 12, 'image' => '/images/store/first-aid.svg', 'features' => ['محتوى توضيحي']],
            ['name' => 'جهاز قياس ضغط - عينة تجريبية', 'category' => 'أجهزة منزلية', 'description' => 'بيانات منتج تجريبية للعرض فقط.', 'price' => 950, 'stock' => 8, 'image' => '/images/store/blood-pressure.svg', 'features' => ['بيانات عرض تجريبية']],
        ] as $productData) {
            $products[] = StoreProduct::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'name' => $productData['name']],
                $productData + ['is_visible' => true]
            );
        }

        $order = StoreOrder::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'order_number' => 'DEMO-'.$clinic->id.'-DELIVERED'],
            ['patient_id' => $patient->id, 'customer_name' => $patient->name, 'customer_phone' => $patient->phone, 'delivery_address' => 'عنوان تجريبي - القاهرة', 'subtotal' => $products[0]->price, 'shipping' => 0, 'total' => $products[0]->price, 'payment_method' => 'cash_on_delivery', 'payment_status' => 'paid', 'status' => 'delivered']
        );
        $order->items()->updateOrCreate(
            ['order_id' => $order->id, 'product_id' => $products[0]->id],
            ['product_name' => $products[0]->name, 'unit_price' => $products[0]->price, 'quantity' => 1, 'line_total' => $products[0]->price]
        );
        StoreFavorite::withoutGlobalScopes()->firstOrCreate(['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'product_id' => $products[0]->id]);
        StoreReview::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinic->id, 'patient_id' => $patient->id, 'product_id' => $products[0]->id],
            ['rating' => 5, 'comment' => 'تقييم تجريبي لاختبار واجهة المراجعات.', 'is_published' => true]
        );
    }

    private function seedVideoSchedules(Clinic $clinic, ClinicStaff $doctor): void
    {
        if (! Schema::hasTable('video_calls_schedules')) {
            return;
        }
        foreach (['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            DB::connection('tenant')->table('video_calls_schedules')->updateOrInsert(
                ['clinic_id' => $clinic->id, 'clinic_staff_id' => $doctor->id, 'day_of_week' => $day],
                ['start_time' => '10:00:00', 'end_time' => '18:00:00', 'slot_duration' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    private function seedNotifications(Clinic $clinic, Patient $patient): void
    {
        $appointment = Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->where('status', 'confirmed')
            ->whereDate('appointment_date', '>=', Carbon::today())
            ->orderBy('appointment_date')
            ->first();

        if ($appointment) {
            $appointmentDate = Carbon::parse($appointment->appointment_date)->locale('ar');
            MobilePatientNotification::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'type' => 'appointment',
                    'reference_type' => 'appointment',
                    'reference_id' => $appointment->id,
                ],
                [
                    'title' => 'موعدك القادم مؤكد',
                    'message' => 'موعدك في '.$appointmentDate->translatedFormat('l d F').' الساعة '.Carbon::parse($appointment->start_time)->locale('ar')->translatedFormat('g:i A').'. بيانات الموعد تجريبية.',
                    'action_url' => '/mobile/appointments',
                    'action_label' => 'عرض مواعيدي',
                    'icon' => 'calendar_clock',
                    'color' => 'primary',
                    'read_at' => null,
                ]
            );
        }

        $prescription = Prescription::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->latest('prescription_date')
            ->first();

        if ($prescription) {
            MobilePatientNotification::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'type' => 'prescription',
                    'reference_type' => 'prescription',
                    'reference_id' => $prescription->id,
                ],
                [
                    'title' => 'تم تسجيل وصفة طبية',
                    'message' => $prescription->title.' — ملف تجريبي للاختبار ولا يستخدم للعلاج.',
                    'action_url' => '/mobile/profile/prescriptions',
                    'action_label' => 'عرض الوصفات',
                    'icon' => 'prescriptions',
                    'color' => 'indigo',
                    'read_at' => null,
                ]
            );
        }

        $order = StoreOrder::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('patient_id', $patient->id)
            ->where('order_number', 'DEMO-'.$clinic->id.'-DELIVERED')
            ->first();

        if ($order) {
            MobilePatientNotification::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'type' => 'store',
                    'reference_type' => 'store_order',
                    'reference_id' => $order->id,
                ],
                [
                    'title' => 'طلب متجر تجريبي مكتمل',
                    'message' => 'حالة الطلب '.$order->order_number.' مسجل كـ "'.$order->status.'" في بيانات العرض التجريبية.',
                    'action_url' => '/mobile/store/orders-history',
                    'action_label' => 'عرض سجل الطلبات',
                    'icon' => 'local_shipping',
                    'color' => 'blue',
                    'read_at' => null,
                ]
            );
        }
    }
}
