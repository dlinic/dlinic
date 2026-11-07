<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connections = array_unique(array_filter([
            config('database.default'),
            config('tenancy.central_connection'),
        ]));

        $features = [
            [
                'name' => 'شاشة الطابور اللحظي الذكي',
                'key' => 'smart-queue',
                'description' => 'إظهار ترتيب المريض التقديري وزمن الانتظار المتوقع عبر التطبيق.',
                'price' => 250.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'المحادثة الطبية السريعة',
                'key' => 'medical-chat',
                'description' => 'تواصل ومحادثة فورية مع المريض وإرسال صور الفحوصات والتقارير الطبية.',
                'price' => 350.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'كوبونات الخصم والعروض الترويجية',
                'key' => 'discount-coupons',
                'description' => 'إتاحة إنشاء وتطبيق أكواد الخصم والعروض الترويجية عند تأكيد الحجز.',
                'price' => 200.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'بوابة الدفع الإلكتروني (Paymob)',
                'key' => 'online-payments',
                'description' => 'تحصيل كشف المريض أونلاين عبر بطاقات الماستركارد والفيزا ومحافِظ المحمول.',
                'price' => 400.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
            [
                'name' => 'مكالمات الفيديو والاستشارات الطبية',
                'key' => 'video-consultations',
                'description' => 'إجراء استشارات طبية عن بعد بصوت وصورة عالية الجودة.',
                'price' => 500.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ],
        ];

        foreach ($connections as $conn) {
            try {
                if (Schema::connection($conn)->hasTable('features')) {
                    foreach ($features as $f) {
                        $exists = DB::connection($conn)->table('features')->where('key', $f['key'])->first();
                        if (!$exists) {
                            DB::connection($conn)->table('features')->insert(array_merge($f, [
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]));
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep system feature catalog intact
    }
};
