<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The platform seeder used to switch on a made-up "update 1.2.0" popup and three
 * sample promo banners, so every patient saw them. Turn off only those exact
 * seeded rows; anything the admin created or edited is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $connections = array_unique([config('tenancy.central_connection', 'central'), config('database.default')]);
        foreach ($connections as $connection) {
            try {
                $this->deactivate((string) $connection);
            } catch (Throwable) {
                // Connection not configured here (e.g. tests); nothing to clean.
            }
        }
    }

    private function deactivate(string $connection): void
    {
        if (Schema::connection($connection)->hasTable('app_versions')) {
            DB::connection($connection)->table('app_versions')
                ->where('latest_version', '1.2.0')
                ->whereIn('update_title', [
                    'تحديث جديد لتطبيق دلينيك (نسخة 1.2.0)',
                    'تحديث دلينيك الجديد على App Store',
                ])
                ->update(['is_active' => false]);
        }

        if (Schema::connection($connection)->hasTable('in_app_banners')) {
            DB::connection($connection)->table('in_app_banners')
                ->whereIn('title', [
                    'استشارات الفيديو الطبية عن بُعد',
                    'فحص دوري وتقييم نمو الأطفال',
                    'متجر المستلزمات والأجهزة الطبية',
                ])
                ->whereIn('image_path', [
                    '/images/banners/telemedicine_banner.svg',
                    '/images/banners/pediatric_banner.svg',
                    '/images/banners/store_banner.svg',
                ])
                ->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        // Data clean-up only; re-enable from the admin panel if needed.
    }
};
