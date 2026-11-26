<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class MoSaberE2ESeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure Specialties exist on central
        $pediatrics = Specialty::on('central')->firstOrCreate(
            ['slug' => 'pediatrics'],
            ['name' => 'طب الأطفال', 'description' => 'طب الأطفال وحديثي الولادة', 'is_active' => true]
        );

        $dentistry = Specialty::on('central')->firstOrCreate(
            ['slug' => 'dentistry'],
            ['name' => 'طب الأسنان', 'description' => 'طب وجراحة الأسنان', 'is_active' => true]
        );

        $ophthalmology = Specialty::on('central')->firstOrCreate(
            ['slug' => 'ophthalmology'],
            ['name' => 'طب العيون', 'description' => 'جراحة وطب العيون', 'is_active' => true]
        );

        // 2. Admin User
        $admin = User::on('central')->firstOrCreate(
            ['phone' => '01015949894'],
            [
                'name' => 'Dr. Admin',
                'email' => 'admin.e2e@dlinic.com',
                'password' => Hash::make('password123'),
            ]
        );

        // 3. Clinic 1: Pediatrics (Doctor: د. سارة أحمد حسن)
        $clinic1 = Clinic::on('central')->firstOrCreate(
            ['slug' => 'elamal-pediatrics'],
            [
                'name' => 'مجمع الأمل الطبي للأطفال',
                'doctor_name' => 'د. سارة أحمد حسن',
                'doctor_phone' => '01234567890',
                'doctor_email' => 'sara.ahmed@gmail.com',
                'specialty_id' => $pediatrics->id,
                'app_type' => 'workspace',
                'primary_color' => '#0284C7',
                'secondary_color' => '#E0F2FE',
                'description' => 'عيادة متخصصة في طب الأطفال وحديثي الولادة',
                'status' => 'active',
                'workspace_short_code' => 'AMAL01',
                'workspace_qr_token' => 'qr_amal01_token',
                'database_name' => 'my_clinic',
                'is_central_tenant' => true,
                'user_id' => $admin->id,
            ]
        );

        // 4. Clinic 2: Dentistry (Doctor: د. طارق محمود المنشاوي)
        $clinic2 = Clinic::on('central')->firstOrCreate(
            ['slug' => 'nokhba-dental'],
            [
                'name' => 'مركز النخبة لطب الأسنان',
                'doctor_name' => 'د. طارق محمود المنشاوي',
                'doctor_phone' => '01122334455',
                'doctor_email' => 'tarek.dental@gmail.com',
                'specialty_id' => $dentistry->id,
                'app_type' => 'workspace',
                'primary_color' => '#0D9488',
                'secondary_color' => '#CCFBF1',
                'description' => 'مركز متكامل لزراعة وتجميل الأسنان',
                'status' => 'active',
                'workspace_short_code' => 'NOKHBA02',
                'workspace_qr_token' => 'qr_nokhba02_token',
                'database_name' => 'my_clinic',
                'is_central_tenant' => false,
                'user_id' => $admin->id,
            ]
        );

        // 5. Clinic 3: Ophthalmology (Doctor: د. كريم سامي الشريف - for new user addition)
        $clinic3 = Clinic::on('central')->firstOrCreate(
            ['slug' => 'sherif-eyes'],
            [
                'name' => 'عيادة الشريف للعيون',
                'doctor_name' => 'د. كريم سامي الشريف',
                'doctor_phone' => '01555667788',
                'doctor_email' => 'sherif.eyes@gmail.com',
                'specialty_id' => $ophthalmology->id,
                'app_type' => 'workspace',
                'primary_color' => '#4F46E5',
                'secondary_color' => '#EEF2FF',
                'description' => 'جراحة العيون وتصحيح الإبصار بالليزك',
                'status' => 'active',
                'workspace_short_code' => 'SHERIF03',
                'workspace_qr_token' => 'qr_sherif03_token',
                'database_name' => 'my_clinic',
                'is_central_tenant' => false,
                'user_id' => $admin->id,
            ]
        );

        // 6. Branches, Services, and Schedules for each clinic
        $clinics = [$clinic1, $clinic2, $clinic3];
        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        foreach ($clinics as $clinic) {
            ClinicFeature::updateOrCreate(
                ['clinic_id' => $clinic->id, 'feature_id' => $onlineBooking->id],
                ['is_enabled' => true, 'is_active' => true, 'price' => 0, 'enabled_at' => now()]
            );

            $branch = Branch::firstOrCreate(
                ['clinic_id' => $clinic->id, 'name' => 'الفرع الرئيسي'],
                [
                    'address' => 'شارع التحرير، الدقي',
                    'phone' => $clinic->doctor_phone,
                    'status' => 'active',
                ]
            );

            $service = Service::firstOrCreate(
                ['clinic_id' => $clinic->id, 'title' => 'كشف واستشارة طبية'],
                [
                    'price' => 350.00,
                    'estimated_duration' => 30,
                    'is_active' => true,
                    'description' => 'فحص سريري شامل وتقديم التقرير الطبي',
                ]
            );

            // Schedules for all 7 days of the week
            foreach (['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
                Schedule::firstOrCreate(
                    [
                        'clinic_id' => $clinic->id,
                        'branch_id' => $branch->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'start_time' => '10:00:00',
                        'end_time' => '22:00:00',
                        'slot_duration' => 30,
                        'capacity' => 20,
                        'is_active' => true,
                    ]
                );
            }
        }

        // 7. Seed Mo Saber: Patient Global Profile & local patients in Clinic 1 & 2
        $hashedPassword = Hash::make('mosaber305');

        $globalMoSaber = PatientGlobalProfile::firstOrCreate(
            ['phone' => '01099248764'],
            [
                'name' => 'محمد صابر',
                'email' => 'mo.saber@dlinic.com',
                'password' => $hashedPassword,
                'gender' => 'male',
                'birth_date' => '1995-05-15',
                'terms_accepted_at' => Carbon::now()->subMonths(6),
                'phone_verified_at' => Carbon::now()->subMonths(6),
            ]
        );

        // Ensure password is set to 'mosaber305'
        $globalMoSaber->update(['password' => $hashedPassword]);

        // Link Mo Saber to Clinic 1 (Dr. Sara) and Clinic 2 (Dr. Tarek)
        Patient::updateOrCreate(
            ['clinic_id' => $clinic1->id, 'phone' => '01099248764'],
            [
                'name' => 'محمد صابر',
                'email' => 'mo.saber@dlinic.com',
                'password' => $hashedPassword,
                'gender' => 'male',
                'birth_date' => '1995-05-15',
                'global_profile_id' => $globalMoSaber->id,
            ]
        );

        Patient::updateOrCreate(
            ['clinic_id' => $clinic2->id, 'phone' => '01099248764'],
            [
                'name' => 'محمد صابر',
                'email' => 'mo.saber@dlinic.com',
                'password' => $hashedPassword,
                'gender' => 'male',
                'birth_date' => '1995-05-15',
                'global_profile_id' => $globalMoSaber->id,
            ]
        );
    }
}
