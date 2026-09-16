<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\ClinicVideo;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\PatientOtp;
use App\Models\Permission;
use App\Models\Review;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first() ?? User::factory()->create();
        $specialties = Specialty::all();
        $packages = Package::all();
        $features = Feature::all();
        $permissions = Permission::all();

        // Create a pool of realistic PatientGlobalProfiles for workspace clinics
        $globalProfiles = PatientGlobalProfile::factory()->count(10)->create();
        $globalProfileIndex = 0;

        $sampleClinics = [
            [
                'name' => 'مركز الشفاء التخصصي للطب النفسي والأسري',
                'doctor_name' => 'أ.د. أحمد عبد الرحمن الشريف',
                'doctor_phone' => '01012345678',
                'doctor_email' => 'dr.ahmed.elserif@gmail.com',
                'description' => 'مركز متكامل لتقديم أحدث الاستشارات والخدمات النفسية والعلاج السلوكي بخصوصية تامة.',
                'primary_color' => '#1E6BFF',
                'secondary_color' => '#E2E8F0',
                'specialty' => 'الطب النفسي',
                'branches' => [
                    ['name' => 'فرع مدينة نصر', 'phone' => '0222748901', 'address' => 'القاهرة - مدينة نصر - شارع الطيران بجوار مستشفى الجولف'],
                    ['name' => 'فرع التجمع الخامس', 'phone' => '0222748902', 'address' => 'القاهرة الجديدة - التجمع الخامس - شارع التسعين الشمالي - مجمع الأطباء'],
                ],
            ],
            [
                'name' => 'عيادات السلام لطب وتجميل الأسنان',
                'doctor_name' => 'د. محمود علي فهمي',
                'doctor_phone' => '01123456789',
                'doctor_email' => 'dr.mahmoud.fahmy@gmail.com',
                'description' => 'أحدث التقنيات في تقويم الأسنان، زراعة الأسنان، والتجميل بالليزر بأيدي متخصصين.',
                'primary_color' => '#43A047',
                'secondary_color' => '#C8E6C9',
                'specialty' => 'طب الأسنان',
                'branches' => [
                    ['name' => 'فرع المهندسين', 'phone' => '0233456789', 'address' => 'الجيزة - المهندسين - شارع جامعة الدول العربية'],
                    ['name' => 'فرع المعادي', 'phone' => '0225167890', 'address' => 'القاهرة - المعادي - شارع النصر بجوار اللاسلكي'],
                ],
            ],
            [
                'name' => 'عيادة الأمل لطب الأطفال والحديثي الولادة',
                'doctor_name' => 'د. سارة مصطفى الحسيني',
                'doctor_phone' => '01234567890',
                'doctor_email' => 'dr.sara.elhousseini@gmail.com',
                'description' => 'رعاية متكاملة للأطفال، متابعة النمو والحديثي الولادة والتطعيمات الأساسية.',
                'primary_color' => '#D81B60',
                'secondary_color' => '#F8BBD0',
                'specialty' => 'طب الأطفال',
                'app_type' => 'workspace',
                'branches' => [
                    ['name' => 'فرع الدقي', 'phone' => '0237612345', 'address' => 'الجيزة - الدقي - شارع مصدق أمام البنك الأهلي'],
                ],
            ],
        ];

        foreach ($sampleClinics as $cData) {
            $specialty = $specialties->where('name', $cData['specialty'])->first() ?? $specialties->first();

            $clinic = Clinic::create([
                'user_id' => $admin->id,
                'specialty_id' => $specialty ? $specialty->id : 1,
                'doctor_name' => $cData['doctor_name'],
                'doctor_phone' => $cData['doctor_phone'],
                'doctor_email' => $cData['doctor_email'],
                'name' => $cData['name'],
                'slug' => \Illuminate\Support\Str::slug($cData['name']) . '-' . rand(100, 999),
                'description' => $cData['description'],
                'primary_color' => $cData['primary_color'],
                'secondary_color' => $cData['secondary_color'],
                'status' => 'active',
                'app_store_status' => 'published',
                'google_play_status' => 'published',
                'app_type' => $cData['app_type'] ?? 'white_label',
            ]);

            // Switch to tenant database (dlinic_app) for tenant-scoped records
            app(\App\Services\Tenancy\TenantManager::class)->switchDatabase($clinic->getDatabaseName());

            // Create App Config
            ClinicApp::create([
                'clinic_id' => $clinic->id,
                'app_name' => $clinic->name,
                'primary_color' => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color,
                'android_package_name' => 'com.myclinic.app' . $clinic->id,
                'ios_bundle_id' => 'com.myclinic.app' . $clinic->id,
                'version' => '1.0.0',
                'build_number' => 1,
                'status' => 'published',
            ]);

            // Create Billing & Features
            $package = $packages->first();
            if ($package) {
                ClinicBilling::create([
                    'clinic_id' => $clinic->id,
                    'package_id' => $package->id,
                    'amount' => $package->price,
                    'billing_cycle' => 'monthly',
                    'starts_at' => now()->toDateString(),
                    'ends_at' => now()->addMonth()->toDateString(),
                    'auto_renew' => true,
                    'payment_status' => 'paid',
                ]);
            }

            foreach ($features as $feature) {
                ClinicFeature::create([
                    'clinic_id' => $clinic->id,
                    'feature_id' => $feature->id,
                    'is_enabled' => true,
                    'price' => $feature->price,
                    'enabled_at' => now(),
                ]);
            }

            // Create Roles
            $doctorRole = Role::create([
                'clinic_id' => $clinic->id,
                'name' => 'طبيب معالج رئيسي',
                'is_default' => true,
            ]);
            $secretaryRole = Role::create([
                'clinic_id' => $clinic->id,
                'name' => 'سكرتارية واستقبال',
                'is_default' => false,
            ]);

            if ($permissions->count() > 0) {
                $doctorRole->permissions()->sync($permissions->pluck('id'));
                $secretaryRole->permissions()->sync($permissions->whereIn('key', ['manage_appointments', 'view_patients', 'manage_chat'])->pluck('id'));
            }

            // Create Staff Members
            $doctorStaff = ClinicStaff::create([
                'clinic_id' => $clinic->id,
                'role_id' => $doctorRole->id,
                'staff_type' => 'doctor',
                'name' => $cData['doctor_name'],
                'phone' => $cData['doctor_phone'],
                'email' => $cData['doctor_email'],
                'password' => bcrypt('123456789'),
                'is_active' => true,
            ]);

            $secretaryStaff = ClinicStaff::create([
                'clinic_id' => $clinic->id,
                'role_id' => $secretaryRole->id,
                'staff_type' => 'secretary',
                'name' => 'أستاذة مريم محمود',
                'phone' => '015' . fake()->numerify('#######'),
                'email' => 'sec.' . $clinic->id . '@gmail.com',
                'password' => bcrypt('123456789'),
                'is_active' => true,
            ]);

            // Seed a password reset OTP for doctor staff
            if (rand(0, 1)) {
                PatientOtp::create([
                    'staff_id' => $doctorStaff->id,
                    'purpose' => 'password_reset',
                    'phone' => $doctorStaff->phone,
                    'code' => (string) rand(1000, 9999),
                    'expires_at' => now()->addMinutes(10),
                    'is_used' => false,
                ]);
            }

            // Create Branches
            foreach ($cData['branches'] as $bData) {
                $branch = Branch::create([
                    'clinic_id' => $clinic->id,
                    'name' => $bData['name'],
                    'phone' => $bData['phone'],
                    'address' => $bData['address'],
                    'google_maps_url' => 'https://maps.google.com',
                    'latitude' => 30.0444,
                    'longitude' => 31.2357,
                    'status' => 'active',
                ]);

                $branch->staff()->sync([$doctorStaff->id, $secretaryStaff->id]);

                // Schedules
                for ($day = 0; $day <= 5; $day++) {
                    Schedule::create([
                        'branch_id' => $branch->id,
                        'clinic_staff_id' => $doctorStaff->id,
                        'day_of_week' => $day,
                        'start_time' => '16:00:00',
                        'end_time' => '22:00:00',
                        'slot_duration' => 30,
                        'is_active' => true,
                    ]);
                }

                // Patients & Appointments
                for ($i = 1; $i <= 3; $i++) {
                    $patientData = [
                        'clinic_id' => $clinic->id,
                        'password' => bcrypt('123456789'),
                        'phone_verified_at' => now()->subDays(rand(1, 30)),
                    ];

                    if ($clinic->app_type === 'workspace') {
                        // Reuse global profile from pool to simulate multi-clinic patient registrations
                        $globalProfile = $globalProfiles[$globalProfileIndex % $globalProfiles->count()];
                        $globalProfileIndex++;

                        $patientData['name'] = $globalProfile->name;
                        $patientData['phone'] = $globalProfile->phone;
                        $patientData['email'] = $globalProfile->email;
                        $patientData['global_profile_id'] = $globalProfile->id;
                        $patientData['password'] = $globalProfile->password;
                    } else {
                        $patientData['name'] = fake()->randomElement(['م. أسامة محمود', 'أحمد علي حسن', 'فاطمة الزهراء عثمان', 'خالد عبد الله', 'منى عبد العزيز', 'ياسر الشافعي']);
                        $patientData['phone'] = '010' . fake()->numerify('#######');
                        $patientData['email'] = fake()->safeEmail();
                        $patientData['global_profile_id'] = null;
                    }

                    $patient = Patient::create($patientData);

                    // Seed some OTPs for the patient
                    // 1. Registration OTP (Used)
                    PatientOtp::create([
                        'patient_id' => $patient->id,
                        'purpose' => 'registration',
                        'phone' => $patient->phone,
                        'code' => (string) rand(1000, 9999),
                        'expires_at' => now()->subMinutes(rand(10, 60)),
                        'is_used' => true,
                    ]);

                    // 2. Optional Password Reset OTP (Active/Expired)
                    if (rand(0, 1)) {
                        PatientOtp::create([
                            'patient_id' => $patient->id,
                            'purpose' => 'password_reset',
                            'phone' => $patient->phone,
                            'code' => (string) rand(1000, 9999),
                            'expires_at' => now()->addMinutes(10),
                            'is_used' => false,
                        ]);
                    }

                    $appointment = Appointment::create([
                        'clinic_id' => $clinic->id,
                        'branch_id' => $branch->id,
                        'patient_id' => $patient->id,
                        'clinic_staff_id' => $doctorStaff->id,
                        'appointment_date' => now()->addDays($i)->format('Y-m-d'),
                        'start_time' => '18:00:00',
                        'end_time' => '18:30:00',
                        'status' => 'confirmed',
                        'notes' => 'حجز عبر التطبيق - كشف ومتابعة فحص دقيق.',
                    ]);

                    // Review
                    Review::create([
                        'appointment_id' => $appointment->id,
                        'patient_id' => $patient->id,
                        'clinic_id' => $clinic->id,
                        'rating' => 5,
                        'comment' => 'دكتور متميز جداً ورعاية الطاقم ممتازة جداً.',
                    ]);

                    // Conversation
                    $conv = ChatConversation::create([
                        'clinic_id' => $clinic->id,
                        'patient_id' => $patient->id,
                        'clinic_staff_id' => $secretaryStaff->id,
                        'last_message_at' => now(),
                    ]);

                    ChatMessage::create([
                        'chat_conversation_id' => $conv->id,
                        'sender_type' => 'patient',
                        'sender_id' => $patient->id,
                        'message' => 'السلام عليكم يا فندم، هل الموعد تأكد اليوم في فرع ' . $branch->name . '؟',
                        'is_read' => true,
                        'read_at' => now(),
                    ]);

                    ChatMessage::create([
                        'chat_conversation_id' => $conv->id,
                        'sender_type' => 'staff',
                        'sender_id' => $secretaryStaff->id,
                        'message' => 'وعليكم السلام، نعم الموعد مؤكد وبانتظار حضرتك في التوقيت المحدد.',
                        'is_read' => true,
                        'read_at' => now(),
                    ]);
                }

                // Video Story
                ClinicVideo::create([
                    'clinic_id' => $clinic->id,
                    'branch_id' => $branch->id,
                    'video_path' => 'videos/intro_' . $clinic->id . '.mp4',
                    'description' => 'فيديو تعريفي بخدمات ' . $clinic->name . ' وأحدث الأجهزة الطبية المستخدمة.',
                    'duration_seconds' => 45,
                    'uploaded_at' => now(),
                    'expires_at' => now()->addDays(7),
                ]);
            }

            // Support Ticket
            SupportTicket::create([
                'clinic_id' => $clinic->id,
                'subject' => 'استفسار عن تفعيل الربط مع الواتساب',
                'description' => 'يرجى التأكد من وصول رسائل التذكير التلقائية لمرضى العيادة بشكل طبيعي.',
                'priority' => 'medium',
                'status' => 'open',
                'assigned_to' => $admin->id,
            ]);
        }

        app(\App\Services\Tenancy\TenantManager::class)->switchCentral();
    }
}
