<?php

namespace Database\Seeders;

use App\Models\AccountDeletionRequest;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Category;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicBilling;
use App\Models\ClinicCoupon;
use App\Models\ClinicFeature;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\ClinicVideo;
use App\Models\ClinicVideoSetting;
use App\Models\DeviceToken;
use App\Models\DoctorAward;
use App\Models\DoctorCertificate;
use App\Models\DoctorPayoutRequest;
use App\Models\Feature;
use App\Models\LabReport;
use App\Models\MedicationRefillRequest;
use App\Models\Package;
use App\Models\Patient;
use App\Models\PatientDispute;
use App\Models\PatientGlobalProfile;
use App\Models\PatientOtp;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Review;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\VideoCall;
use App\Models\VideoCallSchedule;
use App\Models\VideoCategory;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Patient\Models\PatientDependent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $tenantManager->switchCentral();

        $admin = User::first() ?? User::create([
            'name'     => 'islam khaled',
            'email'    => 'islam.hegazy72@gmail.com',
            'phone'    => '01015949894',
            'password' => bcrypt('123456789'),
        ]);

        $specialties = Specialty::all();
        $pediatricsSpecialty = $specialties->firstWhere('slug', 'pediatrics') ?? $specialties->first();
        $dentistrySpecialty  = $specialties->firstWhere('slug', 'dentistry')  ?? $specialties->last();

        $packages = Package::all();
        $basicPkg = $packages->firstWhere('slug', 'basic-monthly') ?? $packages->first();
        $proPkg   = $packages->firstWhere('slug', 'pro-monthly')   ?? $packages->first();
        $entPkg   = $packages->firstWhere('slug', 'enterprise-monthly') ?? $packages->last();

        if (Feature::count() === 0) {
            $this->call(FeatureSeeder::class);
        }
        $allFeatures    = Feature::all();
        $allPermissions = Permission::all();

        // ══════════════════════════════════════════════════════════════════════
        // 1. SEED PATIENT GLOBAL PROFILES (For Workspace Unified Patients)
        // ══════════════════════════════════════════════════════════════════════
        $globalProfilesData = [
            [
                'phone'             => '01011223344',
                'name'              => 'عمر طارق الخولي',
                'email'             => 'omar.kholy@gmail.com',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'password'          => bcrypt('123456789'),
                'birth_date'        => '1992-05-14',
                'age'               => 34,
                'gender'            => 'male',
                'terms_accepted_at' => Carbon::now()->subMonths(8),
                'phone_verified_at' => Carbon::now()->subMonths(8),
            ],
            [
                'phone'             => '01022334455',
                'name'              => 'ياسمين عادل إبراهيم',
                'email'             => 'yasmine.adel@gmail.com',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'password'          => bcrypt('123456789'),
                'birth_date'        => '1996-09-21',
                'age'               => 30,
                'gender'            => 'female',
                'terms_accepted_at' => Carbon::now()->subMonths(7),
                'phone_verified_at' => Carbon::now()->subMonths(7),
            ],
            [
                'phone'             => '01133445566',
                'name'              => 'د. مصطفى كمال الدين',
                'email'             => 'mostafa.kamal@gmail.com',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'password'          => bcrypt('123456789'),
                'birth_date'        => '1988-11-03',
                'age'               => 38,
                'gender'            => 'male',
                'terms_accepted_at' => Carbon::now()->subMonths(6),
                'phone_verified_at' => Carbon::now()->subMonths(6),
            ],
            [
                'phone'             => '01244556677',
                'name'              => 'نورهان سعيد حسني',
                'email'             => 'nourhan.saeed@gmail.com',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'password'          => bcrypt('123456789'),
                'birth_date'        => '2000-02-18',
                'age'               => 26,
                'gender'            => 'female',
                'terms_accepted_at' => Carbon::now()->subMonths(5),
                'phone_verified_at' => Carbon::now()->subMonths(5),
            ],
            [
                'phone'             => '01555667788',
                'name'              => 'كريم عبد الله العطار',
                'email'             => 'kareem.attar@gmail.com',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'password'          => bcrypt('123456789'),
                'birth_date'        => '1994-07-29',
                'age'               => 32,
                'gender'            => 'male',
                'terms_accepted_at' => Carbon::now()->subMonths(4),
                'phone_verified_at' => Carbon::now()->subMonths(4),
            ],
            [
                'phone'             => '01066778899',
                'name'              => 'هبة سامي عبد العزيز',
                'email'             => 'heba.samy@gmail.com',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'password'          => bcrypt('123456789'),
                'birth_date'        => '1990-12-10',
                'age'               => 35,
                'gender'            => 'female',
                'terms_accepted_at' => Carbon::now()->subMonths(3),
                'phone_verified_at' => Carbon::now()->subMonths(3),
            ],
        ];

        $globalProfiles = [];
        foreach ($globalProfilesData as $gpData) {
            $globalProfiles[] = PatientGlobalProfile::firstOrCreate(['phone' => $gpData['phone']], $gpData);
        }

        // ══════════════════════════════════════════════════════════════════════
        // 2. DEFINITION OF THE EXACT 2 CLINICS (WORKSPACE & WHITE LABEL)
        // ══════════════════════════════════════════════════════════════════════
        $clinicsConfig = [
            // ──────────────────────────────────────────────────────────────────
            // CLINIC 1: WORKSPACE CLINIC
            // ──────────────────────────────────────────────────────────────────
            [
                'meta' => [
                    'name'                => 'مجمع الأمل الطبي التخصصي للأطفال',
                    'slug'                => 'elamal-pediatrics',
                    'doctor_name'         => 'د. سارة أحمد حسن',
                    'doctor_phone'        => '01234567890',
                    'doctor_email'        => 'sara.ahmed@gmail.com',
                    'specialty_id'        => $pediatricsSpecialty ? $pediatricsSpecialty->id : 1,
                    'app_type'            => 'workspace',
                    'primary_color'       => '#0284C7',
                    'secondary_color'     => '#E0F2FE',
                    'description'         => 'مجمع طبي متكامل لطب وجراحة الأطفال والحديثي الولادة، وتقديم استشارات التغذية والتطعيمات ومتابعة النمو السليم تحت إشراف نخبة من أساتذة طب الأطفال.',
                    'logo'                => 'logos/elamal_pediatrics.png',
                    'status'              => 'active',
                    'app_store_status'    => null,
                    'google_play_status'  => null,
                    'is_central_tenant'   => true,
                    'database_name'       => config('tenancy.default_tenant_database', 'dlinic_app'),
                    'workspace_short_code'=> 'AMAL01',
                    'workspace_qr_token'  => Str::random(64),
                    'starts_at'           => Carbon::now()->subMonths(6)->toDateString(),
                    'ends_at'             => Carbon::now()->addMonths(6)->toDateString(),
                ],
                'package' => $proPkg,
                // Staff: Exactly 1 Doctor, 1 Nurse, 1 Secretary
                'doctor' => [
                    'name'                     => 'د. سارة أحمد حسن',
                    'phone'                    => '01234567890',
                    'email'                    => 'sara.ahmed@gmail.com',
                    'title'                    => 'استشاري أول طب الأطفال والحديثي الولادة',
                    'specialty'                => 'طب الأطفال والمبتسرين',
                    'medical_syndicate_number' => '148290',
                    'medical_license_number'   => 'ML-2012-8841',
                    'kyc_status'               => 'approved',
                    'kyc_verified_at'          => Carbon::now()->subMonths(6),
                    'avatar'                   => 'avatars/doctors/dr_sara.png',
                    'memberships'              => 'عضو الجمعية المصرية لطب الأطفال وحديثي الولادة، زميل الجمعية الأوروبية لأمراض الأطفال',
                    'locale'                   => 'ar',
                    'theme_mode'               => 'light',
                    'last_login_at'            => Carbon::now()->subMinutes(20),
                    'experience_years'         => 16,
                    'featured_certificate'     => 'دكتوراه طب الأطفال - جامعة القاهرة، وزميل الكلية الملكية البريطانية (MRCPCH)',
                    'bio'                      => 'استشاري طب الأطفال وحديثي الولادة بمستشفيات جامعة القاهرة. خبرة تزيد عن 16 عاماً في رعاية الأطفال والخدج، علاج حساسية الصدر والربو، ومتابعة برامج التغذية والنمو السليم.',
                    'certificates' => [
                        ['name' => 'دكتوراه في طب الأطفال ورعاية المبتسرين', 'institution' => 'كلية الطب - جامعة القاهرة', 'year' => 2012],
                        ['name' => 'زمالة الكلية الملكية لطب الأطفال وصحة الطفل (MRCPCH)', 'institution' => 'لندن - المملكة المتحدة', 'year' => 2015],
                        ['name' => 'دبلوم التغذية العلاجية للأطفال والمراهقين', 'institution' => 'المعهد القومي للتغذية', 'year' => 2018],
                    ],
                    'awards' => [
                        ['title' => 'جائزة التميز الطبي في رعاية حديثي الولادة', 'organization' => 'نقابة أطباء مصر', 'year' => 2020],
                        ['title' => 'وسام التفوق البحثي في علاج حساسية صدر الأطفال', 'organization' => 'الجمعية المصرية لطب الأطفال', 'year' => 2022],
                    ],
                ],
                'nurse' => [
                    'name'                   => 'أ. محمود خالد إبراهيم',
                    'phone'                  => '01098765432',
                    'email'                  => 'nurse.elamal@gmail.com',
                    'title'                  => 'أخصائي تمريض ورعاية أطفال',
                    'medical_license_number' => 'NL-2018-9921',
                    'kyc_status'             => 'approved',
                    'kyc_verified_at'        => Carbon::now()->subMonths(6),
                    'avatar'                 => 'avatars/staff/nurse_1.png',
                    'locale'                 => 'ar',
                    'theme_mode'             => 'light',
                    'last_login_at'          => Carbon::now()->subHours(2),
                ],
                'secretary' => [
                    'name'          => 'أ. نور الهدى محمود',
                    'phone'         => '01187654321',
                    'email'         => 'sec.elamal@gmail.com',
                    'title'         => 'مسؤولة الاستقبال وتنسيق المواعيد',
                    'avatar'        => 'avatars/staff/secretary_1.png',
                    'locale'        => 'ar',
                    'theme_mode'    => 'light',
                    'last_login_at' => Carbon::now()->subMinutes(10),
                ],
                // Exactly 2 Branches
                'branches' => [
                    [
                        'name'            => 'فرع الدقي',
                        'phone'           => '0237612345',
                        'address'         => 'الجيزة - الدقي - شارع مصدق أمام البنك الأهلي المصري',
                        'google_maps_url' => 'https://maps.google.com/?q=30.0384,31.2112',
                        'latitude'        => 30.0384,
                        'longitude'       => 31.2112,
                        'status'          => 'active',
                    ],
                    [
                        'name'            => 'فرع مدينة نصر',
                        'phone'           => '0222748901',
                        'address'         => 'القاهرة - مدينة نصر - 18 شارع الطيران بجوار مستشفى التأمين الصحي',
                        'google_maps_url' => 'https://maps.google.com/?q=30.0612,31.3324',
                        'latitude'        => 30.0612,
                        'longitude'       => 31.3324,
                        'status'          => 'active',
                    ],
                ],
                'categories_and_services' => [
                    [
                        'category' => 'الكشوفات والاستشارات الطبية',
                        'services' => [
                            [
                                'title'              => 'كشف أطفال عام',
                                'price'              => 350.00,
                                'estimated_duration' => 25,
                                'description'        => 'فحص سريري متكامل للطفل وقياس العلامات الحيوية، فحص الصدر والبطن والأذن والأنف.',
                                'instructions'       => 'يرجى إحضار كراسة التطعيمات والتقارير الطبية السابقة للطفل إن وجدت.',
                            ],
                            [
                                'title'              => 'استشارة طبية ومتابعة',
                                'price'              => 150.00,
                                'estimated_duration' => 15,
                                'description'        => 'متابعة نتائج التحاليل الطبية وصرف تعديل الجرعات العلاجية خلال أسبوعين من الكشف.',
                                'instructions'       => 'صالحة خلال 14 يوماً من موعد الكشف الأصلي.',
                            ],
                        ],
                    ],
                    [
                        'category' => 'التغذية والنمو ورعاية المبتسرين',
                        'services' => [
                            [
                                'title'              => 'فحص وتقييم النمو ومعدلات الطول والوزن',
                                'price'              => 400.00,
                                'estimated_duration' => 30,
                                'description'        => 'تقييم شامل لمنحنيات النمو (Growth Charts) وتحديد الاحتياجات الغذائية وعلاج قصر القامة ونقص الوزن.',
                                'instructions'       => 'يُفضل تسجيل جدول الوجبات اليومية للطفل لآخر 3 أيام قبل الزيارة.',
                            ],
                            [
                                'title'              => 'فحص حديثي الولادة والمبتسرين',
                                'price'              => 500.00,
                                'estimated_duration' => 35,
                                'description'        => 'فحص دقيق للرضع حديثي الولادة، قياس نسبة الصفراء بالجلد دون وخز، وتقييم الرضاعة الطبيعية.',
                                'instructions'       => 'يرجى الحضور قبل الموعد بـ 10 دقائق لتهيئة الرضيع للفحص.',
                            ],
                        ],
                    ],
                    [
                        'category' => 'التطعيمات والتحصينات الوقائية',
                        'services' => [
                            [
                                'title'              => 'إعطاء التطعيمات الإضافية والأساسية',
                                'price'              => 300.00,
                                'estimated_duration' => 20,
                                'description'        => 'توفير وإعطاء تطعيمات الروتا، المكورات الرئوية، والجديري المائي مع توثيق كارت التطعيمات الدولي.',
                                'instructions'       => 'التأكد من خلو الطفل من ارتفاع درجة الحرارة يوم التطعيم.',
                            ],
                        ],
                    ],
                ],
                'video_settings' => [
                    'booking_mode'         => 'require_approval',
                    'consultation_fee'     => 350.00,
                    'duration_minutes'     => 25,
                    'payment_window_hours' => 3,
                    'is_enabled'           => true,
                ],
                'app_config' => [
                    'app_name'             => 'مجمع الأمل - Dlinic',
                    'primary_color'        => '#0284C7',
                    'secondary_color'      => '#E0F2FE',
                    'android_package_name' => 'com.dlinic.elamal',
                    'ios_bundle_id'        => 'com.dlinic.elamal.ios',
                    'version'              => '1.0.0',
                    'build_number'         => 1,
                    'status'               => 'published',
                    'store_description'    => 'التطبيق الموحد لمجمع الأمل الطبي التخصصي للأطفال عبر منصة Dlinic الطبية.',
                    'store_keywords'       => 'أطفال, طبيب أطفال, تطعيمات, استشارة أطفال, مجمع الأمل',
                ],
            ],

            // ──────────────────────────────────────────────────────────────────
            // CLINIC 2: WHITE LABEL CLINIC
            // ──────────────────────────────────────────────────────────────────
            [
                'meta' => [
                    'name'                => 'مركز الدكتور أحمد الشريف لجراحة وتجميل الأسنان',
                    'slug'                => 'elsherif-dental-center',
                    'doctor_name'         => 'أ.د. أحمد محمود مصطفى',
                    'doctor_phone'        => '01012345678',
                    'doctor_email'        => 'ahmed.mustafa@gmail.com',
                    'specialty_id'        => $dentistrySpecialty ? $dentistrySpecialty->id : 4,
                    'app_type'            => 'white_label',
                    'primary_color'       => '#0D9488',
                    'secondary_color'     => '#CCFBF1',
                    'description'         => 'أحدث مركز متخصص في زراعة وتجميل الأسنان الرقمية، هوليوود سمايل، تقويم الأسنان الشفاف، وجراحات الفم بالليزر بأحدث التقنيات الألمانية المعتمدة.',
                    'logo'                => 'logos/elsherif_dental.png',
                    'status'              => 'active',
                    'app_store_status'    => 'published',
                    'google_play_status'  => 'published',
                    'is_central_tenant'   => false,
                    'database_name'       => config('tenancy.default_tenant_database', 'dlinic_app'),
                    'starts_at'           => Carbon::now()->subYear()->toDateString(),
                    'ends_at'             => Carbon::now()->addYear()->toDateString(),
                ],
                'package' => $entPkg,
                // Staff: Exactly 1 Doctor, 1 Nurse, 1 Secretary
                'doctor' => [
                    'name'                     => 'أ.د. أحمد محمود مصطفى',
                    'phone'                    => '01012345678',
                    'email'                    => 'ahmed.mustafa@gmail.com',
                    'title'                    => 'أستاذ واستشاري جراحة وتجميل الفم والأسنان',
                    'specialty'                => 'زراعة وتجميل الأسنان وجراحة الفك',
                    'medical_syndicate_number' => '119854',
                    'medical_license_number'   => 'ML-2008-4102',
                    'kyc_status'               => 'approved',
                    'kyc_verified_at'          => Carbon::now()->subMonths(10),
                    'avatar'                   => 'avatars/doctors/dr_ahmed.png',
                    'memberships'              => 'رئيس الجمعية العربية لزراعة الأسنان الرقمية، عضو الأكاديمية الأمريكية لتجميل الأسنان (AACD)',
                    'locale'                   => 'ar',
                    'theme_mode'               => 'light',
                    'last_login_at'            => Carbon::now()->subMinutes(15),
                    'experience_years'         => 22,
                    'featured_certificate'     => 'دكتوراه جراحة الفم والأسنان، وزميل الكونجرس الدولي لزراعة الأسنان (ICOI)',
                    'bio'                      => 'أستاذ جراحة الفم والأسنان بكلية طب الأسنان. رائد في تصميم الابتسامة الرقمية (Digital Smile Design) وزراعة الأسنان الفورية الموجهة بالحاسوب بدون جراحة تقليدية.',
                    'certificates' => [
                        ['name' => 'دكتوراه جراحة الفم وزراعة الأسنان', 'institution' => 'كلية طب الأسنان - جامعة عين شمس', 'year' => 2008],
                        ['name' => 'دبلوم تصميم الابتسامة الرقمية والجراحات المجهرية', 'institution' => 'معهد طب الأسنان التجميلي - فرانكفورت', 'year' => 2014],
                        ['name' => 'زمالة الكونجرس العالمي لزراعة الأسنان (ICOI)', 'institution' => 'الولايات المتحدة الأمريكية', 'year' => 2017],
                    ],
                    'awards' => [
                        ['title' => 'جائزة الابتكار في زراعة الأسنان الرقمية الفورية', 'organization' => 'المؤتمر الدولي لطب الأسنان بدبي (AEEDC)', 'year' => 2021],
                        ['title' => 'درع التميز المهني لأفضل مركز تجميل أسنان رقمي', 'organization' => 'الجمعية العربية لجراحة الفم والأسنان', 'year' => 2023],
                    ],
                ],
                'nurse' => [
                    'name'                   => 'أ. يوسف عادل طه',
                    'phone'                  => '01298765432',
                    'email'                  => 'nurse.elsherif@gmail.com',
                    'title'                  => 'فني تمريض جراحة الفم ومسؤول التعقيم',
                    'medical_license_number' => 'NL-2019-7714',
                    'kyc_status'             => 'approved',
                    'kyc_verified_at'        => Carbon::now()->subMonths(8),
                    'avatar'                 => 'avatars/staff/nurse_2.png',
                    'locale'                 => 'ar',
                    'theme_mode'             => 'light',
                    'last_login_at'          => Carbon::now()->subHours(1),
                ],
                'secretary' => [
                    'name'          => 'أ. مريم مصطفى الجوهري',
                    'phone'         => '01587654321',
                    'email'         => 'sec.elsherif@gmail.com',
                    'title'         => 'مسؤولة العلاقات العامة وتنسيق الحجوزات',
                    'avatar'        => 'avatars/staff/secretary_2.png',
                    'locale'        => 'ar',
                    'theme_mode'    => 'light',
                    'last_login_at' => Carbon::now()->subMinutes(5),
                ],
                // Exactly 2 Branches
                'branches' => [
                    [
                        'name'            => 'فرع المهندسين',
                        'phone'           => '0233456789',
                        'address'         => 'الجيزة - المهندسين - 45 شارع جامعة الدول العربية مجمع الأطباء',
                        'google_maps_url' => 'https://maps.google.com/?q=30.0525,31.2001',
                        'latitude'        => 30.0525,
                        'longitude'       => 31.2001,
                        'status'          => 'active',
                    ],
                    [
                        'name'            => 'فرع التجمع الخامس',
                        'phone'           => '0225167890',
                        'address'         => 'القاهرة الجديدة - التجمع الخامس - شارع التسعين الشمالي مجمع الميديكال بارك',
                        'google_maps_url' => 'https://maps.google.com/?q=30.0245,31.4789',
                        'latitude'        => 30.0245,
                        'longitude'       => 31.4789,
                        'status'          => 'active',
                    ],
                ],
                'categories_and_services' => [
                    [
                        'category' => 'الفحص والتشخيص الرقمي',
                        'services' => [
                            [
                                'title'              => 'كشف واستشارة أسنان مع أشعة بانوراما رقمية',
                                'price'              => 300.00,
                                'estimated_duration' => 20,
                                'description'        => 'فحص شامل بالسوفتوير ثلاثي الأبعاد مع تصوير أشعة رقمية بدقة عالية للأسنان والفكين.',
                                'instructions'       => 'لا يتطلب أي تحضيرات مسبقة قبل الفحص.',
                            ],
                        ],
                    ],
                    [
                        'category' => 'العلاج التحفظي والتجميلي',
                        'services' => [
                            [
                                'title'              => 'حشو ضوئي تجميلي بالليزر (سن واحد)',
                                'price'              => 750.00,
                                'estimated_duration' => 40,
                                'description'        => 'إزالة التسوس بدقة وحشو نانوي ليزري تجميلي مطابق تماماً للون ومظهر السن الطبيعي.',
                                'instructions'       => 'تجنب تناول المشروبات الساخنة جداً أو المثلجة لمدة ساعتين بعد الجلسة.',
                            ],
                            [
                                'title'              => 'تنظيف جير وتلميع الأسنان بجهاز الألتراسونيك',
                                'price'              => 600.00,
                                'estimated_duration' => 30,
                                'description'        => 'إزالة الترسبات الجيرية الصعبة حول اللثة وتلميع طبقة المينا لإعادة الإشراقة الطبيعية.',
                                'instructions'       => 'ينصح بتجنب الشاي والقهوة والمشروبات الداكنة لبقية اليوم.',
                            ],
                            [
                                'title'              => 'جلسة تبييض الأسنان بالليزر (Zoom 4)',
                                'price'              => 2800.00,
                                'estimated_duration' => 60,
                                'description'        => 'أحدث أجهزة التبييض البارد لتفتيح لون الأسنان حتى 8 درجات في جلسة واحدة بأمان تام.',
                                'instructions'       => 'الالتزام بنظام غذائي أبيض (تجنب الأطعمة الملونة) لمدة 48 ساعة بعد التبييض.',
                            ],
                        ],
                    ],
                    [
                        'category' => 'جراحة وزراعة الأسنان',
                        'services' => [
                            [
                                'title'              => 'زراعة سن ألماني فوري (شامل التاج الزركوني)',
                                'price'              => 11500.00,
                                'estimated_duration' => 60,
                                'description'        => 'غرسة تيتانيوم ألمانية معتمدة بنسبة نجاح 99% مع تركيب تاج زركوني فائق الجودة وضمان موثق.',
                                'instructions'       => 'إجراء أشعة مقطعية ثلاثية الأبعاد (CBCT) قبل موعد الجلسة لتحديد القياسات بدقة.',
                            ],
                        ],
                    ],
                ],
                'video_settings' => [
                    'booking_mode'         => 'auto_confirm',
                    'consultation_fee'     => 400.00,
                    'duration_minutes'     => 30,
                    'payment_window_hours' => 2,
                    'is_enabled'           => true,
                ],
                'app_config' => [
                    'app_name'             => 'عيادات د. أحمد الشريف للأسنان',
                    'primary_color'        => '#0D9488',
                    'secondary_color'      => '#CCFBF1',
                    'android_package_name' => 'com.elsherif.dental',
                    'ios_bundle_id'        => 'com.elsherif.dental.ios',
                    'version'              => '1.2.0',
                    'build_number'         => 12,
                    'status'               => 'published',
                    'google_play_url'      => 'https://play.google.com/store/apps/details?id=com.elsherif.dental',
                    'app_store_url'        => 'https://apps.apple.com/app/id1658492011',
                    'store_description'    => 'التطبيق الرسمي المعتمد لمركز الأستاذ الدكتور أحمد الشريف لجراحة وتجميل الأسنان. احجز موعدك، تواصل مع الطبيب، واستعرض ملفك وعروض المركز الحصرية.',
                    'store_keywords'       => 'أسنان, زراعة أسنان, دكتور أسنان, تجميل الأسنان, تبييض الأسنان, الشريف دنتل',
                ],
            ],
        ];

        // ══════════════════════════════════════════════════════════════════════
        // 3. LOOP AND SEED BOTH CLINICS AND ALL RELATED TABLES
        // ══════════════════════════════════════════════════════════════════════
        foreach ($clinicsConfig as $cIndex => $cfg) {
            $tenantManager->switchCentral();

            // Create Clinic in Central Database
            $clinic = Clinic::create(array_merge($cfg['meta'], [
                'user_id' => $admin->id,
            ]));

            // Seed Central Clinic Policies
            DB::connection('central')->table('clinic_policies')->insert([
                [
                    'clinic_id'           => $clinic->id,
                    'type'                => 'terms',
                    'title'               => 'الشروط والأحكام والموافقة الطبية - ' . $clinic->name,
                    'content'             => "مرحباً بكم في {$clinic->name}.\n1. يرجى الحضور قبل الموعد بـ 15 دقيقة لإتمام الفحص.\n2. المواعيد ملزمة ويتاح الإلغاء أو إعادة الجدولة قبل 12 ساعة من الموعد.\n3. الروشتات الصادرة موثقة ومعتمدة برمز QR الإلكتروني.",
                    'updated_by_staff_id' => null,
                    'created_at'          => Carbon::now(),
                    'updated_at'          => Carbon::now(),
                ],
                [
                    'clinic_id'           => $clinic->id,
                    'type'                => 'privacy',
                    'title'               => 'سياسة الخصوصية وأمان السجلات الصحية - ' . $clinic->name,
                    'content'             => "نلتزم في {$clinic->name} بالحفاظ على السرية التامة لملفات المرضى والتحاليل والأشعة الطبية وفق معايير الأمان الدولية المشددة.",
                    'updated_by_staff_id' => null,
                    'created_at'          => Carbon::now(),
                    'updated_at'          => Carbon::now(),
                ],
            ]);

            // Switch to Tenant Database (dlinic_app) and ensure schema is migrated
            $dbName = $clinic->getDatabaseName();
            if (config('database.default') !== 'sqlite') {
                DB::connection('central')->statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }

            if ($cIndex === 0) {
                $tenantManager->switchDatabase($dbName);
                Artisan::call('migrate:fresh', [
                    '--database' => 'tenant',
                    '--path'     => 'database/migrations/tenant',
                    '--force'    => true,
                ]);
            } else {
                $tenantManager->switchDatabase($dbName);
                Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path'     => 'database/migrations/tenant',
                    '--force'    => true,
                ]);
            }

            // ── Sync Permissions to Tenant Database ──────────────────
            $centralPerms = DB::connection('central')->table('permissions')->get();
            if ($centralPerms->isNotEmpty()) {
                $rows = $centralPerms->map(fn($p) => (array) $p)->toArray();
                DB::connection('tenant')->table('permissions')->upsert($rows, ['id'], ['key', 'name', 'description', 'is_active', 'feature_id']);
            }
            $tenantPermissions = Permission::all();

            // ── Roles & Permissions ──────────────────────────────────
            $doctorRole = Role::create([
                'clinic_id'  => $clinic->id,
                'name'       => 'طبيب معالج واستشاري رئيسي',
                'is_default' => true,
            ]);
            $doctorRole->permissions()->sync($tenantPermissions->pluck('id'));

            $nurseRole = Role::create([
                'clinic_id'  => $clinic->id,
                'name'       => 'هيئة التمريض والرعاية الطبية',
                'is_default' => false,
            ]);
            $nurseRole->permissions()->sync(
                $tenantPermissions->whereIn('key', ['view_patients', 'manage_appointments', 'check_in_patient', 'view_own_schedule'])->pluck('id')
            );

            $secRole = Role::create([
                'clinic_id'  => $clinic->id,
                'name'       => 'سكرتارية واستقبال',
                'is_default' => false,
            ]);
            $secRole->permissions()->sync(
                $tenantPermissions->whereIn('key', [
                    'view_patients', 'manage_patients', 'manage_appointments', 'confirm_appointments',
                    'cancel_appointments', 'check_in_patient', 'manage_chat',
                    'manage_billing', 'view_payments'
                ])->pluck('id')
            );

            // ── Staff Members (Exactly 1 Doctor, 1 Nurse, 1 Secretary) ─
            $doctorStaff = ClinicStaff::create([
                'clinic_id'                => $clinic->id,
                'role_id'                  => $doctorRole->id,
                'staff_type'               => 'doctor',
                'name'                     => $cfg['doctor']['name'],
                'phone'                    => $cfg['doctor']['phone'],
                'email'                    => $cfg['doctor']['email'],
                'title'                    => $cfg['doctor']['title'],
                'specialty'                => $cfg['doctor']['specialty'],
                'medical_syndicate_number' => $cfg['doctor']['medical_syndicate_number'] ?? null,
                'medical_license_number'   => $cfg['doctor']['medical_license_number'] ?? null,
                'kyc_status'               => $cfg['doctor']['kyc_status'] ?? 'approved',
                'kyc_verified_at'          => $cfg['doctor']['kyc_verified_at'] ?? now(),
                'avatar'                   => $cfg['doctor']['avatar'] ?? null,
                'memberships'              => $cfg['doctor']['memberships'] ?? null,
                'locale'                   => $cfg['doctor']['locale'] ?? 'ar',
                'theme_mode'               => $cfg['doctor']['theme_mode'] ?? 'light',
                'last_login_at'            => $cfg['doctor']['last_login_at'] ?? null,
                'experience_years'         => $cfg['doctor']['experience_years'],
                'featured_certificate'     => $cfg['doctor']['featured_certificate'],
                'bio'                      => $cfg['doctor']['bio'],
                'password'                 => bcrypt('123456789'),
                'is_active'                => true,
            ]);

            $nurseStaff = ClinicStaff::create([
                'clinic_id'              => $clinic->id,
                'role_id'                => $nurseRole->id,
                'staff_type'             => 'nurse',
                'name'                   => $cfg['nurse']['name'],
                'phone'                  => $cfg['nurse']['phone'],
                'email'                  => $cfg['nurse']['email'],
                'title'                  => $cfg['nurse']['title'],
                'medical_license_number' => $cfg['nurse']['medical_license_number'] ?? null,
                'kyc_status'             => $cfg['nurse']['kyc_status'] ?? 'approved',
                'kyc_verified_at'        => $cfg['nurse']['kyc_verified_at'] ?? now(),
                'avatar'                 => $cfg['nurse']['avatar'] ?? null,
                'locale'                 => $cfg['nurse']['locale'] ?? 'ar',
                'theme_mode'             => $cfg['nurse']['theme_mode'] ?? 'light',
                'last_login_at'          => $cfg['nurse']['last_login_at'] ?? null,
                'password'               => bcrypt('123456789'),
                'is_active'              => true,
            ]);

            $secretaryStaff = ClinicStaff::create([
                'clinic_id'     => $clinic->id,
                'role_id'       => $secRole->id,
                'staff_type'    => 'secretary',
                'name'          => $cfg['secretary']['name'],
                'phone'         => $cfg['secretary']['phone'],
                'email'         => $cfg['secretary']['email'],
                'title'         => $cfg['secretary']['title'],
                'avatar'        => $cfg['secretary']['avatar'] ?? null,
                'locale'        => $cfg['secretary']['locale'] ?? 'ar',
                'theme_mode'    => $cfg['secretary']['theme_mode'] ?? 'light',
                'last_login_at' => $cfg['secretary']['last_login_at'] ?? null,
                'password'      => bcrypt('123456789'),
                'is_active'     => true,
            ]);

            // Staff OTPs (Password reset simulation)
            PatientOtp::create([
                'staff_id'   => $doctorStaff->id,
                'purpose'    => 'password_reset',
                'phone'      => $doctorStaff->phone,
                'code'       => (string) rand(1000, 9999),
                'expires_at' => Carbon::now()->addMinutes(15),
                'is_used'    => false,
            ]);

            // ── Doctor Certificates & Awards ─────────────────────────
            foreach ($cfg['doctor']['certificates'] as $cert) {
                DoctorCertificate::create([
                    'clinic_id'       => $clinic->id,
                    'clinic_staff_id' => $doctorStaff->id,
                    'name'            => $cert['name'],
                    'institution'     => $cert['institution'],
                    'year'            => $cert['year'],
                ]);
            }

            foreach ($cfg['doctor']['awards'] as $awd) {
                DoctorAward::create([
                    'clinic_id'       => $clinic->id,
                    'clinic_staff_id' => $doctorStaff->id,
                    'title'           => $awd['title'],
                    'organization'    => $awd['organization'],
                    'year'            => $awd['year'],
                ]);
            }

            // ── Exactly 2 Branches ───────────────────────────────────
            $branches = [];
            foreach ($cfg['branches'] as $bIndex => $bData) {
                $branch = Branch::create(array_merge($bData, [
                    'clinic_id' => $clinic->id,
                ]));
                $branches[] = $branch;

                // Assign all 3 staff members to both branches
                $branch->staff()->sync([$doctorStaff->id, $nurseStaff->id, $secretaryStaff->id]);
            }

            // ── Schedules: Single Shift & Double Shifts ──────────────
            // User requirement: "والشيفتات اعمل ايام شيفت واحد وايام شيفتين"
            // Branch 1:
            //   - Saturday: 2 SHIFTS (Morning 10:00-14:00 & Evening 18:00-22:00)
            //   - Sunday:   1 SHIFT  (Evening 16:00-22:00)
            //   - Monday:   2 SHIFTS (Morning 10:00-14:00 & Evening 18:00-22:00)
            //   - Tuesday:  1 SHIFT  (Evening 16:00-22:00)
            // Branch 2:
            //   - Wednesday: 2 SHIFTS (Morning 10:00-14:00 & Evening 18:00-22:00)
            //   - Thursday:  1 SHIFT  (Evening 15:00-21:00)

            // Branch 1 Schedules:
            // Saturday Shift 1 (Morning)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'saturday',
                'start_time'      => '10:00:00',
                'end_time'        => '14:00:00',
                'slot_duration'   => 30,
                'capacity'        => 8,
                'is_active'       => true,
            ]);
            // Saturday Shift 2 (Evening)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'saturday',
                'start_time'      => '18:00:00',
                'end_time'        => '22:00:00',
                'slot_duration'   => 30,
                'capacity'        => 8,
                'is_active'       => true,
            ]);
            // Sunday (Single Shift)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'sunday',
                'start_time'      => '16:00:00',
                'end_time'        => '22:00:00',
                'slot_duration'   => 30,
                'capacity'        => 12,
                'is_active'       => true,
            ]);
            // Monday Shift 1 (Morning)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'monday',
                'start_time'      => '10:00:00',
                'end_time'        => '14:00:00',
                'slot_duration'   => 30,
                'capacity'        => 8,
                'is_active'       => true,
            ]);
            // Monday Shift 2 (Evening)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'monday',
                'start_time'      => '18:00:00',
                'end_time'        => '22:00:00',
                'slot_duration'   => 30,
                'capacity'        => 8,
                'is_active'       => true,
            ]);
            // Tuesday (Single Shift)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'tuesday',
                'start_time'      => '16:00:00',
                'end_time'        => '22:00:00',
                'slot_duration'   => 30,
                'capacity'        => 12,
                'is_active'       => true,
            ]);

            // Branch 2 Schedules:
            // Wednesday Shift 1 (Morning)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[1]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'wednesday',
                'start_time'      => '10:00:00',
                'end_time'        => '14:00:00',
                'slot_duration'   => 30,
                'capacity'        => 8,
                'is_active'       => true,
            ]);
            // Wednesday Shift 2 (Evening)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[1]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'wednesday',
                'start_time'      => '18:00:00',
                'end_time'        => '22:00:00',
                'slot_duration'   => 30,
                'capacity'        => 8,
                'is_active'       => true,
            ]);
            // Thursday (Single Shift)
            Schedule::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[1]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'day_of_week'     => 'thursday',
                'start_time'      => '15:00:00',
                'end_time'        => '21:00:00',
                'slot_duration'   => 30,
                'capacity'        => 12,
                'is_active'       => true,
            ]);

            // ── Schedule Exceptions (Holidays / Closed Days) ─────────
            ScheduleException::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[0]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'date'            => Carbon::now()->addDays(12)->toDateString(),
                'is_closed'       => true,
                'start_time'      => null,
                'end_time'        => null,
                'capacity'        => null,
                'reason'          => 'إجازة رسمية بمناسبة العيد القومي - المركز مغلق بالكامل.',
            ]);
            ScheduleException::create([
                'clinic_id'       => $clinic->id,
                'branch_id'       => $branches[1]->id,
                'clinic_staff_id' => $doctorStaff->id,
                'date'            => Carbon::now()->addDays(18)->toDateString(),
                'is_closed'       => false,
                'start_time'      => '19:00:00',
                'end_time'        => '22:00:00',
                'capacity'        => 6,
                'reason'          => 'تعديل موعد عمل العيادة لحضور الطبيب مؤتمراً طبياً دولياً.',
            ]);

            // ── Categories & Services ────────────────────────────────
            $allServices = [];
            foreach ($cfg['categories_and_services'] as $catData) {
                $category = Category::create([
                    'clinic_id' => $clinic->id,
                    'name'      => $catData['category'],
                ]);

                foreach ($catData['services'] as $srvData) {
                    $service = Service::create([
                        'clinic_id'          => $clinic->id,
                        'branch_id'          => null, // Available across all branches
                        'category_id'        => $category->id,
                        'title'              => $srvData['title'],
                        'price'              => $srvData['price'],
                        'estimated_duration' => $srvData['estimated_duration'],
                        'description'        => $srvData['description'],
                        'instructions'       => $srvData['instructions'],
                        'is_active'          => true,
                    ]);
                    $allServices[] = $service;
                }
            }

            // ── Clinic Appointment Settings ──────────────────────────
            ClinicAppointmentSetting::create([
                'clinic_id'                => $clinic->id,
                'is_time_slot_enabled'     => true,
                'preparation_instructions' => ClinicAppointmentSetting::defaultPreparationInstructions(),
            ]);

            // ── Clinic Video Settings & Video Call Schedules ─────────
            ClinicVideoSetting::create(array_merge($cfg['video_settings'], [
                'clinic_id' => $clinic->id,
            ]));

            // Video call availability slots
            $videoDays = $clinic->app_type === 'workspace' ? ['saturday', 'monday', 'wednesday'] : ['sunday', 'tuesday', 'thursday'];
            foreach ($videoDays as $vDay) {
                VideoCallSchedule::create([
                    'clinic_id'       => $clinic->id,
                    'clinic_staff_id' => $doctorStaff->id,
                    'day_of_week'     => $vDay,
                    'start_time'      => '14:00:00',
                    'end_time'        => '16:00:00',
                    'slot_duration'   => $cfg['video_settings']['duration_minutes'],
                    'is_active'       => true,
                ]);
            }

            // ── Clinic App Config ────────────────────────────────────
            ClinicApp::create(array_merge($cfg['app_config'], [
                'clinic_id' => $clinic->id,
            ]));

            // ── Clinic Billing (Platform Subscriptions) ──────────────
            $pkg = $cfg['package'];
            $discountPercent = $cIndex === 0 ? 15.00 : 20.00;
            $gross = $pkg ? ($pkg->price * 12) : 10000.00;
            $discountAmount = $gross * ($discountPercent / 100);
            $net = $gross - $discountAmount;

            ClinicBilling::create([
                'clinic_id'        => $clinic->id,
                'package_id'       => $pkg ? $pkg->id : 1,
                'amount'           => $net,
                'billing_cycle'    => 'yearly',
                'starts_at'        => Carbon::now()->subMonths(3)->toDateString(),
                'ends_at'          => Carbon::now()->addMonths(9)->toDateString(),
                'auto_renew'       => true,
                'months_count'     => 12,
                'discount_percent' => $discountPercent,
                'discount_amount'  => $discountAmount,
                'gross_amount'     => $gross,
                'net_amount'       => $net,
                'payment_status'   => 'paid',
            ]);

            // ── Clinic Features (Enabled Feature Flags) ──────────────
            foreach ($allFeatures as $feature) {
                ClinicFeature::create([
                    'clinic_id'   => $clinic->id,
                    'feature_id'  => $feature->id,
                    'is_enabled'  => $feature->key === 'white-label-app' ? ($clinic->app_type === 'white_label') : true,
                    'price'       => $feature->price,
                    'enabled_at'  => Carbon::now()->subMonths(3),
                    'disabled_at' => null,
                    'notes'       => 'ميزة مفعّلة تلقائياً ضمن باقة الاشتراك السنوية.',
                ]);
            }

            // ── Clinic Policies (Tenant DB) ──────────────────────────
            DB::connection('tenant')->table('clinic_policies')->insert([
                [
                    'clinic_id'           => $clinic->id,
                    'type'                => 'terms',
                    'title'               => 'الشروط والأحكام وميثاق الرعاية الطبية - ' . $clinic->name,
                    'content'             => "أهلاً بكم في {$clinic->name} بإشراف {$clinic->doctor_name}.\n1. يرجى الحضور قبل الموعد بـ 15 دقيقة لإتمام القياسات الأولية.\n2. إلغاء الموعد متاح مجاناً قبل الموعد المحدد بـ 12 ساعة.\n3. الروشتات الإلكترونية الصادرة موثقة ومعتمدة قانونياً وطبياً.",
                    'updated_by_staff_id' => $doctorStaff->id,
                    'created_at'          => Carbon::now(),
                    'updated_at'          => Carbon::now(),
                ],
                [
                    'clinic_id'           => $clinic->id,
                    'type'                => 'privacy',
                    'title'               => 'سياسة الخصوصية وأمان السجلات الصحية - ' . $clinic->name,
                    'content'             => "نلتزم في {$clinic->name} بالحفاظ على السرية التامة لملف طفلك الطبي/سجلات الأسنان والأشعات الرقمية، ولا يتم مشاركتها إلا بموافقة صريحة من المريض أو ولي الأمر.",
                    'updated_by_staff_id' => $doctorStaff->id,
                    'created_at'          => Carbon::now(),
                    'updated_at'          => Carbon::now(),
                ],
            ]);

            // ── Patients ─────────────────────────────────────────────
            // Workspace clinic: Patients linked to global profiles
            // White-label clinic: Independent patients (global_profile_id = null)
            $patients = [];
            if ($clinic->app_type === 'workspace') {
                foreach ($globalProfiles as $gp) {
                    $patient = Patient::create([
                        'clinic_id'         => $clinic->id,
                        'name'              => $gp->name,
                        'phone'             => $gp->phone,
                        'email'             => $gp->email,
                        'locale'            => 'ar',
                        'theme_mode'        => 'light',
                        'birth_date'        => $gp->birth_date,
                        'gender'            => $gp->gender,
                        'age'               => $gp->age,
                        'notes'             => 'مريض مسجل عبر تطبيق Dlinic الموحد.',
                        'password'          => $gp->password,
                        'phone_verified_at' => $gp->phone_verified_at,
                        'global_profile_id' => $gp->id,
                    ]);
                    $patients[] = $patient;

                    // OTP registration record
                    PatientOtp::create([
                        'patient_id' => $patient->id,
                        'purpose'    => 'registration',
                        'phone'      => $patient->phone,
                        'code'       => (string) rand(1000, 9999),
                        'expires_at' => Carbon::now()->subMonths(1),
                        'is_used'    => true,
                    ]);
                }
            } else {
                $whiteLabelPatientsData = [
                    ['name' => 'طارق عبد الفتاح المنشاوي', 'phone' => '01099887766', 'email' => 'tarek.menshawy@gmail.com', 'birth_date' => '1985-03-12', 'gender' => 'male', 'age' => 41],
                    ['name' => 'دينا حسام الدين الشافعي', 'phone' => '01188776655', 'email' => 'dina.shafey@gmail.com', 'birth_date' => '1993-08-25', 'gender' => 'female', 'age' => 33],
                    ['name' => 'شريف مصطفى غنيم', 'phone' => '01277665544', 'email' => 'sherif.ghoneim@gmail.com', 'birth_date' => '1979-11-15', 'gender' => 'male', 'age' => 47],
                    ['name' => 'رانيا عادل الملاح', 'phone' => '01566554433', 'email' => 'rania.mallah@gmail.com', 'birth_date' => '1998-04-09', 'gender' => 'female', 'age' => 28],
                    ['name' => 'م. حازم سمير الشناوي', 'phone' => '01055443322', 'email' => 'hazem.chennawy@gmail.com', 'birth_date' => '1991-01-30', 'gender' => 'male', 'age' => 35],
                    ['name' => 'داليا محمود الكردي', 'phone' => '01144332211', 'email' => 'dalia.kordy@gmail.com', 'birth_date' => '1987-06-18', 'gender' => 'female', 'age' => 39],
                ];

                foreach ($whiteLabelPatientsData as $pData) {
                    $patient = Patient::create([
                        'clinic_id'         => $clinic->id,
                        'name'              => $pData['name'],
                        'phone'             => $pData['phone'],
                        'email'             => $pData['email'],
                        'locale'            => 'ar',
                        'theme_mode'        => 'light',
                        'birth_date'        => $pData['birth_date'],
                        'gender'            => $pData['gender'],
                        'age'               => $pData['age'],
                        'notes'             => 'مريض خاص بالمركز عبر التطبيق المستقل.',
                        'password'          => bcrypt('123456789'),
                        'phone_verified_at' => Carbon::now()->subMonths(2),
                        'global_profile_id' => null, // Independent for white-label
                    ]);
                    $patients[] = $patient;

                    // OTP registration record
                    PatientOtp::create([
                        'patient_id' => $patient->id,
                        'purpose'    => 'registration',
                        'phone'      => $patient->phone,
                        'code'       => (string) rand(1000, 9999),
                        'expires_at' => Carbon::now()->subMonths(2),
                        'is_used'    => true,
                    ]);
                }
            }

            // ── Appointments, Payments & Reviews ─────────────────────
            $appointmentSpecs = [
                // Completed past appointments
                ['days' => -10, 'start' => '11:00:00', 'end' => '11:30:00', 'status' => 'completed', 'branch' => 0, 'service' => 0, 'patient' => 0, 'rating' => 5, 'review' => 'ما شاء الله دكتور قمة في الذوق والاحترافية، الشرح وافي والفحص في غاية الدقة.'],
                ['days' => -8,  'start' => '12:00:00', 'end' => '12:30:00', 'status' => 'completed', 'branch' => 0, 'service' => 1, 'patient' => 1, 'rating' => 5, 'review' => 'استقبال ممتاز وتنظيم للمواعيد رائع بدون أي تأخير، شكراً جزيلاً لطاقم العمل.'],
                ['days' => -6,  'start' => '18:30:00', 'end' => '19:00:00', 'status' => 'completed', 'branch' => 1, 'service' => 0, 'patient' => 2, 'rating' => 4, 'review' => 'تجربة ممتازة وتعقيم عالي الجودة، الدكتور طمأنني جداً والخطة العلاجية ممتازة.'],
                ['days' => -4,  'start' => '19:30:00', 'end' => '20:00:00', 'status' => 'completed', 'branch' => 1, 'service' => 2, 'patient' => 3, 'rating' => 5, 'review' => 'أفضل عيادة تعاملت معها، اهتمام فائق بكل التفاصيل ومتابعة بعد الكشف هاتفياً.'],
                ['days' => -2,  'start' => '16:30:00', 'end' => '17:00:00', 'status' => 'completed', 'branch' => 0, 'service' => 1, 'patient' => 4, 'rating' => 5, 'review' => 'رعاية متكاملة ونظافة استثنائية، بارك الله فيكم.'],

                // Upcoming Confirmed Appointments
                ['days' => 1,   'start' => '11:00:00', 'end' => '11:30:00', 'status' => 'confirmed', 'branch' => 0, 'service' => 0, 'patient' => 0],
                ['days' => 2,   'start' => '18:30:00', 'end' => '19:00:00', 'status' => 'confirmed', 'branch' => 0, 'service' => 1, 'patient' => 1],
                ['days' => 3,   'start' => '16:30:00', 'end' => '17:00:00', 'status' => 'confirmed', 'branch' => 1, 'service' => 2, 'patient' => 2],
                ['days' => 4,   'start' => '19:00:00', 'end' => '19:30:00', 'status' => 'confirmed', 'branch' => 1, 'service' => 0, 'patient' => 3],

                // Pending Appointments
                ['days' => 5,   'start' => '12:00:00', 'end' => '12:30:00', 'status' => 'pending',   'branch' => 0, 'service' => 1, 'patient' => 4],
                ['days' => 6,   'start' => '20:00:00', 'end' => '20:30:00', 'status' => 'pending',   'branch' => 1, 'service' => 2, 'patient' => 5],

                // Cancelled Appointment
                ['days' => 7,   'start' => '17:00:00', 'end' => '17:30:00', 'status' => 'cancelled', 'branch' => 0, 'service' => 0, 'patient' => 5, 'rejection_reason' => 'اعتذار المريض لظروف سفر طارئة وتم التنسيق لإعادة الحجز لاحقاً.'],
            ];

            foreach ($appointmentSpecs as $aIndex => $spec) {
                $targetBranch  = $branches[$spec['branch']] ?? $branches[0];
                $targetService = $allServices[$spec['service']] ?? $allServices[0];
                $targetPatient = $patients[$spec['patient']] ?? $patients[0];

                $aptDate = Carbon::now()->addDays($spec['days'])->toDateString();

                $isCompleted = ($spec['status'] === 'completed');
                $isConfirmed = ($spec['status'] === 'confirmed');
                $isCancelled = ($spec['status'] === 'cancelled');

                $appointment = Appointment::create([
                    'clinic_id'               => $clinic->id,
                    'branch_id'               => $targetBranch->id,
                    'patient_id'              => $targetPatient->id,
                    'clinic_staff_id'         => $doctorStaff->id,
                    'service_id'              => $targetService->id,
                    'consultation_type'       => 'in_clinic',
                    'appointment_date'        => $aptDate,
                    'start_time'              => $spec['start'],
                    'end_time'                => $spec['end'],
                    'status'                  => $spec['status'],
                    'queue_number'            => $isCompleted ? ($aIndex + 1) : ($isConfirmed ? ($aIndex + 1) : null),
                    'queue_status'            => $isCompleted ? 'served' : ($isCancelled ? 'cancelled' : 'waiting'),
                    'checked_in_at'           => $isCompleted ? Carbon::parse($aptDate . ' ' . $spec['start'])->subMinutes(12) : null,
                    'called_in_at'            => $isCompleted ? Carbon::parse($aptDate . ' ' . $spec['start']) : null,
                    'served_at'               => $isCompleted ? Carbon::parse($aptDate . ' ' . $spec['end']) : null,
                    'payment_method'          => $isCompleted ? ($aIndex % 2 === 0 ? 'card' : 'cash') : ($isConfirmed ? 'card' : 'cash'),
                    'payment_status'          => ($isCompleted || $isConfirmed) ? 'paid' : ($isCancelled ? 'refunded' : 'unpaid'),
                    'paid_amount'             => ($isCompleted || $isConfirmed) ? $targetService->price : 0.00,
                    'deposit_amount'          => 0.00,
                    'remaining_amount'        => 0.00,
                    'is_followup'             => ($spec['service'] === 1),
                    'payment_deadline_at'     => $spec['status'] === 'pending' ? Carbon::now()->addHours(6) : null,
                    'confirmed_by_patient_at' => $isConfirmed ? Carbon::now()->subHours(4) : null,
                    'cancellation_category'   => $isCancelled ? 'patient_request' : null,
                    'cancellation_reason'     => $isCancelled ? ($spec['rejection_reason'] ?? 'اعتذار المريض لظروف سفر طارئة') : null,
                    'cancelled_at'            => $isCancelled ? Carbon::now()->subDays(1) : null,
                    'notes'                   => 'حجز إلكتروني عبر التطبيق - ' . $targetService->title,
                    'rejection_reason'        => $spec['rejection_reason'] ?? null,
                ]);

                // Payments for completed and confirmed appointments
                if (in_array($spec['status'], ['completed', 'confirmed'])) {
                    $payMethod = ($spec['status'] === 'completed' && $aIndex % 2 === 1) ? 'cash' : 'card';
                    Payment::create([
                        'clinic_id'        => $clinic->id,
                        'appointment_id'   => $appointment->id,
                        'patient_id'       => $targetPatient->id,
                        'amount'           => $targetService->price,
                        'currency'         => 'EGP',
                        'payment_method'   => $payMethod,
                        'gateway_name'     => 'paymob',
                        'paymob_order_id'  => 'PMB-' . $clinic->id . '-' . $appointment->id . '-' . rand(10000, 99999),
                        'transaction_id'   => 'TXN-' . rand(10000000, 99999999),
                        'status'           => $spec['status'] === 'completed' ? 'paid' : (rand(0, 1) ? 'paid' : 'pending'),
                        'paid_at'          => $spec['status'] === 'completed' ? Carbon::parse($aptDate . ' ' . $spec['start']) : Carbon::now(),
                    ]);
                }

                // Reviews for completed appointments
                if ($spec['status'] === 'completed' && isset($spec['rating'])) {
                    Review::create([
                        'appointment_id'  => $appointment->id,
                        'patient_id'      => $targetPatient->id,
                        'clinic_id'       => $clinic->id,
                        'rating'          => $spec['rating'],
                        'comment'         => $spec['review'],
                        'is_published'    => true,
                        'moderation_note' => null,
                    ]);
                }
            }

            // ── Video Calls (Teleconsultations) ──────────────────────
            VideoCall::create([
                'clinic_id'        => $clinic->id,
                'clinic_staff_id'  => $doctorStaff->id,
                'patient_id'       => $patients[0]->id,
                'patient_name'     => $patients[0]->name,
                'patient_phone'    => $patients[0]->phone,
                'booked_by_type'   => 'patient',
                'booked_by_id'     => $patients[0]->id,
                'call_date'        => Carbon::now()->subDays(3)->toDateString(),
                'start_time'       => '14:00:00',
                'end_time'         => '14:30:00',
                'room_id'          => 'ROOM-' . $clinic->id . '-001',
                'call_token'       => Str::random(32),
                'status'           => 'ended',
                'call_status'      => 'completed',
                'payment_status'   => 'paid',
                'refund_status'    => 'none',
                'paid_amount'      => $cfg['video_settings']['consultation_fee'],
                'payment_reference'=> 'VID-TXN-101',
                'started_at'       => Carbon::now()->subDays(3)->setTime(14, 2),
                'ended_at'         => Carbon::now()->subDays(3)->setTime(14, 28),
            ]);

            VideoCall::create([
                'clinic_id'           => $clinic->id,
                'clinic_staff_id'     => $doctorStaff->id,
                'patient_id'          => $patients[1]->id,
                'patient_name'        => $patients[1]->name,
                'patient_phone'       => $patients[1]->phone,
                'booked_by_type'      => 'patient',
                'booked_by_id'        => $patients[1]->id,
                'call_date'           => Carbon::now()->addDays(2)->toDateString(),
                'start_time'          => '15:00:00',
                'end_time'            => '15:30:00',
                'room_id'             => 'ROOM-' . $clinic->id . '-002',
                'call_token'          => Str::random(32),
                'status'              => 'scheduled',
                'call_status'         => 'confirmed',
                'payment_status'      => 'paid',
                'refund_status'       => 'none',
                'paid_amount'         => $cfg['video_settings']['consultation_fee'],
                'payment_reference'   => 'VID-TXN-102',
                'payment_deadline_at' => Carbon::now()->addDay(),
            ]);

            // ── Chat Conversations & Messages ────────────────────────
            $chatData = [
                [
                    'patient'  => $patients[0],
                    'p_msg'    => 'السلام عليكم يا فندم، هل يشترط الصيام قبل موعد الكشف والتحاليل في فرع ' . $branches[0]->name . '؟',
                    's_msg'    => 'وعليكم السلام ورحمة الله، أهلاً بك يا فندم. نعم، يُفضل الصيام من 6 إلى 8 ساعات إذا كان الكشف يتضمن فحوصات دم دورية. بانتظاركم في الموعد المحدد.',
                ],
                [
                    'patient'  => $patients[1],
                    'p_msg'    => 'مساء الخير، لو سمحتم كنت عاوزة أتأكد هل الأشعة الرقمية متوفرة بنفس الفرع ولا بحتاج أعملها بمركز خارجي؟',
                    's_msg'    => 'مساء النور، جميع أجهزة الفحص والأشعة الرقمية متوفرة ومجهزة داخل المركز بأحدث التقنيات وتظهر نتيجتها للطبيب فوراً.',
                ],
            ];

            foreach ($chatData as $cd) {
                $conv = ChatConversation::create([
                    'clinic_id'        => $clinic->id,
                    'patient_id'       => $cd['patient']->id,
                    'clinic_staff_id'  => $secretaryStaff->id,
                    'last_message_at'  => Carbon::now()->subHours(2),
                ]);

                ChatMessage::create([
                    'chat_conversation_id' => $conv->id,
                    'sender_type'          => 'patient',
                    'sender_id'            => $cd['patient']->id,
                    'message'              => $cd['p_msg'],
                    'is_read'              => true,
                    'read_at'              => Carbon::now()->subHours(3),
                ]);

                ChatMessage::create([
                    'chat_conversation_id' => $conv->id,
                    'sender_type'          => 'staff',
                    'sender_id'            => $secretaryStaff->id,
                    'message'              => $cd['s_msg'],
                    'is_read'              => true,
                    'read_at'              => Carbon::now()->subHours(2),
                ]);
            }

            // ── Video Categories & Clinic Videos ─────────────────────
            $vCat1 = VideoCategory::create([
                'clinic_id' => $clinic->id,
                'name'      => 'نصائح وإرشادات طبية',
            ]);
            $vCat2 = VideoCategory::create([
                'clinic_id' => $clinic->id,
                'name'      => 'جولات وتعريف بالعيادة',
            ]);
            $vCat3 = VideoCategory::create([
                'clinic_id' => $clinic->id,
                'name'      => 'إجراءات علاجية وقصص تعافي',
            ]);

            ClinicVideo::create([
                'clinic_id'          => $clinic->id,
                'branch_id'          => $branches[0]->id,
                'video_category_id'  => $vCat2->id,
                'title'              => 'جولة تعريفية داخل أحدث غرف الكشف ووحدات التعقيم',
                'video_path'         => 'videos/' . $clinic->slug . '_tour.mp4',
                'description'        => 'جولة تعريفية داخل أحدث غرف الكشف ووحدات التعقيم المجهزة في ' . $clinic->name . '.',
                'hashtags'           => ['عيادة_طبية', 'جولة_افتراضية', 'تعقيم_طبي', 'رعاية_صحية'],
                'duration_seconds'   => 45,
                'views_count'        => 1420,
                'likes_count'        => 385,
                'saves_count'        => 94,
                'uploaded_at'        => Carbon::now()->subDays(2),
                'expires_at'         => Carbon::now()->addDays(5),
                'moderation_status'  => 'approved',
            ]);
            ClinicVideo::create([
                'clinic_id'          => $clinic->id,
                'branch_id'          => $branches[1]->id,
                'video_category_id'  => $vCat1->id,
                'title'              => 'إرشادات ونصائح وقائية هامة يقدمها ' . $doctorStaff->name,
                'video_path'         => 'videos/' . $clinic->slug . '_tips.mp4',
                'description'        => 'نصائح وإرشادات طبية هامة يقدمها ' . $doctorStaff->name . ' للوقاية والمتابعة الدورية.',
                'hashtags'           => ['نصائح_طبية', 'استشارة', 'صحة', 'وقاية'],
                'duration_seconds'   => 55,
                'views_count'        => 2180,
                'likes_count'        => 620,
                'saves_count'        => 185,
                'uploaded_at'        => Carbon::now()->subDay(),
                'expires_at'         => Carbon::now()->addDays(6),
                'moderation_status'  => 'approved',
            ]);

            // ── Clinic Payment Gateway (Paymob Tenant Level) ──────────
            ClinicPaymentGateway::create([
                'clinic_id'             => $clinic->id,
                'clinic_staff_id'       => null,
                'gateway_name'          => 'paymob',
                'is_active'             => true,
                'api_key'               => 'ZXlKaGJHY2lPaUpTVXpVeE5pSXNJblI1Y0NJNklrcFhWQ0o5LmV5SjBlWEFpT2lKbGJtNWxkQ0lzSW1saGRDSTZNVGN5TmpFMU9UYzJOU3dpYVhOeklqb2laWGh3YVhKbGN5SXNJbTVoYldVaU9pSmthV3hwYm1salgyTnZZbXh2Ym1Wa0lpd2lhWE4wSWpvaU1EUXdOelE1TURVaWZRLkFEZXhSZGFL',
                'integration_id_card'    => $cIndex === 0 ? '4289104' : '4289114',
                'integration_id_wallet'  => $cIndex === 0 ? '4289105' : '4289115',
                'iframe_id'              => $cIndex === 0 ? '841209' : '841219',
                'hmac_secret'            => 'B4839210984ABFC82910FE' . $clinic->id,
                'currency'               => 'EGP',
                'extra_settings'         => [
                    'cash_collection_enabled' => true,
                    'instapay_enabled'        => true,
                ],
            ]);

            // ── Clinic Discount Coupons ──────────────────────────────
            $coupons = $cIndex === 0 ? [
                [
                    'clinic_id'      => $clinic->id,
                    'code'           => 'AMAL20',
                    'discount_type'  => 'percentage',
                    'discount_value' => 20.00,
                    'start_date'     => Carbon::now()->subMonths(1)->toDateString(),
                    'expires_at'     => Carbon::now()->addMonths(3)->toDateString(),
                    'is_active'      => true,
                    'max_uses'       => 200,
                    'used_count'     => 34,
                ],
                [
                    'clinic_id'      => $clinic->id,
                    'code'           => 'WELCOME50',
                    'discount_type'  => 'fixed',
                    'discount_value' => 50.00,
                    'start_date'     => Carbon::now()->subMonths(1)->toDateString(),
                    'expires_at'     => Carbon::now()->addMonths(6)->toDateString(),
                    'is_active'      => true,
                    'max_uses'       => 100,
                    'used_count'     => 18,
                ],
            ] : [
                [
                    'clinic_id'      => $clinic->id,
                    'code'           => 'SMILE15',
                    'discount_type'  => 'percentage',
                    'discount_value' => 15.00,
                    'start_date'     => Carbon::now()->subMonths(1)->toDateString(),
                    'expires_at'     => Carbon::now()->addMonths(3)->toDateString(),
                    'is_active'      => true,
                    'max_uses'       => 150,
                    'used_count'     => 22,
                ],
                [
                    'clinic_id'      => $clinic->id,
                    'code'           => 'SHERIF100',
                    'discount_type'  => 'fixed',
                    'discount_value' => 100.00,
                    'start_date'     => Carbon::now()->subMonths(1)->toDateString(),
                    'expires_at'     => Carbon::now()->addMonths(6)->toDateString(),
                    'is_active'      => true,
                    'max_uses'       => 80,
                    'used_count'     => 14,
                ],
            ];

            foreach ($coupons as $cpn) {
                ClinicCoupon::create($cpn);
            }

            // ── Prescriptions (Medical Rx) ───────────────────────────
            if ($cIndex === 0) {
                Prescription::create([
                    'clinic_id'         => $clinic->id,
                    'patient_id'        => $patients[0]->id,
                    'doctor_id'         => $doctorStaff->id,
                    'title'             => 'روشتة علاج التهاب الحلق والشعب الهوائية الحاد',
                    'prescription_date' => Carbon::now()->subDays(10)->toDateString(),
                    'file_path'         => 'prescriptions/' . $clinic->id . '/rx_pediatric_01.pdf',
                    'file_name'         => 'روشتة_كشف_أطفال_عمر_الخولي.pdf',
                    'file_type'         => 'pdf',
                    'file_size'         => 245000,
                    'notes'             => "1. سيتال نقط بالفم: 10 نقاط كل 6 ساعات عند اللزوم لتسكين الألم وخفض الحرارة.\n2. زيرتك شراب: 2.5 مل بالفم مرة واحدة مساءً قبل النوم لمدة 5 أيام.\n3. أوجمنتين معلق 228 ملجم: 5 مل كل 12 ساعة بعد الرضاعة لمدة 7 أيام متواصلة.\n4. استنشاق بخار بمحلول ملح فسيولوجي مرتين يومياً.",
                ]);
                Prescription::create([
                    'clinic_id'         => $clinic->id,
                    'patient_id'        => $patients[1]->id,
                    'doctor_id'         => $doctorStaff->id,
                    'title'             => 'روشتة وقائية ودعم التغذية والمناعة',
                    'prescription_date' => Carbon::now()->subDays(8)->toDateString(),
                    'file_path'         => 'prescriptions/' . $clinic->id . '/rx_pediatric_02.pdf',
                    'file_name'         => 'روشتة_ياسمين_عادل_فيتامينات.pdf',
                    'file_type'         => 'pdf',
                    'file_size'         => 185000,
                    'notes'             => "1. في-دروب (Vi-Drop): 4 نقاط بالفم يومياً بانتظام لدعم العظام والتسنين.\n2. كالسيوم مع فيتامين د معلق: 5 مل صباحاً بعد الرضاعة.",
                ]);
            } else {
                Prescription::create([
                    'clinic_id'         => $clinic->id,
                    'patient_id'        => $patients[0]->id,
                    'doctor_id'         => $doctorStaff->id,
                    'title'             => 'روشتة ما بعد جراحة وزراعة الأسنان الرقمية',
                    'prescription_date' => Carbon::now()->subDays(10)->toDateString(),
                    'file_path'         => 'prescriptions/' . $clinic->id . '/rx_dental_01.pdf',
                    'file_name'         => 'روشتة_زراعة_أسنان.pdf',
                    'file_type'         => 'pdf',
                    'file_size'         => 230000,
                    'notes'             => "1. أوجمنتين أقراص 1 جم: قرص كل 12 ساعة بعد الأكل لمدة 6 أيام.\n2. كتافلام أقراص 50 ملجم: قرص كل 8 ساعات عند اللزوم بعد الأكل لتسكين الألم ومضاد للالتهاب.\n3. غسول فم أوركس (Orex): مضمضة لمدة 30 ثانية 3 مرات يومياً بعد مرور 24 ساعة من الإجراء الجراحي.",
                ]);
            }

            // ── Lab Reports (Medical Diagnostics) ────────────────────
            if ($cIndex === 0) {
                LabReport::create([
                    'clinic_id'    => $clinic->id,
                    'patient_id'   => $patients[0]->id,
                    'doctor_id'    => $doctorStaff->id,
                    'title'        => 'تحليل صورة دم كاملة (Complete Blood Count - CBC)',
                    'lab_name'     => 'معامل البرج للتحاليل الطبية',
                    'report_date'  => Carbon::now()->subDays(11)->toDateString(),
                    'status'       => 'طبيعي',
                    'file_path'    => 'lab_reports/' . $clinic->id . '/cbc_report.pdf',
                    'file_name'    => 'تقرير_صورة_دم_كاملة.pdf',
                    'file_type'    => 'pdf',
                    'file_size'    => 410000,
                    'notes'        => 'الهيموجلوبين: 12.3 جم/ديسيلتر (طبيعي)، كرات الدم البيضاء: 7100 (طبيعي)، الصفائح الدموية: 275000 (طبيعي). لا توجد علامات عدوى حادة.',
                ]);
                LabReport::create([
                    'clinic_id'    => $clinic->id,
                    'patient_id'   => $patients[1]->id,
                    'doctor_id'    => $doctorStaff->id,
                    'title'        => 'تحليل فيتامين د 25-هيدروكسي ومخزون الحديد (Ferritin)',
                    'lab_name'     => 'معامل المختبر',
                    'report_date'  => Carbon::now()->subDays(9)->toDateString(),
                    'status'       => 'يحتاج مراجعة',
                    'file_path'    => 'lab_reports/' . $clinic->id . '/ferritin_vitd.pdf',
                    'file_name'    => 'تحليل_فيتامين_د_ومخزون_الحديد.pdf',
                    'file_type'    => 'pdf',
                    'file_size'    => 380000,
                    'notes'        => 'فيتامين د: 19 نانوغرام/مل (نقص طفيف يحتاج تعويض)، مخزون الحديد فيريتين: 34 نانوغرام/مل (مقبول). ينصح بالاستمرار على جرعة في-دروب المقررة.',
                ]);
            } else {
                LabReport::create([
                    'clinic_id'    => $clinic->id,
                    'patient_id'   => $patients[0]->id,
                    'doctor_id'    => $doctorStaff->id,
                    'title'        => 'أشعة بانوراما رقمية ثلاثية الأبعاد للفكين (CBCT Panoramic X-Ray)',
                    'lab_name'     => 'مركز كايرو سكان للأشعة التخصصية',
                    'report_date'  => Carbon::now()->subDays(11)->toDateString(),
                    'status'       => 'طبيعي',
                    'file_path'    => 'lab_reports/' . $clinic->id . '/dental_cbct_xray.pdf',
                    'file_name'    => 'اشعة_بانوراما_رقمية_الفكين.pdf',
                    'file_type'    => 'pdf',
                    'file_size'    => 1250000,
                    'notes'        => 'كثافة عظام الفك العلوي والسفلي ممتازة، لا توجد جيوب لثوية عميقة أو تشوهات جذرية، والفك جاهز لتركيب الغرسات الألمانية بأمان.',
                ]);
            }

            // ── Patient Dependents (Family Members) ──────────────────
            if ($clinic->app_type === 'workspace') {
                PatientDependent::create([
                    'clinic_id'     => $clinic->id,
                    'patient_id'    => $patients[0]->id,
                    'name'          => 'يوسف عمر طارق الخولي',
                    'relationship'  => 'ابن',
                    'age'           => 4,
                    'blood_type'    => 'A+',
                    'national_id'   => '32005140108921',
                    'medical_notes' => 'حساسية طفيفة من غبار الطلع في فصل الربيع، التطعيمات الأساسية مكتملة.',
                ]);
                PatientDependent::create([
                    'clinic_id'     => $clinic->id,
                    'patient_id'    => $patients[1]->id,
                    'name'          => 'نور كريم عبد الله',
                    'relationship'  => 'ابنة',
                    'age'           => 2,
                    'blood_type'    => 'O+',
                    'national_id'   => '32209210107812',
                    'medical_notes' => 'تم أخذ تطعيم الروتا والمكورات الرئوية الإضافية.',
                ]);
            }

            // ── Medication Refill Requests ───────────────────────────
            $firstRx = Prescription::where('clinic_id', $clinic->id)->first();
            if ($firstRx) {
                MedicationRefillRequest::create([
                    'clinic_id'        => $clinic->id,
                    'patient_id'       => $patients[0]->id,
                    'prescription_id'  => $firstRx->id,
                    'delivery_method'  => 'pickup',
                    'delivery_address' => 'استلام من مقر العيادة بفرع ' . $branches[0]->name,
                    'patient_note'     => 'أود إعادة صرف وتكرار العلاج لمدة أسبوع إضافي قبل السفر.',
                    'status'           => 'approved',
                    'reviewed_by'      => $doctorStaff->id,
                    'review_note'      => 'تمت مراجعة الحالة والموافقة على تكرار العلاج لنفس المدة.',
                    'reviewed_at'      => Carbon::now()->subHours(6),
                ]);
            }

            // ── Mobile Patient In-App Notifications ───────────────────
            MobilePatientNotification::create([
                'clinic_id'      => $clinic->id,
                'patient_id'     => $patients[0]->id,
                'type'           => 'appointment',
                'reference_type' => 'appointment',
                'reference_id'   => 1,
                'title'          => 'تم تأكيد موعدك بنجاح',
                'message'        => 'موعد كشفك القادم في ' . $clinic->name . ' يوم السبت الساعة 11:00 صباحاً بفرع ' . $branches[0]->name . '.',
                'action_url'     => '/patient/appointments/1',
                'action_label'   => 'تفاصيل الموعد',
                'icon'           => 'event_available',
                'color'          => 'emerald',
                'read_at'        => Carbon::now()->subHours(3),
            ]);
            MobilePatientNotification::create([
                'clinic_id'      => $clinic->id,
                'patient_id'     => $patients[0]->id,
                'type'           => 'lab_report',
                'reference_type' => 'lab_report',
                'reference_id'   => 1,
                'title'          => 'تقرير التحليل المعملي جاهز للاطلاع',
                'message'        => 'قام المختبر باعتماد ورفع نتيجة التحليل الطبي إلى ملفك الصحي.',
                'action_url'     => '/patient/medical-records',
                'action_label'   => 'عرض التحليل',
                'icon'           => 'science',
                'color'          => 'blue',
                'read_at'        => null,
            ]);
            MobilePatientNotification::create([
                'clinic_id'      => $clinic->id,
                'patient_id'     => $patients[1]->id,
                'type'           => 'reminder',
                'reference_type' => 'appointment',
                'reference_id'   => 2,
                'title'          => 'تذكير بموعد الكشف غداً',
                'message'        => 'نذكركم بموعدكم غداً الساعة 06:30 مساءً. يرجى الحضور قبل الموعد بـ 15 دقيقة.',
                'action_url'     => '/patient/appointments/2',
                'action_label'   => 'تأكيد الحضور',
                'icon'           => 'alarm',
                'color'          => 'amber',
                'read_at'        => null,
            ]);

            // ── Doctor Payout Requests ───────────────────────────────
            DoctorPayoutRequest::create([
                'clinic_id'             => $clinic->id,
                'clinic_staff_id'       => $doctorStaff->id,
                'requested_amount'      => 1400.00,
                'payout_method'         => 'instapay',
                'account_details'       => ['ipa' => $doctorStaff->phone . '@instapay', 'bank' => 'البنك التجاري الدولي (CIB)'],
                'status'                => 'approved',
                'doctor_note'           => 'تحويل أرباح استشارات الفيديو المكتملة للأسبوع المنصرم.',
                'admin_note'            => 'تمت المراجعة والتسوية المالية بنجاح.',
                'transaction_reference' => 'INSTA-PAY-8841920',
                'processed_at'          => Carbon::now()->subDay(),
                'processed_by'          => $admin->id,
            ]);

            // ── Patient Disputes ─────────────────────────────────────
            PatientDispute::create([
                'clinic_id'       => $clinic->id,
                'patient_id'      => $patients[2]->id,
                'appointment_id'  => null,
                'dispute_type'    => 'refund',
                'subject'         => 'طلب استرداد رسوم موعد تم إلغاؤه مسبقاً',
                'description'     => 'قمت بدفع رسوم الكشف بالفيزا وتم إلغاء الحجز قبل الموعد بـ 24 ساعة نظراً لظرف عائلي طارئ.',
                'status'          => 'resolved',
                'priority'        => 'medium',
                'admin_notes'     => 'تم التحقق من سجل الإلغاء والرد الفوري وإرجاع كامل المبلغ لرصيد البطاقة البنكية.',
                'resolved_at'     => Carbon::now()->subHours(12),
                'resolved_by'     => $admin->id,
            ]);

            // ── Account Deletion Requests ────────────────────────────
            AccountDeletionRequest::create([
                'clinic_id'         => $clinic->id,
                'patient_id'        => $patients[5]->id,
                'patient_name'      => $patients[5]->name,
                'patient_phone'     => $patients[5]->phone,
                'status'            => 'pending',
                'legal_hold_reason' => null,
                'admin_note'        => 'الطلب في فترة الانتظار النظامية (14 يوماً) قبل الحذف النهائي للسجلات غير المحمية قانونياً.',
            ]);

            // ── Support Tickets ──────────────────────────────────────
            SupportTicket::create([
                'clinic_id'   => $clinic->id,
                'subject'     => 'طلب تفعيل ميزة الرسائل التلقائية عبر الواتساب',
                'description' => 'نود تفعيل رسائل التذكير المسبقة للحجوزات قبل الموعد بـ 24 ساعة عبر تطبيق الواتساب الخاص بالعيادة.',
                'priority'    => 'medium',
                'status'      => 'resolved',
                'assigned_to' => $admin->id,
            ]);
            SupportTicket::create([
                'clinic_id'   => $clinic->id,
                'subject'     => 'ترقية سعة تخزين الأشعة الرقمية السحابية',
                'description' => 'يرجى مراجعة إمكانية زيادة المساحة السحابية المخصصة لأرشفة ملفات وأشعة المرضى بالعيادة.',
                'priority'    => 'low',
                'status'      => 'in_progress',
                'assigned_to' => $admin->id,
            ]);

            // ── Device Tokens (Push Notifications FCM) ───────────────
            DeviceToken::create([
                'tokenable_type' => 'App\Models\ClinicStaff',
                'tokenable_id'   => $doctorStaff->id,
                'token'          => 'fcm_token_doctor_' . $clinic->id . '_' . Str::random(24),
                'platform'       => 'android',
            ]);
            DeviceToken::create([
                'tokenable_type' => 'App\Models\Patient',
                'tokenable_id'   => $patients[0]->id,
                'token'          => 'fcm_token_patient_' . $clinic->id . '_' . Str::random(24),
                'platform'       => 'ios',
            ]);

            // ── Activity Logs (Audit Trail) ──────────────────────────
            ActivityLog::create([
                'causer_type'  => 'App\Models\ClinicStaff',
                'causer_id'    => $secretaryStaff->id,
                'clinic_id'    => $clinic->id,
                'action'       => 'تأكيد حجز موعد',
                'description'  => 'قام موظف الاستقبال بتأكيد حجز كشف للمريض ' . $patients[0]->name,
                'subject_type' => 'App\Models\Appointment',
                'subject_id'   => 1,
                'old_values'   => json_encode(['status' => 'pending']),
                'new_values'   => json_encode(['status' => 'confirmed']),
            ]);
            ActivityLog::create([
                'causer_type'  => 'App\Models\ClinicStaff',
                'causer_id'    => $doctorStaff->id,
                'clinic_id'    => $clinic->id,
                'action'       => 'إتمام كشف طبي',
                'description'  => 'قام الطبيب بإتمام الفحص السريري وإصدار الخطة العلاجية والروشتة الإلكترونية',
                'subject_type' => 'App\Models\Appointment',
                'subject_id'   => 1,
                'old_values'   => json_encode(['status' => 'confirmed']),
                'new_values'   => json_encode(['status' => 'completed']),
            ]);

            // ── Central Notifications for User / Admin ───────────────
            DB::connection('central')->table('notifications')->insert([
                'id'              => Str::uuid()->toString(),
                'type'            => 'App\Notifications\NewAppointmentNotification',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id'   => $admin->id,
                'data'            => json_encode([
                    'title'       => 'حجز موعد جديد بالعيادة',
                    'message'     => 'تم تسجيل حجز كشف جديد في ' . $clinic->name,
                    'clinic_id'   => $clinic->id,
                    'doctor_name' => $clinic->doctor_name,
                ]),
                'read_at'         => Carbon::now()->subHours(1),
                'created_at'      => Carbon::now()->subHours(2),
                'updated_at'      => Carbon::now()->subHours(1),
            ]);
        }

        $tenantManager->switchCentral();
    }
}
