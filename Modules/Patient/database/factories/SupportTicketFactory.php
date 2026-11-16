<?php

namespace Modules\Patient\Database\Factories;

use App\Models\Clinic;
use Modules\Patient\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupportTicketFactory extends Factory
{
    protected $model = \Modules\Patient\Models\SupportTicket::class;

    public function definition(): array
    {
        $tickets = [
            ['sub' => 'طلب إضافة فرع جديد في المنظومة', 'desc' => 'نحتاج إضافة فرع التجمع الخامس وضبط ساعات العمل الخاصة به.'],
            ['sub' => 'استفسار عن ربط حساب Paymob بالعيادة', 'desc' => 'يرجى المساعدة في إضافة مفاتيح الربط لتفعيل الدفع المسبق.'],
            ['sub' => 'مشكلة في إرسال رسائل WhatsApp التلقائية', 'desc' => 'رسائل التذكير لا تصل للمرضى منذ صباح اليوم.'],
            ['sub' => 'طلب تحديث شعار العيادة على المتجر', 'desc' => 'تم رفع اللوجو الجديد ونحتاج تحديث تطبيق الأندرويد والآيفون.'],
        ];

        $t = fake()->randomElement($tickets);

        return [
            'clinic_id' => Clinic::factory(),
            'subject' => $t['sub'],
            'description' => $t['desc'],
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'status' => fake()->randomElement(['open', 'in_progress', 'resolved']),
            'assigned_to' => User::factory(),
        ];
    }
}
