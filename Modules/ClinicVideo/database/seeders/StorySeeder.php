<?php

namespace Modules\ClinicVideo\Database\Seeders;

use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\ClinicVideo\Models\Story;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class StorySeeder extends Seeder
{
    public function run(): void
    {
        $tenantManager = app(TenantManager::class);
        $clinics = Clinic::all();

        if ($clinics->isEmpty()) {
            $this->command?->error('No clinics found. Please seed clinics first.');
            return;
        }

        $now = Carbon::now();

        foreach ($clinics as $clinic) {
            $tenantManager->setTenant($clinic);

            $targetDir = storage_path('app/public/stories/' . $clinic->id);
            if (!File::exists($targetDir)) {
                File::makeDirectory($targetDir, 0755, true);
            }

            $storyFiles = [
                'story_1.mp4',
                'story_2.mp4',
                'story_3.mp4',
                'story_4.mp4',
            ];

            foreach ($storyFiles as $file) {
                $dest = $targetDir . '/' . $file;
                if (!File::exists($dest)) {
                    File::put($dest, 'sample clinical educational story video stream');
                }
            }

            $branches = Branch::where('clinic_id', $clinic->id)->pluck('id')->all();
            $primaryBranchId = !empty($branches) ? $branches[0] : null;
            $secondaryBranchId = count($branches) > 1 ? $branches[1] : $primaryBranchId;

            try {
                \Illuminate\Support\Facades\DB::connection('tenant')->statement('SET FOREIGN_KEY_CHECKS=0;');
                \Illuminate\Support\Facades\DB::connection('tenant')->table('story_views')->where('clinic_id', $clinic->id)->delete();
                \Illuminate\Support\Facades\DB::connection('tenant')->table('story_likes')->where('clinic_id', $clinic->id)->delete();
                \Illuminate\Support\Facades\DB::connection('tenant')->table('stories')->where('clinic_id', $clinic->id)->delete();
                \Illuminate\Support\Facades\DB::connection('tenant')->statement('SET FOREIGN_KEY_CHECKS=1;');
            } catch (\Throwable $e) {
                // Ignore connection errors if table is clean
            }

            $isPediatrics = str_contains($clinic->slug, 'pediatric') || str_contains($clinic->name, 'أطفال');

            if ($isPediatrics) {
                $stories = [
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $primaryBranchId,
                        'title'            => 'نصائح هامة لتغذية الأطفال الرضع في الشهور الأولى',
                        'video_path'       => 'stories/' . $clinic->id . '/story_1.mp4',
                        'duration_seconds' => 35,
                        'views_count'      => 85,
                        'likes_count'      => 24,
                        'uploaded_at'      => $now->copy()->subHours(5),
                        'expires_at'       => $now->copy()->subHours(5)->addHours(24),
                    ],
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $secondaryBranchId,
                        'title'            => 'كيفية التعامل السريع مع ارتفاع درجات الحرارة المفاجئ عند الرضيع',
                        'video_path'       => 'stories/' . $clinic->id . '/story_2.mp4',
                        'duration_seconds' => 45,
                        'views_count'      => 142,
                        'likes_count'      => 38,
                        'uploaded_at'      => $now->copy()->subHours(3),
                        'expires_at'       => $now->copy()->subHours(3)->addHours(24),
                    ],
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $primaryBranchId,
                        'title'            => 'تحديث جدول التطعيمات الإضافية والتحصينات الوقائية لعام 2026',
                        'video_path'       => 'stories/' . $clinic->id . '/story_3.mp4',
                        'duration_seconds' => 28,
                        'views_count'      => 96,
                        'likes_count'      => 19,
                        'uploaded_at'      => $now->copy()->subHours(1),
                        'expires_at'       => $now->copy()->subHours(1)->addHours(24),
                    ],
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $secondaryBranchId,
                        'title'            => 'جولة في أحدث غرف الكشف وركن الألعاب الترفيهي للأطفال',
                        'video_path'       => 'stories/' . $clinic->id . '/story_4.mp4',
                        'duration_seconds' => 22,
                        'views_count'      => 64,
                        'likes_count'      => 15,
                        'uploaded_at'      => $now->copy()->subMinutes(25),
                        'expires_at'       => $now->copy()->subMinutes(25)->addHours(24),
                    ],
                ];
            } else {
                $stories = [
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $primaryBranchId,
                        'title'            => 'الطريقة الصحيحة لغسيل وتنظيف الأسنان والعناية باللثة الحساسة',
                        'video_path'       => 'stories/' . $clinic->id . '/story_1.mp4',
                        'duration_seconds' => 40,
                        'views_count'      => 110,
                        'likes_count'      => 32,
                        'uploaded_at'      => $now->copy()->subHours(6),
                        'expires_at'       => $now->copy()->subHours(6)->addHours(24),
                    ],
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $secondaryBranchId,
                        'title'            => 'خطوات زراعة الأسنان الفورية الرقمية الموجهة بدون جراحة تقليدية',
                        'video_path'       => 'stories/' . $clinic->id . '/story_2.mp4',
                        'duration_seconds' => 50,
                        'views_count'      => 185,
                        'likes_count'      => 54,
                        'uploaded_at'      => $now->copy()->subHours(4),
                        'expires_at'       => $now->copy()->subHours(4)->addHours(24),
                    ],
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $primaryBranchId,
                        'title'            => 'إرشادات هامة للحفاظ على نتائج تبييض الأسنان بالليزر',
                        'video_path'       => 'stories/' . $clinic->id . '/story_3.mp4',
                        'duration_seconds' => 30,
                        'views_count'      => 120,
                        'likes_count'      => 29,
                        'uploaded_at'      => $now->copy()->subHours(2),
                        'expires_at'       => $now->copy()->subHours(2)->addHours(24),
                    ],
                    [
                        'clinic_id'        => $clinic->id,
                        'branch_id'        => $secondaryBranchId,
                        'title'            => 'جولة داخل وحدة التعقيم المركزية وأجهزة الأشعة المقطعية ثلاثية الأبعاد',
                        'video_path'       => 'stories/' . $clinic->id . '/story_4.mp4',
                        'duration_seconds' => 25,
                        'views_count'      => 90,
                        'likes_count'      => 21,
                        'uploaded_at'      => $now->copy()->subMinutes(30),
                        'expires_at'       => $now->copy()->subMinutes(30)->addHours(24),
                    ],
                ];
            }

            foreach ($stories as $storyData) {
                Story::create($storyData);
            }
        }

        $tenantManager->switchCentral();
        $this->command?->info('Successfully seeded realistic clinical stories for all clinics.');
    }
}
