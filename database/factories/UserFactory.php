<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $arabicFirstNames = ['محمد', 'أحمد', 'محمود', 'علي', 'عبد الله', 'حسن', 'حسين', 'إبراهيم', 'عمر', 'خالد'];
        $arabicLastNames = ['السيد', 'عبد الرحمن', 'مصطفى', 'إبراهيم', 'عثمان', 'الشريف', 'منصور', 'صالح'];

        $name = fake()->randomElement($arabicFirstNames) . ' ' . fake()->randomElement($arabicLastNames);
        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->numerify('########');

        return [
            'name' => $name,
            'email' => strtolower(fake()->unique()->safeEmail()),
            'phone' => $phone,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function rootAdmin(): static
    {
        return $this->state(fn () => ['is_super_admin' => true])
            ->afterCreating(function (\App\Models\User $user): void {
                $root = app(\App\Services\Admin\AdminPermissionSetupService::class)->syncCatalog();
                $user->assignRole($root);
            });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
