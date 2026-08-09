<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClinicSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Clear existing data in correct reverse order
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('reviews')->truncate();
        DB::table('device_tokens')->truncate();
        DB::table('video_calls')->truncate();
        DB::table('chat_messages')->truncate();
        DB::table('chat_conversations')->truncate();
        DB::table('clinic_billing')->truncate();
        DB::table('payments')->truncate();
        DB::table('clinic_videos')->truncate();
        DB::table('waitlist')->truncate();
        DB::table('appointments')->truncate();
        DB::table('schedule_exceptions')->truncate();
        DB::table('schedules')->truncate();
        DB::table('patient_otps')->truncate();
        DB::table('patients')->truncate();
        DB::table('staff_branches')->truncate();
        DB::table('clinic_staff')->truncate();
        DB::table('branches')->truncate();
        DB::table('clinics')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 2. Seed Clinics
        $clinicId1 = DB::table('clinics')->insertGetId([
            'name' => 'عيادة الأمل للأطفال',
            'specialization' => 'طب الأطفال وحثيثي الولادة',
            'logo_path' => 'logos/alamal.png',
            'subscription_plan' => 'premium',
            'subscription_status' => 'active',
            'setup_fee_paid' => true,
            'support_expires_at' => Carbon::now()->addYear(),
            'features' => json_encode(['payments', 'video_calls', 'chat']),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $clinicId2 = DB::table('clinics')->insertGetId([
            'name' => 'عيادة الشفاء للأسنان',
            'specialization' => 'طب وجراحة الفم والأسنان',
            'logo_path' => 'logos/alshifa.png',
            'subscription_plan' => 'basic',
            'subscription_status' => 'active',
            'setup_fee_paid' => true,
            'support_expires_at' => Carbon::now()->addYear(),
            'features' => json_encode(['payments']),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 3. Seed Branches
        $branchId1 = DB::table('branches')->insertGetId([
            'clinic_id' => $clinicId1,
            'name' => 'فرع المهندسين',
            'address' => '50 شارع جامعة الدول العربية، المهندسين، الجيزة',
            'phone' => '0233456789',
            'lat' => 30.054321,
            'lng' => 31.198765,
            'google_maps_url' => 'https://maps.google.com/?q=30.054321,31.198765',
            'working_hours' => json_encode(['sat_to_thu' => '10:00 - 22:00']),
            'is_active' => true,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $branchId2 = DB::table('branches')->insertGetId([
            'clinic_id' => $clinicId1,
            'name' => 'فرع مدينة نصر',
            'address' => '12 شارع عباس العقاد، مدينة نصر، القاهرة',
            'phone' => '0222701234',
            'lat' => 30.061234,
            'lng' => 31.334567,
            'google_maps_url' => 'https://maps.google.com/?q=30.061234,31.334567',
            'working_hours' => json_encode(['sat_to_thu' => '12:00 - 20:00']),
            'is_active' => true,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $branchId3 = DB::table('branches')->insertGetId([
            'clinic_id' => $clinicId2,
            'name' => 'فرع الدقي',
            'address' => '25 شارع التحرير، الدقي، الجيزة',
            'phone' => '0237604321',
            'lat' => 30.039876,
            'lng' => 31.212345,
            'google_maps_url' => 'https://maps.google.com/?q=30.039876,31.212345',
            'working_hours' => json_encode(['sat_to_thu' => '14:00 - 22:00']),
            'is_active' => true,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 4. Seed Clinic Staff
        $staffId1 = DB::table('clinic_staff')->insertGetId([
            'clinic_id' => $clinicId1,
            'name' => 'د. محمد أحمد علي',
            'email' => 'dr.mohamed@gmail.com',
            'phone' => '01011223344',
            'password' => bcrypt('123456789'),
            'role' => 'doctor',
            'specialization' => 'استشاري طب الأطفال حديثي الولادة',
            'profile_photo' => 'staff/dr_mohamed.jpg',
            'permissions' => null,
            'is_active' => true,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $staffId2 = DB::table('clinic_staff')->insertGetId([
            'clinic_id' => $clinicId1,
            'name' => 'أ. مريم مصطفى خالد',
            'email' => 'maryam@gmail.com',
            'phone' => '01233445566',
            'password' => bcrypt('123456789'),
            'role' => 'secretary',
            'specialization' => null,
            'profile_photo' => 'staff/maryam.jpg',
            'permissions' => json_encode(['appointments.create', 'appointments.edit', 'patients.view']),
            'is_active' => true,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $staffId3 = DB::table('clinic_staff')->insertGetId([
            'clinic_id' => $clinicId2,
            'name' => 'د. شيماء محمود حسن',
            'email' => 'dr.shaimaa@gmail.com',
            'phone' => '01122334455',
            'password' => bcrypt('123456789'),
            'role' => 'doctor',
            'specialization' => 'أخصائي علاج الجذور وتجميل الأسنان',
            'profile_photo' => 'staff/dr_shaimaa.jpg',
            'permissions' => null,
            'is_active' => true,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 5. Connect Staff to Branches
        DB::table('staff_branches')->insert([
            ['staff_id' => $staffId1, 'branch_id' => $branchId1, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['staff_id' => $staffId1, 'branch_id' => $branchId2, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['staff_id' => $staffId2, 'branch_id' => $branchId1, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
            ['staff_id' => $staffId3, 'branch_id' => $branchId3, 'created_at' => Carbon::now(), 'updated_at' => Carbon::now()],
        ]);

        // 6. Seed Patients (with Egyptian phone numbers and profiles)
        $patientId1 = DB::table('patients')->insertGetId([
            'clinic_id' => $clinicId1,
            'name' => 'خالد عبد الرحمن محمود',
            'phone' => '01055667788',
            'phone_verified_at' => Carbon::now(),
            'date_of_birth' => '1990-05-15',
            'gender' => 'male',
            'address' => 'شارع الثورة، مصر الجديدة، القاهرة',
            'medical_history' => 'لا توجد أمراض مزمنة، يعاني من حساسية موسمية خفيفة.',
            'allergies' => 'حساسية البنسلين',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $patientId2 = DB::table('patients')->insertGetId([
            'clinic_id' => $clinicId1,
            'name' => 'منى أحمد السيد',
            'phone' => '01199887766',
            'phone_verified_at' => Carbon::now(),
            'date_of_birth' => '1985-11-20',
            'gender' => 'female',
            'address' => 'شارع 9، المعادي، القاهرة',
            'medical_history' => 'تعاني من فقر دم طفيف وتتابع لرفع نسبة الحديد.',
            'allergies' => 'لا توجد حساسية معروفة لأدوية',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $patientId3 = DB::table('patients')->insertGetId([
            'clinic_id' => $clinicId2,
            'name' => 'يوسف مصطفى كامل',
            'phone' => '01222334455',
            'phone_verified_at' => Carbon::now(),
            'date_of_birth' => '2000-02-10',
            'gender' => 'male',
            'address' => 'شارع البطل أحمد عبد العزيز، المهندسين، الجيزة',
            'medical_history' => 'أجرى عملية إزالة لوزتين في الصغر.',
            'allergies' => 'حساسية الأسبرين',
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 7. Seed Patient OTPs
        DB::table('patient_otps')->insert([
            [
                'phone' => '01055667788',
                'otp_code' => '123456',
                'channel' => 'whatsapp',
                'expires_at' => Carbon::now()->addMinutes(10),
                'verified_at' => Carbon::now(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'phone' => '01199887766',
                'otp_code' => '789012',
                'channel' => 'sms',
                'expires_at' => Carbon::now()->addMinutes(10),
                'verified_at' => Carbon::now(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 8. Seed Schedules (1 = Sunday, 2 = Monday, ..., 6 = Friday, 7 = Saturday)
        DB::table('schedules')->insert([
            // د. محمد في المهندسين يوم الإثنين والأربعاء
            [
                'staff_id' => $staffId1,
                'branch_id' => $branchId1,
                'day_of_week' => 2, // Monday
                'start_time' => '10:00:00',
                'end_time' => '18:00:00',
                'slot_duration_minutes' => 30,
                'is_active' => true,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'staff_id' => $staffId1,
                'branch_id' => $branchId1,
                'day_of_week' => 4, // Wednesday
                'start_time' => '10:00:00',
                'end_time' => '18:00:00',
                'slot_duration_minutes' => 30,
                'is_active' => true,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            // د. شيماء في الدقي يوم الأحد والثلاثاء
            [
                'staff_id' => $staffId3,
                'branch_id' => $branchId3,
                'day_of_week' => 1, // Sunday
                'start_time' => '14:00:00',
                'end_time' => '22:00:00',
                'slot_duration_minutes' => 45,
                'is_active' => true,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'staff_id' => $staffId3,
                'branch_id' => $branchId3,
                'day_of_week' => 3, // Tuesday
                'start_time' => '14:00:00',
                'end_time' => '22:00:00',
                'slot_duration_minutes' => 45,
                'is_active' => true,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 9. Seed Schedule Exceptions
        DB::table('schedule_exceptions')->insert([
            [
                'staff_id' => $staffId1,
                'branch_id' => $branchId1,
                'date' => Carbon::now()->addDays(2)->format('Y-m-d'),
                'is_closed' => true,
                'custom_start_time' => null,
                'custom_end_time' => null,
                'reason' => 'مؤتمر طبي دولي لطب الأطفال',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 10. Seed Appointments
        $appId1 = DB::table('appointments')->insertGetId([
            'clinic_id' => $clinicId1,
            'branch_id' => $branchId1,
            'staff_id' => $staffId1,
            'patient_id' => $patientId1,
            'appointment_date' => Carbon::now()->addDays(1)->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'type' => 'in_clinic',
            'notes' => 'متابعة دورية للطفل الصغير وقياس الوزن والطول.',
            'cancelled_reason' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $appId2 = DB::table('appointments')->insertGetId([
            'clinic_id' => $clinicId1,
            'branch_id' => $branchId1,
            'staff_id' => $staffId1,
            'patient_id' => $patientId2,
            'appointment_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'type' => 'video_call',
            'notes' => 'استشارة طبية عن بعد لقراءة نتائج تحاليل الدم الأخيرة.',
            'cancelled_reason' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $appId3 = DB::table('appointments')->insertGetId([
            'clinic_id' => $clinicId2,
            'branch_id' => $branchId3,
            'staff_id' => $staffId3,
            'patient_id' => $patientId3,
            'appointment_date' => Carbon::now()->addDays(2)->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:45:00',
            'status' => 'confirmed',
            'type' => 'in_clinic',
            'notes' => 'تنظيف جير وتبييض للأسنان بمناسبة التخرج.',
            'cancelled_reason' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 11. Seed Waitlist
        DB::table('waitlist')->insert([
            [
                'clinic_id' => $clinicId1,
                'branch_id' => $branchId1,
                'staff_id' => $staffId1,
                'patient_id' => $patientId2,
                'requested_date' => Carbon::now()->addDays(1)->format('Y-m-d'),
                'status' => 'pending',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 12. Seed Clinic Videos
        DB::table('clinic_videos')->insert([
            [
                'clinic_id' => $clinicId1,
                'branch_id' => $branchId1,
                'uploaded_by' => $staffId1,
                'file_path' => 'videos/child_care_tips.mp4',
                'duration_seconds' => 45,
                'uploaded_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addDays(7),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 13. Seed Payments (Currency EGP, Paymob Reference)
        DB::table('payments')->insert([
            [
                'clinic_id' => $clinicId1,
                'appointment_id' => $appId1,
                'patient_id' => $patientId1,
                'amount' => 350.00,
                'currency' => 'EGP',
                'status' => 'paid',
                'paymob_order_id' => '10023456',
                'paymob_transaction_id' => '77665544',
                'integration_id' => '4321',
                'paid_at' => Carbon::now(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'clinic_id' => $clinicId1,
                'appointment_id' => $appId2,
                'patient_id' => $patientId2,
                'amount' => 250.00,
                'currency' => 'EGP',
                'status' => 'paid',
                'paymob_order_id' => '10023457',
                'paymob_transaction_id' => '77665545',
                'integration_id' => '4321',
                'paid_at' => Carbon::now(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 14. Seed Clinic Billing (Subscription invoices)
        DB::table('clinic_billing')->insert([
            [
                'clinic_id' => $clinicId1,
                'type' => 'annual_support',
                'amount' => 1500.00,
                'status' => 'paid',
                'due_date' => Carbon::now()->subDays(5)->format('Y-m-d'),
                'paid_at' => Carbon::now()->subDays(4),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 15. Seed Chat Conversations
        $convId1 = DB::table('chat_conversations')->insertGetId([
            'clinic_id' => $clinicId1,
            'staff_id' => $staffId1,
            'patient_id' => $patientId1,
            'last_message_at' => Carbon::now(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 16. Seed Chat Messages
        DB::table('chat_messages')->insert([
            [
                'conversation_id' => $convId1,
                'sender_type' => 'patient',
                'sender_id' => $patientId1,
                'message' => 'مرحباً يا دكتور، هل يمكنني تقديم موعد الاستشارة غداً؟',
                'attachment_path' => null,
                'read_at' => Carbon::now()->subMinutes(5),
                'created_at' => Carbon::now()->subMinutes(10),
                'updated_at' => Carbon::now()->subMinutes(10),
            ],
            [
                'conversation_id' => $convId1,
                'sender_type' => 'staff',
                'sender_id' => $staffId1,
                'message' => 'أهلاً بك يا أستاذ خالد. نعم، يمكنك الحضور غداً الساعة الرابعة بدلاً من الخامسة.',
                'attachment_path' => null,
                'read_at' => Carbon::now(),
                'created_at' => Carbon::now()->subMinutes(4),
                'updated_at' => Carbon::now()->subMinutes(4),
            ]
        ]);

        // 17. Seed Video Calls
        DB::table('video_calls')->insert([
            [
                'appointment_id' => $appId2,
                'clinic_id' => $clinicId1,
                'staff_id' => $staffId1,
                'patient_id' => $patientId2,
                'status' => 'scheduled',
                'started_at' => null,
                'ended_at' => null,
                'call_provider_reference' => 'room_token_abc123xyz',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 18. Seed Device Tokens
        DB::table('device_tokens')->insert([
            [
                'tokenable_type' => 'App\Models\Patient',
                'tokenable_id' => $patientId1,
                'fcm_token' => 'fcm_token_patient_1_xyz',
                'device_type' => 'android',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'tokenable_type' => 'App\Models\ClinicStaff',
                'tokenable_id' => $staffId1,
                'fcm_token' => 'fcm_token_doctor_1_abc',
                'device_type' => 'ios',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);

        // 19. Seed Reviews
        DB::table('reviews')->insert([
            [
                'clinic_id' => $clinicId1,
                'staff_id' => $staffId1,
                'patient_id' => $patientId1,
                'appointment_id' => $appId1,
                'rating' => 5,
                'comment' => 'دكتور ممتاز جداً وخلوق، يمتلك صبر كبير وطريقة رائعة في التعامل مع الأطفال.',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'clinic_id' => $clinicId2,
                'staff_id' => $staffId3,
                'patient_id' => $patientId3,
                'appointment_id' => $appId3,
                'rating' => 4,
                'comment' => 'العيادة نظيفة ومنظمة للغاية، دكتورة شيماء محترفة وسريعة في العمل.',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        ]);
    }
}
