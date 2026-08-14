<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicFactory extends Factory
{
    protected $model = Clinic::class;

    public function definition(): array
    {
        $doctorTitles = ['أ.د.', 'د.', 'دكتور'];
        $doctorFirstNames = ['أحمد', 'محمد', 'محمود', 'خالد', 'سامح', 'عمرو', 'طارق', 'ياسر', 'مصطفى', 'شريف'];
        $doctorLastNames = ['عبد العزيز', 'فهمي', 'الشافعي', 'السيد', 'الحسيني', 'عثمان', 'رضا', 'سليمان'];

        $doctorName = fake()->randomElement($doctorTitles) . ' ' . fake()->randomElement($doctorFirstNames) . ' ' . fake()->randomElement($doctorLastNames);

        $clinicPrefixes = ['عيادات', 'مركز', 'مجمع عيادات', 'عيادة'];
        $clinicNames = ['الشفاء التخصصي', 'السلام الطبي', 'الأمل والحيـاة', 'النور التخصصية', 'الزهراء العائلية', 'الحكمة الطبية'];

        $clinicTitle = fake()->randomElement($clinicPrefixes) . ' ' . fake()->randomElement($clinicNames);

        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->numerify('#######');

        return [
            'user_id' => User::factory(),
            'specialty_id' => Specialty::factory(),
            'doctor_name' => $doctorName,
            'doctor_phone' => $phone,
            'doctor_email' => fake()->safeEmail(),
            'name' => $clinicTitle,
            'description' => 'عيادة متخصصة تقدم أفضل خدمات الرعاية الطبية بأحدث الأجهزة والتقنيات مع طاقم طبي متميز.',
            'logo' => null,
            'primary_color' => fake()->randomElement(['#1E88E5', '#43A047', '#00ACC1', '#8E24AA', '#D81B60']),
            'secondary_color' => fake()->randomElement(['#BBDEFB', '#C8E6C9', '#B2EBF2', '#E1BEE7', '#F8BBD0']),
            'status' => 'active',
            'app_store_status' => 'published',
            'google_play_status' => 'published',
        ];
    }
}
