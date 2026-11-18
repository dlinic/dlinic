<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Prescription;

class FullDemoSystemSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('🌱 Seeding Full Demo System: Specialties, Super Admin, 4 Clinics, Doctors, Patients & Medical Records...');

        $tenantManager = app(TenantManager::class);
        $tenantManager->switchCentral();

        // 1. Super Admin
        $adminData = [
            'name' => 'Super Administrator',
            'password' => Hash::make('AdminPass123!'),
            'email_verified_at' => now(),
        ];
        if (Schema::hasColumn('users', 'is_super_admin')) {
            $adminData['is_super_admin'] = true;
        }
        if (Schema::hasColumn('users', 'is_suspended')) {
            $adminData['is_suspended'] = false;
        }
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@myclinic.test'],
            $adminData
        );

        // 2. Specialties
        $specs = [
            'pediatrics' => ['name' => 'طب الأطفال وحديثي الولادة', 'icon' => 'baby'],
            'internal-medicine' => ['name' => 'الأمراض الباطنية والسكر', 'icon' => 'heart-pulse'],
            'dentistry' => ['name' => 'طب وجراحة الفم والأسنان', 'icon' => 'tooth'],
            'general-medicine' => ['name' => 'طب الأسرة والممارسة العامة', 'icon' => 'stethoscope'],
        ];

        $specialtyModels = [];
        foreach ($specs as $slug => $data) {
            $specialtyModels[$slug] = Specialty::firstOrCreate(
                ['slug' => $slug],
                ['name' => $data['name']]
            );
        }

        // 3. Four Full Specialized Clinics
        $clinicsData = [
            [
                'slug' => 'dr-yassin-pediatrics',
                'name' => 'عيادة د. ياسين للأطفال وحديثي الولادة',
                'doctor_name' => 'د. ياسين الشريف',
                'doctor_phone' => '01011111111',
                'doctor_email' => 'yassin@pediatrics.test',
                'specialty' => $specialtyModels['pediatrics'],
                'primary_color' => '#0284c7',
                'secondary_color' => '#38bdf8',
                'services' => [
                    ['title' => 'كشف أطفال عام ومتابعة نمو', 'price' => 250.00],
                    ['title' => 'استشارة ومتابعة أطفال', 'price' => 100.00],
                    ['title' => 'تطعيمات ومناعة الأطفال', 'price' => 350.00],
                    ['title' => 'كشف أونلاين مرئي طارئ', 'price' => 200.00],
                ],
            ],
            [
                'slug' => 'dr-farida-internal',
                'name' => 'عيادة د. فريدة للباطنة والسكر والضغط',
                'doctor_name' => 'د. فريدة المنشاوي',
                'doctor_phone' => '01022222222',
                'doctor_email' => 'farida@internal.test',
                'specialty' => $specialtyModels['internal-medicine'],
                'primary_color' => '#0d9488',
                'secondary_color' => '#2dd4bf',
                'services' => [
                    ['title' => 'كشف باطنة عام وفحص سكر', 'price' => 300.00],
                    ['title' => 'استشارة متابعة سكر وضغط', 'price' => 120.00],
                    ['title' => 'فحص وظائف كبد وكلى شامل', 'price' => 450.00],
                    ['title' => 'استشارة باطنة فيديو عن بعد', 'price' => 250.00],
                ],
            ],
            [
                'slug' => 'dr-omar-dental',
                'name' => 'مركز د. عمر لطب وزراعة وتجميل الأسنان',
                'doctor_name' => 'د. عمر الألفي',
                'doctor_phone' => '01033333333',
                'doctor_email' => 'omar@dental.test',
                'specialty' => $specialtyModels['dentistry'],
                'primary_color' => '#4f46e5',
                'secondary_color' => '#818cf8',
                'services' => [
                    ['title' => 'كشف أسنان وأشعة تشخيصية', 'price' => 200.00],
                    ['title' => 'تنظيف وتلميع وإزالة جير', 'price' => 350.00],
                    ['title' => 'حشو عصب بالليزر جلسة واحدة', 'price' => 800.00],
                    ['title' => 'استشارة أسنان أونلاين', 'price' => 150.00],
                ],
            ],
            [
                'slug' => 'al-shifa-general',
                'name' => 'عيادة الشفاء للطب العام وطب الأسرة',
                'doctor_name' => 'د. أحمد راضي',
                'doctor_phone' => '01044444444',
                'doctor_email' => 'ahmed@shifa.test',
                'specialty' => $specialtyModels['general-medicine'],
                'primary_color' => '#059669',
                'secondary_color' => '#34d399',
                'services' => [
                    ['title' => 'كشف طب عام وطب أسرة', 'price' => 180.00],
                    ['title' => 'استشارة متابعة طب عام', 'price' => 80.00],
                    ['title' => 'فحص دوري وقراءة تحاليل', 'price' => 150.00],
                    ['title' => 'استشارة طبية مرئية فورية', 'price' => 160.00],
                ],
            ],
        ];

        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

        foreach ($clinicsData as $c) {
            // Ensure in central connection to create clinic
            $tenantManager->switchCentral();

            $clinic = Clinic::updateOrCreate(
                ['slug' => $c['slug']],
                [
                    'name' => $c['name'],
                    'doctor_name' => $c['doctor_name'],
                    'doctor_phone' => $c['doctor_phone'],
                    'doctor_email' => $c['doctor_email'],
                    'specialty_id' => $c['specialty']->id,
                    'primary_color' => $c['primary_color'],
                    'secondary_color' => $c['secondary_color'],
                    'status' => 'active',
                    'app_type' => 'white_label',
                ]
            );

            $dbName = $clinic->getDatabaseName();

            // Run tenant migrations for this clinic if MySQL
            if (config('database.default') !== 'sqlite' && ! app()->runningUnitTests()) {
                DB::connection('central')->statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

                $tenantManager->switchDatabase($dbName);

                Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path'     => $tenantManager->getTenantMigrationPaths(),
                    '--force'    => true,
                ]);
            } else {
                $tenantManager->switchDatabase($dbName);
            }

            // Clinic Branch
            $branch = Branch::updateOrCreate(
                ['clinic_id' => $clinic->id, 'name' => 'الفرع الرئيسي'],
                [
                    'phone' => $c['doctor_phone'],
                    'address' => 'شارع التحرير، الدقي، الجيزة',
                    'status' => 'active',
                ]
            );

            // Doctor Role
            $role = Role::firstOrCreate(
                ['clinic_id' => $clinic->id, 'name' => 'Doctor'],
                ['is_default' => true]
            );

            // Doctor Staff
            $staffData = [
                'role_id' => $role->id,
                'name' => $c['doctor_name'],
                'email' => $c['doctor_email'],
                'password' => Hash::make('Password123'),
                'staff_type' => 'doctor',
                'is_active' => true,
            ];
            $doctorStaff = ClinicStaff::updateOrCreate(
                ['clinic_id' => $clinic->id, 'phone' => $c['doctor_phone']],
                $staffData
            );

            // Weekly Schedules (Sunday to Saturday 09:00 - 21:00)
            foreach ($days as $day) {
                Schedule::updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'clinic_staff_id' => $doctorStaff->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'clinic_id' => $clinic->id,
                        'start_time' => '09:00:00',
                        'end_time' => '21:00:00',
                        'slot_duration' => 30,
                        'is_active' => true,
                    ]
                );
            }

            // Services
            $createdServices = [];
            foreach ($c['services'] as $srv) {
                $createdServices[] = Service::updateOrCreate(
                    ['clinic_id' => $clinic->id, 'title' => $srv['title']],
                    [
                        'branch_id' => $branch->id,
                        'price' => $srv['price'],
                        'is_active' => true,
                    ]
                );
            }

            // Patients (6 distinct patients across both clinics + backward-compatible test fixtures)
            if ($clinic->slug === 'dr-yassin-pediatrics') {
                $patientsData = [
                    ['name' => 'محمود حسن علي', 'phone' => '01099991001', 'gender' => 'male', 'dob' => '1990-05-15'],
                    ['name' => 'فريدة هاني مصطفى', 'phone' => '01099991002', 'gender' => 'female', 'dob' => '2018-03-10'],
                    ['name' => 'عمر طارق زكي', 'phone' => '01099991003', 'gender' => 'male', 'dob' => '2015-11-20'],
                    ['name' => 'محمود حسن علي', 'phone' => '01099990001', 'gender' => 'male', 'dob' => '1990-05-15'],
                    ['name' => 'سارة خليل إبراهيم', 'phone' => '01099990002', 'gender' => 'female', 'dob' => '1995-10-20'],
                ];
            } elseif ($clinic->slug === 'dr-farida-internal') {
                $patientsData = [
                    ['name' => 'سارة خليل إبراهيم', 'phone' => '01099992001', 'gender' => 'female', 'dob' => '1995-10-20'],
                    ['name' => 'أحمد إبراهيم كامل', 'phone' => '01099992002', 'gender' => 'male', 'dob' => '1988-07-25'],
                    ['name' => 'نوران عادل فتحي', 'phone' => '01099992003', 'gender' => 'female', 'dob' => '1998-12-05'],
                    ['name' => 'سارة خليل إبراهيم', 'phone' => '01099990001', 'gender' => 'female', 'dob' => '1995-10-20'],
                    ['name' => 'أحمد إبراهيم كامل', 'phone' => '01099990002', 'gender' => 'male', 'dob' => '1988-07-25'],
                ];
            } else {
                $patientsData = [
                    ['name' => 'محمود حسن علي', 'phone' => '01099990001', 'gender' => 'male', 'dob' => '1990-05-15'],
                    ['name' => 'سارة خليل إبراهيم', 'phone' => '01099990002', 'gender' => 'female', 'dob' => '1995-10-20'],
                    ['name' => 'كريم نبيل مصطفى', 'phone' => '01099990003', 'gender' => 'male', 'dob' => '2000-02-10'],
                ];
            }

            $patients = [];
            foreach ($patientsData as $pData) {
                $patients[] = Patient::updateOrCreate(
                    ['clinic_id' => $clinic->id, 'phone' => $pData['phone']],
                    [
                        'name' => $pData['name'],
                        'gender' => $pData['gender'],
                        'birth_date' => $pData['dob'],
                        'password' => Hash::make('Password123'),
                        'phone_verified_at' => now(),
                    ]
                );
            }

            // Appointments & Queue
            $today = Carbon::today()->format('Y-m-d');
            $yesterday = Carbon::yesterday()->format('Y-m-d');

            // 1. Completed Visit with Prescription and Lab Report
            $apptCompleted = Appointment::updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patients[0]->id,
                    'appointment_date' => $yesterday,
                    'start_time' => '10:00:00',
                ],
                [
                    'branch_id' => $branch->id,
                    'clinic_staff_id' => $doctorStaff->id,
                    'service_id' => $createdServices[0]->id,
                    'end_time' => '10:30:00',
                    'status' => 'completed',
                    'queue_number' => 1,
                    'queue_status' => 'served',
                    'payment_method' => 'cash',
                    'payment_status' => 'paid',
                    'paid_amount' => $createdServices[0]->price,
                    'served_at' => Carbon::yesterday()->setTime(10, 25),
                ]
            );

            // Digital Prescription for Completed Visit
            $meds = [
                ['name' => 'Amoxicillin 500mg', 'dose' => 'كبسولة واحدة', 'frequency' => 'كل 8 ساعات بعد الأكل', 'duration' => '7 أيام'],
                ['name' => 'Panadol Extra 500mg', 'dose' => 'قرص واحد عند اللزوم', 'frequency' => 'كل 8 ساعات', 'duration' => '5 أيام'],
                ['name' => 'Vitamin C 1000mg', 'dose' => 'قرص فوار صباحاً', 'frequency' => 'مرة واحدة يومياً', 'duration' => '10 أيام'],
            ];

            \Illuminate\Support\Facades\Storage::disk('local')->put('prescriptions/rx_' . $clinic->id . '_demo.html', '<h1>Prescription</h1>');
            \Illuminate\Support\Facades\Storage::disk('local')->put('lab_reports/cbc_' . $clinic->id . '.pdf', '%PDF-1.4 demo');

            Prescription::updateOrCreate(
                ['clinic_id' => $clinic->id, 'appointment_id' => $apptCompleted->id],
                [
                    'patient_id' => $patients[0]->id,
                    'doctor_id' => $doctorStaff->id,
                    'title' => 'روشتة علاجية - كشف عيادة',
                    'prescription_date' => $yesterday,
                    'notes' => json_encode(['medications' => $meds, 'general_notes' => 'الراحة التامة وتناول السوائل الدافئة'], JSON_UNESCAPED_UNICODE),
                    'file_path' => 'prescriptions/rx_' . $clinic->id . '_demo.html',
                    'file_name' => 'Prescription_Clinic_' . $clinic->id . '.pdf',
                ]
            );

            // Lab Report
            LabReport::updateOrCreate(
                ['clinic_id' => $clinic->id, 'patient_id' => $patients[0]->id, 'title' => 'تحليل صورة دم كاملة (CBC)'],
                [
                    'doctor_id' => $doctorStaff->id,
                    'report_date' => $yesterday,
                    'lab_name' => 'معمل العيادة التخصصي',
                    'file_path' => 'lab_reports/cbc_' . $clinic->id . '.pdf',
                    'file_name' => 'CBC_Report.pdf',
                    'notes' => 'نسبة الهيموجلوبين 13.8 - كافة المؤشرات طبيعية',
                ]
            );

            // 2. Active Today Appointment (Waiting in Queue)
            Appointment::updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patients[1]->id,
                    'appointment_date' => $today,
                    'start_time' => '11:00:00',
                ],
                [
                    'branch_id' => $branch->id,
                    'clinic_staff_id' => $doctorStaff->id,
                    'service_id' => $createdServices[0]->id,
                    'end_time' => '11:30:00',
                    'status' => 'confirmed',
                    'queue_number' => 2,
                    'queue_status' => 'waiting',
                    'payment_method' => 'card',
                    'payment_status' => 'paid',
                    'paid_amount' => $createdServices[0]->price,
                    'checked_in_at' => Carbon::now()->subMinutes(15),
                ]
            );

            // 3. Active Today Appointment (Called into Doctor Room)
            Appointment::updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patients[2]->id,
                    'appointment_date' => $today,
                    'start_time' => '11:30:00',
                ],
                [
                    'branch_id' => $branch->id,
                    'clinic_staff_id' => $doctorStaff->id,
                    'service_id' => $createdServices[0]->id,
                    'end_time' => '12:00:00',
                    'status' => 'confirmed',
                    'queue_number' => 3,
                    'queue_status' => 'called',
                    'payment_method' => 'cash',
                    'payment_status' => 'unpaid',
                    'checked_in_at' => Carbon::now()->subMinutes(10),
                    'called_in_at' => Carbon::now()->subMinutes(2),
                ]
            );

            // Clinic Persistent Settings in central connection
            $tenantManager->switchCentral();
            if (Schema::hasTable('clinic_settings')) {
                DB::table('clinic_settings')->updateOrInsert(
                    ['clinic_id' => $clinic->id, 'key' => 'general_configuration'],
                    [
                        'value' => json_encode([
                            'tax_rate' => 14,
                            'currency' => 'EGP',
                            'theme' => 'modern',
                            'instant_booking' => true,
                            'slot_duration' => 30,
                            'followup_window_days' => 14,
                        ], JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]
                );
            }

            // Features & Online Payments
            if (Schema::hasTable('features') && Schema::hasTable('clinic_features')) {
                $features = [
                    'online-booking' => 'الحجز الإلكتروني المباشر',
                    'online-payments' => 'الدفع الإلكتروني عبر بطاقات ومحافظ',
                    'video-consultations' => 'الاستشارات المرئية',
                    'smart-queue' => 'الطابور الذكي',
                    'discount-coupons' => 'كوبونات الخصم',
                    'health-tracker' => 'تتبع المؤشرات الحيوية والضغط (Tracker)',
                ];
                foreach ($features as $fKey => $fName) {
                    $feat = \App\Models\Feature::firstOrCreate(['key' => $fKey], [
                        'name' => $fName,
                        'price' => 0,
                        'price_type' => 'monthly',
                        'is_active' => true,
                    ]);
                    \App\Models\ClinicFeature::firstOrCreate([
                        'clinic_id' => $clinic->id,
                        'feature_id' => $feat->id,
                    ], [
                        'price' => 0,
                        'is_enabled' => true,
                        'is_active' => true,
                    ]);
                }
            }

            // Clinic Payment Gateway (Paymob Demo Test)
            if (Schema::hasTable('clinic_payment_gateways')) {
                \App\Models\ClinicPaymentGateway::updateOrCreate(
                    ['clinic_id' => $clinic->id, 'clinic_staff_id' => null],
                    [
                        'gateway_name' => 'paymob',
                        'is_active' => true,
                        'api_key' => 'ZXlKaGJHY2lPaUpTVXpVeE5pSXNJblI1Y0NJNklrcFhWQ0o5LmV5SjBlWEFpT2lKbGJtNWxkQ0lzSW1saGRDSTZNVGN5TmpFMU9UYzJOU3dpYVhOeklqb2laWGh3YVhKbGN5SXNJbTVoYldVaU9pSmthV3hwYm1salgyTnZZbXh2Ym1Wa0lpd2lhWE4wSWpvaU1EUXdOelE1TURVaWZRLkFEZXhSZGFL',
                        'integration_id_card' => '4289104',
                        'integration_id_wallet' => '4289105',
                        'iframe_id' => '841209',
                        'hmac_secret' => 'B4839210984ABFC82910FE' . $clinic->id,
                        'currency' => 'EGP',
                        'extra_settings' => [
                            'cash_collection_enabled' => true,
                            'instapay_enabled' => true,
                        ],
                    ]
                );
            }
        }

        $tenantManager->switchCentral();
        $this->command?->info('✅ Full Demo System Seeding Completed Successfully!');
    }
}
