<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\Verification\VerificationEvidenceService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ClinicFlowBaselineSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Clinic flow baseline is disabled in production.');
            return;
        }

        $this->seedSpecialties();
        $permissions = $this->seedPermissions();
        $clinicConfigs = [
            ['slug' => 'clinic-flow-amal', 'short' => 'AMAL01', 'name' => 'مجمع الأمل الطبي', 'phone' => '01234567890', 'specialty' => 'pediatrics', 'color' => '#0284C7'],
            ['slug' => 'clinic-flow-cardiac', 'short' => 'CARD02', 'name' => 'مركز القلب الحديث', 'phone' => '01123456781', 'specialty' => 'cardiology', 'color' => '#DC2626'],
            ['slug' => 'clinic-flow-derma', 'short' => 'DERM03', 'name' => 'عيادة النخبة الجلدية', 'phone' => '01012345672', 'specialty' => 'dermatology', 'color' => '#7C3AED'],
        ];

        $clinics = [];
        foreach ($clinicConfigs as $index => $config) {
            $specialty = Specialty::where('slug', $config['specialty'])->firstOrFail();
            $clinic = Clinic::withoutEvents(function () use ($config, $specialty, $index) {
                $existing = Clinic::where('slug', $config['slug'])->first();
                if (! $existing) {
                    $existing = Clinic::where('doctor_phone', $config['phone'])->first();
                }
                $attributes = [
                        'slug' => $config['slug'],
                        'name' => $config['name'], 'doctor_name' => ['د. سارة أحمد حسن', 'د. كريم محمود', 'د. ليلى عادل'][$index],
                        'doctor_phone' => $config['phone'], 'doctor_email' => "doctor{$index}@clinicflows.test",
                        'specialty_id' => $specialty->id, 'primary_color' => $config['color'], 'secondary_color' => '#F8FAFC',
                        'description' => 'بيانات ثابتة للاختبار المحلي لتدفقات المريض والطبيب.', 'status' => 'active',
                        'app_type' => $index === 0 ? 'workspace' : 'white_label', 'is_central_tenant' => $index === 0,
                        'database_name' => config('tenancy.default_tenant_database', 'dlinic_app'),
                        'workspace_short_code' => $config['short'], 'workspace_qr_token' => hash('sha256', $config['slug'].'-clinic-flow'),
                        'starts_at' => Carbon::today()->subMonth(), 'ends_at' => Carbon::today()->addYear(),
                    ];
                if ($existing) {
                    $existing->fill($attributes);
                    $existing->save();
                    return $existing->fresh();
                }
                return Clinic::create($attributes);
            });
            $clinics[] = $clinic;
            $this->seedClinicGraph($clinic, $index, $permissions);
        }

        $this->seedPatients($clinics);

        app(VerificationEvidenceService::class)->record([
            'action' => 'seed.baseline.upserted',
            'description' => 'Clinic flow baseline upserted',
            'result' => 'passed',
            'metadata' => ['clinic_slugs' => array_column($clinicConfigs, 'slug'), 'clinic_count' => count($clinics)],
        ]);

        $this->command?->info('Clinic flow baseline ready: '.implode(', ', array_map(fn ($clinic) => "{$clinic->slug}#{$clinic->id}", $clinics)));
    }

    private function seedSpecialties(): void
    {
        foreach ([
            ['slug' => 'pediatrics', 'name' => 'طب الأطفال'],
            ['slug' => 'cardiology', 'name' => 'أمراض القلب'],
            ['slug' => 'dermatology', 'name' => 'الأمراض الجلدية'],
        ] as $specialty) {
            Specialty::updateOrCreate(['slug' => $specialty['slug']], ['name' => $specialty['name'], 'description' => 'تخصص طبي معتمد', 'is_active' => true]);
        }
    }

    private function seedPermissions(): array
    {
        $permissions = [];
        foreach (['manage_appointments', 'confirm_appointments', 'manage_branch_schedule'] as $key) {
            $permissions[$key] = Permission::updateOrCreate(['key' => $key], ['name' => $key, 'description' => 'Clinic flow permission', 'is_active' => true]);
        }
        return $permissions;
    }

    private function seedClinicGraph(Clinic $clinic, int $index, array $permissions): void
    {
        $clinicId = (int) $clinic->id;
        $role = Role::withoutGlobalScopes()->updateOrCreate(['clinic_id' => $clinicId, 'name' => 'Clinic Flow Doctor'], ['is_default' => true]);
        $role->permissions()->syncWithoutDetaching(array_map(fn ($permission) => $permission->id, $permissions));

        $doctorPhones = ['01234567890', '01123456781', '01012345672'];
        $doctor = ClinicStaff::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'phone' => $doctorPhones[$index]],
            [
                'role_id' => $role->id, 'staff_type' => 'doctor', 'name' => ['د. سارة أحمد حسن', 'د. كريم محمود', 'د. ليلى عادل'][$index],
                'title' => 'استشاري', 'specialty' => $clinic->specialty?->name, 'experience_years' => 10 + $index,
                'bio' => 'طبيب تجريبي لتدفقات الحجز.', 'email' => "doctor{$index}@clinicflows.test",
                'password' => $index === 0 ? '123456789' : 'doctor12345', 'is_active' => true,
            ]
        );

        $branch = Branch::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'name' => 'الفرع الرئيسي'],
            ['phone' => '02'.str_pad((string) (30000000 + $index), 8, '0', STR_PAD_LEFT), 'address' => 'القاهرة - الفرع الرئيسي', 'status' => 'active', 'latitude' => 30.05 + $index / 100, 'longitude' => 31.23 + $index / 100]
        );
        $doctor->branches()->syncWithoutDetaching([$branch->id]);

        $category = Category::withoutGlobalScopes()->updateOrCreate(['clinic_id' => $clinicId, 'name' => 'الاستشارات الطبية'], []);
        $service = Service::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'title' => 'كشف واستشارة عامة'],
            ['branch_id' => null, 'category_id' => $category->id, 'price' => 250 + ($index * 50), 'estimated_duration' => '30', 'description' => 'كشف طبي شامل', 'is_active' => true]
        );

        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'] as $day) {
            Schedule::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinicId, 'branch_id' => $branch->id, 'clinic_staff_id' => $doctor->id, 'day_of_week' => $day, 'start_time' => '09:00:00'],
                ['end_time' => '17:00:00', 'slot_duration' => 30, 'capacity' => null, 'is_active' => true]
            );
        }

        $exceptionDate = Carbon::today()->addDays(10 + $index)->toDateString();
        ScheduleException::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId, 'branch_id' => $branch->id, 'clinic_staff_id' => $doctor->id, 'date' => $exceptionDate],
            ['is_closed' => true, 'reason' => 'إجازة دورية للعيادة']
        );

        ClinicAppointmentSetting::withoutGlobalScopes()->updateOrCreate(
            ['clinic_id' => $clinicId],
            ['is_time_slot_enabled' => true, 'booking_window_days' => 30, 'requires_approval' => false, 'payment_timeout_hours' => 10, 'followup_window_days' => 14, 'followup_fee' => 0, 'deposit_type' => 'none', 'deposit_amount' => 0]
        );

        $this->seedAppointments($clinic, $branch, $doctor, $service);
    }

    private function seedPatients(array $clinics): void
    {
        $primary = $clinics[0];
        $global = PatientGlobalProfile::updateOrCreate(
            ['phone' => '01099248764'],
            ['name' => 'محمد سامح', 'email' => 'patient@clinicflows.test', 'password' => 'mosaber305', 'gender' => 'male', 'birth_date' => '1992-05-12', 'age' => 34, 'terms_accepted_at' => now(), 'phone_verified_at' => now()]
        );
        $patients = [
            ['phone' => '01099248764', 'name' => 'محمد سامح', 'gender' => 'male', 'global_profile_id' => $global->id, 'password' => 'mosaber305'],
            ['phone' => '01011112223', 'name' => 'سلمى حسن', 'gender' => 'female', 'password' => 'patient12345'],
            ['phone' => '01011113334', 'name' => 'عمر خالد', 'gender' => 'male', 'password' => 'patient12345'],
            ['phone' => '01011114445', 'name' => 'نور علي', 'gender' => 'female', 'password' => 'patient12345'],
        ];
        foreach ($patients as $i => $data) {
            Patient::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $primary->id, 'phone' => $data['phone']],
                ['name' => $data['name'], 'email' => "patient{$i}@clinicflows.test", 'gender' => $data['gender'], 'global_profile_id' => $data['global_profile_id'] ?? null, 'password' => $data['password'], 'phone_verified_at' => now(), 'locale' => 'ar']
            );
        }
        foreach ([$clinics[1], $clinics[2]] as $clinic) {
            Patient::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'phone' => '01099248764'],
                ['name' => 'محمد سامح', 'email' => 'patient@clinicflows.test', 'gender' => 'male', 'global_profile_id' => $global->id, 'password' => 'mosaber305', 'phone_verified_at' => now(), 'locale' => 'ar']
            );
        }
    }

    private function seedAppointments(Clinic $clinic, Branch $branch, ClinicStaff $doctor, Service $service): void
    {
        $patient = Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)->where('phone', '01099248764')->first();
        if (! $patient) return;
        $upcoming = Carbon::today()->addDays(2)->toDateString();
        $past = Carbon::today()->subDays(2)->toDateString();
        $rows = [
            ['date' => $upcoming, 'start' => '10:00:00', 'status' => 'confirmed'],
            ['date' => $past, 'start' => '11:00:00', 'status' => 'completed'],
            ['date' => $past, 'start' => '12:00:00', 'status' => 'cancelled'],
        ];
        foreach ($rows as $row) {
            $key = "clinic-flow-{$clinic->id}-{$patient->id}-{$row['date']}-{$row['start']}";
            $appointment = Appointment::withoutGlobalScopes()->updateOrCreate(
                ['clinic_id' => $clinic->id, 'idempotency_key' => $key],
                ['branch_id' => $branch->id, 'patient_id' => $patient->id, 'clinic_staff_id' => $doctor->id, 'service_id' => $service->id, 'appointment_date' => $row['date'], 'start_time' => $row['start'], 'end_time' => Carbon::parse($row['start'])->addMinutes(30)->format('H:i:s'), 'status' => $row['status'], 'payment_method' => 'cash', 'payment_status' => 'unpaid', 'remaining_amount' => $service->price, 'notes' => 'Baseline fixture']
            );
            if (Schema::hasTable('appointment_histories')) {
                DB::table('appointment_histories')->updateOrInsert(['appointment_id' => $appointment->id, 'to_status' => $row['status']], ['clinic_id' => $clinic->id, 'from_status' => null, 'actor_type' => self::class, 'reason' => 'Baseline fixture', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
