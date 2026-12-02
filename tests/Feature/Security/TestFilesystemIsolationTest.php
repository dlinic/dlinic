<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TestFilesystemIsolationTest extends TestCase
{
    public function test_backup_cleanup_and_upload_disks_cannot_use_the_projects_storage_tree(): void
    {
        $normalize = static fn (string $path): string => strtolower(str_replace('\\', '/', $path));
        $isolated = $normalize(storage_path());
        $this->assertStringStartsWith($normalize(realpath(sys_get_temp_dir())).'/my_clinic_phpunit_storage_', $isolated);
        $this->assertNotSame($normalize(base_path('storage')), $isolated);
        $this->assertStringStartsWith($isolated.'/', $normalize(storage_path('app/private/tenant-backups/clinic_1')));
        foreach (['local', 'public'] as $disk) {
            $this->assertStringStartsWith($isolated.'/', $normalize(config("filesystems.disks.{$disk}.root")));
            $path = 'filesystem-isolation/'.bin2hex(random_bytes(8)).'.txt';
            Storage::disk($disk)->put($path, 'isolated fixture');
            $this->assertStringStartsWith($isolated.'/', $normalize(Storage::disk($disk)->path($path)));
            $this->assertFileExists(Storage::disk($disk)->path($path));
            Storage::disk($disk)->delete($path);
        }
    }
}
