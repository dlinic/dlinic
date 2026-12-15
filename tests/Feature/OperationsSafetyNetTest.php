<?php

namespace Tests\Feature;

use App\Jobs\SendClinicBroadcastPushJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Notification\Services\AdminNotificationService;
use Modules\Notification\Services\PushNotificationService;
use Tests\TestCase;

/** Nightly file backup, broadcast retries and failed-job alerts. */
class OperationsSafetyNetTest extends TestCase
{
    use RefreshDatabase;

    public function test_files_backup_copies_new_uploads_once_and_the_key_files(): void
    {
        $root = storage_path('framework/testing/files-backup-'.uniqid());
        Storage::fake('r2_private');
        Storage::disk('r2_private')->put('lab_reports/4/a.pdf', 'pdf-bytes');
        Storage::disk('r2_private')->put('chat/1/b.jpg', 'jpg-bytes');
        File::ensureDirectoryExists(storage_path('app/private'));
        $keyExisted = is_file(storage_path('app/private/booking-qr-key.pem'));
        if (! $keyExisted) {
            File::put(storage_path('app/private/booking-qr-key.pem'), 'test-key');
        }
        config([
            'backup.files_path' => $root.'/files',
            'backup.keys_path' => $root.'/keys',
            'backup.file_disks' => ['r2_private'],
        ]);

        try {
            $this->artisan('files:backup')->expectsOutputToContain('OK r2_private: 2 new of 2')->assertSuccessful();
            $this->assertSame('pdf-bytes', File::get($root.'/files/r2_private/lab_reports/4/a.pdf'));
            $this->assertFileExists($root.'/keys/booking-qr-key.pem');

            // A second night fetches nothing again; a new upload is fetched alone.
            Storage::disk('r2_private')->put('chat/1/c.jpg', 'new');
            $this->artisan('files:backup')->expectsOutputToContain('OK r2_private: 1 new of 3')->assertSuccessful();
        } finally {
            File::deleteDirectory($root);
            if (! $keyExisted) {
                File::delete(storage_path('app/private/booking-qr-key.pem'));
            }
        }
    }

    public function test_broadcast_retries_only_the_devices_that_failed(): void
    {
        Queue::fake();
        $push = \Mockery::mock(PushNotificationService::class);
        $push->shouldReceive('sendWithReport')->once()->with(['a', 'b', 'c'], 'T', 'M', [])
            ->andReturn(['succeeded_tokens' => ['a', 'c'], 'failed_tokens' => ['b'], 'all_succeeded' => false]);
        $this->app->instance(PushNotificationService::class, $push);

        (new SendClinicBroadcastPushJob(['a', 'b', 'c'], 'T', 'M'))->handle();

        Queue::assertPushed(SendClinicBroadcastPushJob::class, fn ($job) => $job->tokens === ['b'] && $job->round === 2);
        Queue::assertPushed(SendClinicBroadcastPushJob::class, 1);

        // The last round gives up instead of queueing more.
        Queue::fake();
        $push2 = \Mockery::mock(PushNotificationService::class);
        $push2->shouldReceive('sendWithReport')->once()->andReturn(['succeeded_tokens' => [], 'failed_tokens' => ['b'], 'all_succeeded' => false]);
        $this->app->instance(PushNotificationService::class, $push2);
        (new SendClinicBroadcastPushJob(['b'], 'T', 'M', [], SendClinicBroadcastPushJob::MAX_ROUNDS))->handle();
        Queue::assertNothingPushed();
    }

    public function test_a_job_that_failed_for_good_alerts_the_admins_once_per_ten_minutes(): void
    {
        $alerts = \Mockery::mock(AdminNotificationService::class);
        $alerts->shouldReceive('sendToAdmins')->once()
            ->withArgs(fn (...$args) => str_contains((string) ($args[1] ?? ''), 'SendClinicBroadcastPushJob'));
        $this->app->instance(AdminNotificationService::class, $alerts);

        $job = new SyncJob($this->app, json_encode(['displayName' => SendClinicBroadcastPushJob::class, 'job' => 'x', 'data' => []]), 'sync', 'notifications');
        event(new JobFailed('sync', $job, new \RuntimeException('provider down')));
        event(new JobFailed('sync', $job, new \RuntimeException('provider down again')));
    }
}
