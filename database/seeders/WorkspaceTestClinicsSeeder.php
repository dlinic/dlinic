<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicBilling;
use App\Models\ClinicCoupon;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\ClinicVideoSetting;
use App\Models\DoctorAward;
use App\Models\DoctorCertificate;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use App\Models\VideoCallSchedule;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Patient\Models\PatientDependent;

/**
 * Two complete Workspace clinics for end-to-end testing on a real server:
 * clinic, package + paid subscription, all features, roles, doctor / nurse / secretary,
 * branches, weekly schedules, services, booking and video settings, policies, a coupon,
 * and patients who can log in and join with the clinic code.
 *
 * Safe to run more than once (it updates the same records) and it never wipes a database.
 * Paymob is intentionally NOT seeded: add each doctor's keys from the super admin panel.
 *
 *   php artisan db:seed --class="Database\Seeders\WorkspaceTestClinicsSeeder" --force
 *
 * Every account below uses the password in self::PASSWORD.
 */
class WorkspaceTestClinicsSeeder extends Seeder
{
    public const PASSWORD = 'Dlinic@2026';

    public function run(): void
    {
        $tenantManager = app(TenantManager::class);
        $tenantManager->switchCentral();

        $this->ensureCatalog();

        $owner = User::query()->orderBy('id')->first();
        if (! $owner) {
            throw new \RuntimeException('Create the super admin first (php artisan db:seed --class="Database\Seeders\AdminTableSeeder").');
        }

        $package = Package::query()->where('slug', 'enterprise-monthly')->first()
            ?? Package::query()->where('slug', 'pro-monthly')->first()
            ?? Package::query()->orderByDesc('price')->firstOrFail();

        $password = Hash::make(self::PASSWORD);
        $patients = $this->seedGlobalPatients($password);

        foreach ($this->clinics() as $config) {
            $clinic = $this->seedClinic($config, $owner, $package);

            $tenantManager->switchDatabase($clinic->getDatabaseName());
            try {
                $this->assertTenantSchema($clinic);
                DB::connection($this->tenantConnection())->transaction(function () use ($clinic, $config, $package, $password, $patients): void {
                    $this->seedTenantData($clinic, $config, $package, $password, $patients);
                });
            } finally {
                $tenantManager->switchCentral();
            }

            \Modules\Clinic\Services\ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
            $this->command?->info("✓ {$clinic->name} — code {$clinic->workspace_short_code}");
        }

        $this->command?->warn('All accounts use the password: '.self::PASSWORD.' — Paymob keys are added from the admin panel.');
    }

    /** Specialties, features and packages these clinics rely on. */
    private function ensureCatalog(): void
    {
        // These seeders update by key/slug, so running them only adds what is missing.
        if (Specialty::query()->whereIn('slug', ['cardiology', 'dermatology'])->count() < 2) {
            $this->call(SpecialtyTableSeeder::class);
        }
        $requiredFeatures = ['online-booking', 'online-payments', 'video-consultations', 'medical-chat', 'smart-queue', 'discount-coupons'];
        if (Feature::query()->whereIn('key', $requiredFeatures)->count() < count($requiredFeatures)) {
            $this->call(FeatureSeeder::class);
        }
        if (Permission::query()->count() === 0) {
            $this->call(PermissionSeeder::class);
        }
        if (! Package::query()->whereIn('slug', ['enterprise-monthly', 'pro-monthly'])->exists()) {
            $this->call(PackageSeeder::class);
        }
    }

    /** The connection clinic-scoped models write to (the same one the admin "create clinic" flow uses). */
    private function tenantConnection(): ?string
    {
        return (new ClinicStaff())->getConnectionName();
    }

    private function assertTenantSchema(Clinic $clinic): void
    {
        $required = ['clinic_staff', 'roles', 'branches', 'schedules', 'services', 'categories', 'patients', 'clinic_features', 'clinic_billing'];
        $missing = array_values(array_filter($required, fn (string $table): bool => ! Schema::connection($this->tenantConnection())->hasTable($table)));
        if ($missing !== []) {
            throw new \RuntimeException("Run `php artisan tenants:migrate` first. Missing tables for {$clinic->slug}: ".implode(', ', $missing));
        }
    }

    /** @return array<string, PatientGlobalProfile> */
    private function seedGlobalPatients(string $password): array
    {
        $profiles = [];
        foreach ($this->patients() as $key => $data) {
            $profiles[$key] = PatientGlobalProfile::query()->updateOrCreate(
                ['phone' => $data['phone']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $password,
                    'birth_date' => $data['birth_date'],
                    'age' => Carbon::parse($data['birth_date'])->age,
                    'gender' => $data['gender'],
                    'locale' => 'ar',
                    'theme_mode' => 'light',
                    'terms_accepted_at' => now()->subMonth(),
                    'phone_verified_at' => now()->subMonth(),
                ]
            );
        }

        return $profiles;
    }

    private function seedClinic(array $config, User $owner, Package $package): Clinic
    {
        $specialty = Specialty::query()->where('slug', $config['specialty_slug'])->firstOrFail();
        $meta = $config['clinic'];

        $clinic = Clinic::query()->where('slug', $meta['slug'])->first();
        $attributes = array_merge($meta, [
            'specialty_id' => $specialty->id,
            'doctor_name' => $config['doctor']['name'],
            'doctor_name_en' => $config['doctor']['name_en'],
            'doctor_phone' => $config['doctor']['phone'],
            'doctor_email' => $config['doctor']['email'],
            'app_type' => 'workspace',
            'status' => 'active',
            'user_id' => $owner->id,
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        if ($clinic) {
            $clinic->fill($attributes)->save();
        } else {
            $clinic = Clinic::query()->create($attributes);
        }

        return $clinic->fresh();
    }

    private function seedTenantData(Clinic $clinic, array $config, Package $package, string $password, array $globalPatients): void
    {
        $clinicId = (int) $clinic->id;

        // ── Subscription: paid yearly plan on the package ───────────────────
        $yearly = round((float) $package->price * 12, 2);
        $discount = round($yearly * 0.10, 2);
        ClinicBilling::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'package_id' => $package->id],
            [
                'amount' => $yearly - $discount,
                'billing_cycle' => 'yearly',
                'months_count' => 12,
                'starts_at' => now()->subMonth()->toDateString(),
                'ends_at' => now()->addYear()->toDateString(),
                'auto_renew' => true,
                'gross_amount' => $yearly,
                'discount_percent' => 10.00,
                'discount_amount' => $discount,
                'net_amount' => $yearly - $discount,
                'payment_status' => 'paid',
            ]
        );

        // ── Features: everything except a clinic-branded app ───────────────
        foreach (Feature::query()->get() as $feature) {
            $enabled = $feature->key !== 'white-label-app';
            ClinicFeature::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'feature_id' => $feature->id],
                [
                    'is_enabled' => $enabled,
                    'price' => $feature->price,
                    'enabled_at' => $enabled ? now()->subMonth() : null,
                    'disabled_at' => null,
                    'notes' => $enabled ? 'مفعّلة ضمن باقة '.$package->name.'.' : 'العيادة تعمل داخل تطبيق Dlinic الموحد.',
                ]
            );
        }

        // Same record the admin "create clinic" flow makes; stays a draft for workspace clinics.
        ClinicApp::withoutGlobalScopes()->firstOrCreate(
            ['clinic_id' => $clinicId],
            ['app_name' => $clinic->name, 'primary_color' => $clinic->primary_color, 'secondary_color' => $clinic->secondary_color, 'status' => 'draft']
        );

        // ── Roles (permissions copied from central, as the clinic seeders do) ─
        $centralPermissions = DB::connection((new Clinic())->getConnectionName())->table('permissions')->get();
        if ($centralPermissions->isNotEmpty() && DB::connection($this->tenantConnection())->getDatabaseName() !== DB::connection((new Clinic())->getConnectionName())->getDatabaseName()) {
            DB::connection($this->tenantConnection())->table('permissions')->upsert(
                $centralPermissions->map(static fn ($row): array => (array) $row)->all(),
                ['id'],
                ['key', 'name', 'description', 'is_active', 'feature_id']
            );
        }
        $permissions = Permission::query()->where('is_active', true)->get();

        $doctorRole = $this->role($clinicId, 'طبيب معالج رئيسي (Owner)', true, $permissions->pluck('id')->all());
        $nurseRole = $this->role($clinicId, 'هيئة التمريض', false, $permissions->whereIn('key', [
            'view_patients', 'manage_appointments', 'check_in_patient', 'view_own_schedule',
        ])->pluck('id')->all());
        $secretaryRole = $this->role($clinicId, 'سكرتارية واستقبال', false, $permissions->whereIn('key', [
            'view_patients', 'manage_patients', 'manage_appointments', 'confirm_appointments',
            'cancel_appointments', 'check_in_patient', 'manage_chat', 'manage_billing', 'view_payments',
        ])->pluck('id')->all());

        // ── Staff ──────────────────────────────────────────────────────────
        $doctor = $this->staff($clinicId, $doctorRole, 'doctor', $config['doctor'], $password);
        $nurse = $this->staff($clinicId, $nurseRole, 'nurse', $config['nurse'], $password);
        $secretary = $this->staff($clinicId, $secretaryRole, 'secretary', $config['secretary'], $password);

        foreach ($config['doctor']['certificates'] as $certificate) {
            DoctorCertificate::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'clinic_staff_id' => $doctor->id, 'name' => $certificate['name']],
                ['institution' => $certificate['institution'], 'year' => $certificate['year']]
            );
        }
        foreach ($config['doctor']['awards'] as $award) {
            DoctorAward::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'clinic_staff_id' => $doctor->id, 'title' => $award['title']],
                ['organization' => $award['organization'], 'year' => $award['year']]
            );
        }

        // ── Branches and the doctor's weekly hours (Saturday–Thursday) ─────
        $branches = [];
        foreach ($config['branches'] as $index => $branchData) {
            $branch = Branch::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'name' => $branchData['name']],
                array_merge($branchData, ['status' => 'active'])
            );
            $branch->staff()->sync([$doctor->id, $nurse->id, $secretary->id]);
            $branches[$index] = $branch;
        }

        foreach ($config['schedule'] as [$branchIndex, $day, $start, $end, $capacity]) {
            Schedule::withoutGlobalScopes()->updateOrCreate(
                [
                    'clinic_id' => $clinicId,
                    'branch_id' => $branches[$branchIndex]->id,
                    'clinic_staff_id' => $doctor->id,
                    'day_of_week' => $day,
                    'start_time' => $start,
                ],
                ['end_time' => $end, 'slot_duration' => 30, 'capacity' => $capacity, 'is_active' => true]
            );
        }

        // ── Services ───────────────────────────────────────────────────────
        foreach ($config['services'] as $categoryName => $services) {
            $category = Category::withoutGlobalScopes()->firstOrCreate(['clinic_id' => $clinicId, 'name' => $categoryName]);
            foreach ($services as $service) {
                Service::withoutGlobalScopes()->updateOrCreate(
                    ['clinic_id' => $clinicId, 'title' => $service['title']],
                    [
                        'branch_id' => null,
                        'category_id' => $category->id,
                        'price' => $service['price'],
                        'estimated_duration' => $service['duration'],
                        'description' => $service['description'],
                        'instructions' => $service['instructions'],
                        'is_active' => true,
                    ]
                );
            }
        }

        // ── Booking, video consultations, policies, coupon ─────────────────
        ClinicAppointmentSetting::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId],
            ['is_time_slot_enabled' => true, 'preparation_instructions' => ClinicAppointmentSetting::defaultPreparationInstructions()]
        );

        ClinicVideoSetting::withoutGlobalScopes()->updateOrCreate(['clinic_id' => $clinicId], $config['video']);
        foreach (['saturday', 'monday', 'wednesday'] as $day) {
            VideoCallSchedule::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'clinic_staff_id' => $doctor->id, 'day_of_week' => $day],
                ['start_time' => '15:00:00', 'end_time' => '17:00:00', 'slot_duration' => $config['video']['duration_minutes'], 'is_active' => true]
            );
        }

        if (class_exists(\Modules\Clinic\Models\ClinicPolicy::class) && Schema::connection($this->tenantConnection())->hasTable('clinic_policies')) {
            \Modules\Clinic\Models\ClinicPolicy::seedDefaultsForClinic($clinic);
        }

        ClinicCoupon::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'code' => $config['coupon']],
            [
                'discount_type' => 'percentage',
                'discount_value' => 10.00,
                'start_date' => now()->subDay()->toDateString(),
                'expires_at' => now()->addMonths(6)->toDateString(),
                'is_active' => true,
                'max_uses' => 100,
                'used_count' => 0,
            ]
        );

        // ── Patients who already joined this clinic ────────────────────────
        foreach ($config['patients'] as $patientKey) {
            $profile = $globalPatients[$patientKey];
            $patient = Patient::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'phone' => $profile->phone],
                [
                    'name' => $profile->name,
                    'email' => $profile->email,
                    'password' => $password,
                    'birth_date' => $profile->birth_date,
                    'age' => $profile->age,
                    'gender' => $profile->gender,
                    'locale' => 'ar',
                    'theme_mode' => 'light',
                    'phone_verified_at' => $profile->phone_verified_at,
                    'global_profile_id' => $profile->id,
                ]
            );

            $dependent = $this->patients()[$patientKey]['dependent'] ?? null;
            if ($dependent && Schema::connection($this->tenantConnection())->hasTable('patient_dependents')) {
                PatientDependent::withoutGlobalScopes()->updateOrCreate(
                    ['clinic_id' => $clinicId, 'patient_id' => $patient->id, 'name' => $dependent['name']],
                    $dependent
                );
            }
        }
    }

    /** @param  array<int, int>  $permissionIds */
    private function role(int $clinicId, string $name, bool $isDefault, array $permissionIds): Role
    {
        $role = Role::withoutGlobalScopes()->updateOrCreate(['clinic_id' => $clinicId, 'name' => $name], ['is_default' => $isDefault]);
        $role->permissions()->sync($permissionIds);

        return $role;
    }

    private function staff(int $clinicId, Role $role, string $type, array $data, string $password): ClinicStaff
    {
        $fields = collect($data)->except(['certificates', 'awards'])->all();

        return ClinicStaff::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'phone' => $data['phone']],
            array_merge($fields, [
                'role_id' => $role->id,
                'staff_type' => $type,
                'password' => $password,
                'must_change_password' => false,
                'password_changed_at' => now(),
                'is_active' => true,
                'kyc_status' => 'approved',
                'kyc_verified_at' => now()->subMonth(),
                'locale' => 'ar',
                'theme_mode' => 'light',
            ])
        );
    }

    /** @return array<string, array<string, mixed>> */
    private function patients(): array
    {
        return [
            'ahmed' => [
                'name' => 'أحمد سامي النجار',
                'phone' => '01090000201',
                'email' => 'ahmed.elnaggar@example.com',
                'birth_date' => '1988-03-17',
                'gender' => 'male',
                'dependent' => ['name' => 'سامي أحمد النجار', 'relationship' => 'أب', 'age' => 64, 'blood_type' => 'B+', 'medical_notes' => 'ضغط مرتفع تحت العلاج منذ 2019.'],
            ],
            'mariam' => [
                'name' => 'مريم حسن عبد الغني',
                'phone' => '01090000202',
                'email' => 'mariam.abdelghany@example.com',
                'birth_date' => '1995-11-08',
                'gender' => 'female',
            ],
            'khaled' => [
                'name' => 'خالد محمود رمضان',
                'phone' => '01090000203',
                'email' => 'khaled.ramadan@example.com',
                'birth_date' => '1991-06-25',
                'gender' => 'male',
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function clinics(): array
    {
        return [
            [
                'specialty_slug' => 'cardiology',
                'clinic' => [
                    'name' => 'عيادة د. هشام عبد الرحمن لأمراض القلب',
                    'name_en' => 'Dr. Hesham Abdelrahman Cardiology Clinic',
                    'slug' => 'dr-hesham-cardiology',
                    'description' => 'تشخيص وعلاج أمراض القلب والأوعية الدموية: رسم القلب، إيكو القلب، متابعة ضغط الدم المرتفع، ورعاية مرضى ما بعد القسطرة.',
                    'description_en' => 'Diagnosis and treatment of heart and vascular disease: ECG, echocardiography, blood pressure follow-up and post-catheterization care.',
                    'primary_color' => '#B91C1C',
                    'secondary_color' => '#FEE2E2',
                    'workspace_short_code' => 'HEART26',
                    'is_central_tenant' => false,
                ],
                'doctor' => [
                    'name' => 'د. هشام عبد الرحمن السيد',
                    'name_en' => 'Dr. Hesham Abdelrahman Elsayed',
                    'phone' => '01090000101',
                    'email' => 'dr.hesham.cardio@example.com',
                    'title' => 'استشاري أمراض القلب والقسطرة التداخلية',
                    'specialty' => 'أمراض القلب والأوعية الدموية',
                    'medical_syndicate_number' => '163420',
                    'medical_license_number' => 'ML-2010-5521',
                    'experience_years' => 15,
                    'featured_certificate' => 'دكتوراه أمراض القلب - جامعة عين شمس',
                    'memberships' => 'عضو الجمعية المصرية لأمراض القلب، عضو الجمعية الأوروبية لأمراض القلب (ESC)',
                    'bio' => 'استشاري أمراض القلب والقسطرة التداخلية. خبرة 15 عاماً في علاج قصور الشرايين التاجية وارتفاع ضغط الدم واضطرابات نظم القلب، ومتابعة المرضى بعد تركيب الدعامات.',
                    'certificates' => [
                        ['name' => 'دكتوراه أمراض القلب والأوعية الدموية', 'institution' => 'كلية الطب - جامعة عين شمس', 'year' => 2014],
                        ['name' => 'ماجستير أمراض القلب', 'institution' => 'كلية الطب - جامعة عين شمس', 'year' => 2010],
                        ['name' => 'زمالة القسطرة التداخلية', 'institution' => 'الجمعية الأوروبية لطب القلب التداخلي (EAPCI)', 'year' => 2017],
                    ],
                    'awards' => [
                        ['title' => 'أفضل بحث في القسطرة التداخلية', 'organization' => 'المؤتمر السنوي للجمعية المصرية لأمراض القلب', 'year' => 2021],
                    ],
                ],
                'nurse' => [
                    'name' => 'أ. سمر جمال عبد العزيز',
                    'phone' => '01090000102',
                    'email' => 'samar.nurse@example.com',
                    'title' => 'أخصائية تمريض ورسم قلب',
                    'medical_license_number' => 'NL-2017-3308',
                ],
                'secretary' => [
                    'name' => 'أ. ريهام أشرف محمد',
                    'phone' => '01090000103',
                    'email' => 'reham.reception@example.com',
                    'title' => 'مسؤولة الاستقبال والحجوزات',
                ],
                'branches' => [
                    ['name' => 'فرع مصر الجديدة', 'phone' => '0224150321', 'address' => 'القاهرة - مصر الجديدة - 12 شارع الثورة، الدور الثالث', 'google_maps_url' => 'https://maps.google.com/?q=30.0911,31.3227', 'latitude' => 30.0911, 'longitude' => 31.3227],
                    ['name' => 'فرع المعادي', 'phone' => '0225263914', 'address' => 'القاهرة - المعادي - 9 شارع 233 متفرع من شارع النصر', 'google_maps_url' => 'https://maps.google.com/?q=29.9602,31.2569', 'latitude' => 29.9602, 'longitude' => 31.2569],
                ],
                // [branch, day, start, end, patients per shift]
                'schedule' => [
                    [0, 'saturday', '11:00:00', '15:00:00', 8], [0, 'saturday', '18:00:00', '22:00:00', 8],
                    [1, 'sunday', '17:00:00', '22:00:00', 10],
                    [0, 'monday', '11:00:00', '15:00:00', 8], [0, 'monday', '18:00:00', '22:00:00', 8],
                    [1, 'tuesday', '17:00:00', '22:00:00', 10],
                    [0, 'wednesday', '18:00:00', '22:00:00', 8],
                    [1, 'thursday', '16:00:00', '21:00:00', 10],
                ],
                'services' => [
                    'الكشف والاستشارات' => [
                        ['title' => 'كشف قلب', 'price' => 500.00, 'duration' => 30, 'description' => 'فحص سريري كامل للقلب والصدر وقياس الضغط والنبض ومراجعة التحاليل السابقة.', 'instructions' => 'أحضر الأدوية التي تتناولها وأي رسم قلب أو تحاليل سابقة.'],
                        ['title' => 'استشارة متابعة', 'price' => 250.00, 'duration' => 15, 'description' => 'متابعة نتائج الفحوصات وتعديل العلاج خلال أسبوعين من الكشف.', 'instructions' => 'صالحة خلال 14 يوماً من الكشف الأصلي.'],
                    ],
                    'الفحوصات القلبية' => [
                        ['title' => 'رسم قلب (ECG)', 'price' => 200.00, 'duration' => 15, 'description' => 'رسم قلب كهربائي 12 قناة مع قراءة الطبيب.', 'instructions' => 'ارتدِ ملابس مريحة يسهل فتحها من الأمام.'],
                        ['title' => 'إيكو على القلب (Echo)', 'price' => 900.00, 'duration' => 30, 'description' => 'موجات صوتية على القلب لتقييم الصمامات وكفاءة عضلة القلب.', 'instructions' => 'لا يحتاج صياماً.'],
                    ],
                ],
                'video' => ['booking_mode' => 'require_approval', 'consultation_fee' => 400.00, 'duration_minutes' => 20, 'payment_window_hours' => 3, 'is_enabled' => true],
                'coupon' => 'HEART10',
                'patients' => ['ahmed', 'mariam'],
            ],
            [
                'specialty_slug' => 'dermatology',
                'clinic' => [
                    'name' => 'مركز د. منى الشاذلي للأمراض الجلدية والتجميل',
                    'name_en' => 'Dr. Mona Elshazly Dermatology & Aesthetics Center',
                    'slug' => 'dr-mona-dermatology',
                    'description' => 'علاج الأمراض الجلدية وحب الشباب والصدفية وتساقط الشعر، وجلسات التجميل غير الجراحي والليزر.',
                    'description_en' => 'Treatment of skin disease, acne, psoriasis and hair loss, plus non-surgical aesthetic and laser sessions.',
                    'primary_color' => '#7C3AED',
                    'secondary_color' => '#EDE9FE',
                    'workspace_short_code' => 'DERMA26',
                    'is_central_tenant' => false,
                ],
                'doctor' => [
                    'name' => 'د. منى إبراهيم الشاذلي',
                    'name_en' => 'Dr. Mona Ibrahim Elshazly',
                    'phone' => '01090000111',
                    'email' => 'dr.mona.derma@example.com',
                    'title' => 'استشاري الأمراض الجلدية والتجميل والليزر',
                    'specialty' => 'الأمراض الجلدية والتجميل',
                    'medical_syndicate_number' => '171905',
                    'medical_license_number' => 'ML-2012-7714',
                    'experience_years' => 13,
                    'featured_certificate' => 'دكتوراه الأمراض الجلدية - جامعة القاهرة',
                    'memberships' => 'عضو الجمعية المصرية للأمراض الجلدية والتناسلية، عضو الأكاديمية الأوروبية للأمراض الجلدية (EADV)',
                    'bio' => 'استشاري الأمراض الجلدية والتجميل. خبرة 13 عاماً في علاج حب الشباب وآثاره والصدفية والإكزيما وتساقط الشعر، وإجراء جلسات الليزر والتقشير الكيميائي.',
                    'certificates' => [
                        ['name' => 'دكتوراه الأمراض الجلدية والتناسلية', 'institution' => 'كلية الطب - جامعة القاهرة', 'year' => 2016],
                        ['name' => 'دبلومة الليزر في التجميل', 'institution' => 'الجامعة الأمريكية بالقاهرة', 'year' => 2018],
                    ],
                    'awards' => [
                        ['title' => 'جائزة أفضل عرض علمي في علاج الصدفية', 'organization' => 'المؤتمر الدولي للأمراض الجلدية بالقاهرة', 'year' => 2022],
                    ],
                ],
                'nurse' => [
                    'name' => 'أ. دعاء محمد فتحي',
                    'phone' => '01090000112',
                    'email' => 'doaa.nurse@example.com',
                    'title' => 'أخصائية تمريض وجلسات ليزر',
                    'medical_license_number' => 'NL-2019-4416',
                ],
                'secretary' => [
                    'name' => 'أ. ياسمين وليد حسن',
                    'phone' => '01090000113',
                    'email' => 'yasmin.reception@example.com',
                    'title' => 'مسؤولة الاستقبال وتنسيق الجلسات',
                ],
                'branches' => [
                    ['name' => 'فرع الشيخ زايد', 'phone' => '0238510274', 'address' => 'الجيزة - الشيخ زايد - مول أركان بلازا، مبنى العيادات الدور الثاني', 'google_maps_url' => 'https://maps.google.com/?q=30.0199,30.9806', 'latitude' => 30.0199, 'longitude' => 30.9806],
                    ['name' => 'فرع المهندسين', 'phone' => '0233026591', 'address' => 'الجيزة - المهندسين - 27 شارع شهاب', 'google_maps_url' => 'https://maps.google.com/?q=30.0541,31.1997', 'latitude' => 30.0541, 'longitude' => 31.1997],
                ],
                'schedule' => [
                    [0, 'saturday', '12:00:00', '16:00:00', 10], [0, 'saturday', '18:00:00', '21:00:00', 6],
                    [1, 'sunday', '16:00:00', '21:00:00', 10],
                    [0, 'monday', '12:00:00', '16:00:00', 10],
                    [1, 'tuesday', '16:00:00', '21:00:00', 10],
                    [0, 'wednesday', '12:00:00', '16:00:00', 10], [0, 'wednesday', '18:00:00', '21:00:00', 6],
                    [1, 'thursday', '15:00:00', '20:00:00', 10],
                ],
                'services' => [
                    'الكشف والاستشارات' => [
                        ['title' => 'كشف جلدية', 'price' => 400.00, 'duration' => 20, 'description' => 'فحص الجلد والشعر والأظافر وتشخيص الحالة ووضع خطة العلاج.', 'instructions' => 'يفضل الحضور بدون مكياج أو كريمات على المنطقة المصابة.'],
                        ['title' => 'استشارة متابعة', 'price' => 200.00, 'duration' => 15, 'description' => 'متابعة الاستجابة للعلاج خلال أسبوعين من الكشف.', 'instructions' => 'صالحة خلال 14 يوماً من الكشف الأصلي.'],
                    ],
                    'جلسات التجميل والليزر' => [
                        ['title' => 'جلسة تقشير كيميائي', 'price' => 1200.00, 'duration' => 40, 'description' => 'تقشير بالأحماض الطبية لعلاج آثار حب الشباب والتصبغات.', 'instructions' => 'أوقف الريتينويد قبل الجلسة بـ 5 أيام وتجنب الشمس بعدها.'],
                        ['title' => 'جلسة ليزر فراكشنال', 'price' => 2500.00, 'duration' => 45, 'description' => 'ليزر فراكشنال لعلاج الندبات والمسام الواسعة وتجديد البشرة.', 'instructions' => 'استخدم واقي شمس يومياً لمدة أسبوعين بعد الجلسة.'],
                    ],
                ],
                'video' => ['booking_mode' => 'auto_confirm', 'consultation_fee' => 300.00, 'duration_minutes' => 20, 'payment_window_hours' => 2, 'is_enabled' => true],
                'coupon' => 'SKIN10',
                'patients' => ['ahmed', 'khaled'],
            ],
        ];
    }
}
