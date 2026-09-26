<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Story;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class StorySeeder extends Seeder
{
    public function run(): void
    {
        $tenantManager = app(TenantManager::class);
        $clinic = Clinic::find(1);

        if (!$clinic) {
            $this->command?->error('Clinic with ID 1 not found.');
            return;
        }

        $tenantManager->setTenant($clinic);

        // Ensure storage directory exists
        $targetDir = storage_path('app/public/stories/1');
        if (!File::exists($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        // Source sample video if exists
        $sourceVideo = storage_path('app/public/clinic_videos/1/OXG8t411E7G2rbpAQoeCp9iZbV4zYu1n7a8ZY23P.mp4');

        $storyFiles = [
            'story_1.mp4',
            'story_2.mp4',
            'story_3.mp4',
            'story_4.mp4',
        ];

        foreach ($storyFiles as $file) {
            $dest = $targetDir . '/' . $file;
            if (!File::exists($dest)) {
                if (File::exists($sourceVideo)) {
                    File::copy($sourceVideo, $dest);
                } else {
                    // Create dummy file if source doesn't exist
                    File::put($dest, 'dummy video content');
                }
            }
        }

        $branches = Branch::pluck('id')->all();
        $primaryBranchId = !empty($branches) ? $branches[0] : null;
        $secondaryBranchId = count($branches) > 1 ? $branches[1] : $primaryBranchId;

        // Reset and clean up existing stories for clinic 1 so IDs start from 1
        \Illuminate\Support\Facades\DB::connection('tenant')->statement('SET FOREIGN_KEY_CHECKS=0;');
        \Illuminate\Support\Facades\DB::connection('tenant')->table('story_views')->truncate();
        \Illuminate\Support\Facades\DB::connection('tenant')->table('story_likes')->truncate();
        \Illuminate\Support\Facades\DB::connection('tenant')->table('stories')->truncate();
        \Illuminate\Support\Facades\DB::connection('tenant')->statement('SET FOREIGN_KEY_CHECKS=1;');

        $now = Carbon::now();

        $stories = [
            [
                'clinic_id' => 1,
                'branch_id' => $primaryBranchId,
                'title' => 'نصائح هامة لتغذية الأطفال الرضع في الشهور الأولى',
                'video_path' => 'stories/1/story_1.mp4',
                'duration_seconds' => 35,
                'views_count' => 18,
                'likes_count' => 5,
                'uploaded_at' => $now->copy()->subHours(5),
                'expires_at' => $now->copy()->subHours(5)->addHours(24),
            ],
            [
                'clinic_id' => 1,
                'branch_id' => $secondaryBranchId,
                'title' => 'كيفية التعامل مع ارتفاع درجات الحرارة المفاجئ عند الطفل',
                'video_path' => 'stories/1/story_2.mp4',
                'duration_seconds' => 45,
                'views_count' => 42,
                'likes_count' => 12,
                'uploaded_at' => $now->copy()->subHours(3),
                'expires_at' => $now->copy()->subHours(3)->addHours(24),
            ],
            [
                'clinic_id' => 1,
                'branch_id' => $primaryBranchId,
                'title' => 'تحديث جدول التطعيمات الإضافية لعام 2026',
                'video_path' => 'stories/1/story_3.mp4',
                'duration_seconds' => 28,
                'views_count' => 29,
                'likes_count' => 9,
                'uploaded_at' => $now->copy()->subHours(1),
                'expires_at' => $now->copy()->subHours(1)->addHours(24),
            ],
            [
                'clinic_id' => 1,
                'branch_id' => $secondaryBranchId,
                'title' => 'جولة في العيادة وركن الألعاب الترفيهي الجديد للأطفال',
                'video_path' => 'stories/1/story_4.mp4',
                'duration_seconds' => 20,
                'views_count' => 15,
                'likes_count' => 4,
                'uploaded_at' => $now->copy()->subMinutes(20),
                'expires_at' => $now->copy()->subMinutes(20)->addHours(24),
            ],
        ];

        foreach ($stories as $storyData) {
            Story::create($storyData);
        }

        $this->command?->info('Successfully seeded 4 stories for Clinic ID 1.');
    }
}
