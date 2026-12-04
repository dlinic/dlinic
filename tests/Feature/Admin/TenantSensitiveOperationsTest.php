<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\User;
use App\Services\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Services\Admin\MobileSessionService;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Services\DoctorKycService;
use Modules\ClinicVideo\Services\ContentModerationService;
use Modules\Patient\Models\Patient;
use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\Services\PaymentManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TenantSensitiveOperationsTest extends TestCase
{
    use RefreshDatabase;

    private array $temporaryDatabases = [];
    private Clinic $shared;
    private Clinic $sibling;
    private Clinic $isolated;

    public static function databaseModes(): array
    {
        return ['single database' => [false], 'multiple databases' => [true]];
    }

    private function prepareClinics(bool $multi): void
    {
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
        $admin = User::factory()->rootAdmin()->create();
        $this->actingAs($admin, 'web');
        $this->shared = Clinic::factory()->create(['user_id' => $admin->id, 'database_name' => null, 'app_type' => 'workspace']);
        $this->sibling = Clinic::factory()->create(['user_id' => $admin->id, 'database_name' => null, 'app_type' => 'workspace']);
        $this->isolated = Clinic::factory()->create(['user_id' => $admin->id, 'database_name' => 'isolated_security', 'app_type' => 'white_label']);

        if ($multi) {
            $paths = [];
            foreach (['shared_security', 'isolated_security'] as $name) {
                $path = tempnam(sys_get_temp_dir(), 'clinic_security_');
                $this->temporaryDatabases[] = $path;
                $paths[$name] = $path;
            }
            config([
                'tenancy.multi_database' => true,
                'tenancy.simulate_multi_database_in_tests' => true,
                'tenancy.central_connection' => 'sqlite',
                'tenancy.tenant_connection' => 'tenant',
                'tenancy.default_tenant_database' => 'shared_security',
                'tenancy.test_database_paths' => $paths,
                'database.connections.tenant' => ['driver' => 'sqlite', 'database' => $paths['shared_security'], 'prefix' => '', 'foreign_key_constraints' => true],
            ]);
            DB::purge('tenant');
            $manager = app(TenantManager::class);
            foreach (array_keys($paths) as $name) {
                $manager->runInDatabase($name, function () use ($manager): void {
                    Artisan::call('migrate', ['--database' => 'tenant', '--path' => $manager->getTenantMigrationPaths(), '--force' => true]);
                });
            }
        }

        $this->seedClinic($this->shared, 0);
        $this->seedClinic($this->sibling, 10);
        if ($multi) {
            $this->seedClinic($this->isolated, 0); // Deliberately repeat all local IDs in another database.
        }
        Http::preventStrayRequests();
        Http::fake();
    }

    private function inClinic(Clinic $clinic, callable $callback): mixed
    {
        return app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, $callback);
    }

    private function seedClinic(Clinic $clinic, int $offset): void
    {
        $this->inClinic($clinic, function () use ($clinic, $offset): void {
            $conn = DB::connection((new Patient())->getConnectionName());
            $id = 7 + $offset;
            $conn->table('roles')->insert(['id' => $id, 'clinic_id' => $clinic->id, 'name' => 'Doctor', 'is_default' => true]);
            $conn->table('clinic_staff')->insert([
                'id' => $id, 'clinic_id' => $clinic->id, 'role_id' => $id, 'staff_type' => 'doctor',
                'name' => 'Doctor '.$clinic->id, 'phone' => '010000000'.$clinic->id, 'password' => 'unused', 'kyc_status' => 'pending', 'is_active' => false,
                'syndicate_card_path' => 'kyc/clinic-'.$clinic->id.'.pdf',
            ]);
            $conn->table('patients')->insert(['id' => $id, 'clinic_id' => $clinic->id, 'name' => 'Patient '.$clinic->id, 'phone' => '011000000'.$clinic->id]);
            $conn->table('branches')->insert(['id' => $id, 'clinic_id' => $clinic->id, 'name' => 'Main', 'address' => 'Test', 'status' => 'active']);
            $conn->table('appointments')->insert([
                'id' => $id, 'clinic_id' => $clinic->id, 'branch_id' => $id, 'patient_id' => $id, 'clinic_staff_id' => $id,
                'appointment_date' => now()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '10:30:00',
                'status' => 'confirmed', 'payment_status' => 'paid', 'paid_amount' => 100, 'remaining_amount' => 0,
            ]);
            $conn->table('payments')->insert([
                'id' => $id, 'clinic_id' => $clinic->id, 'patient_id' => $id, 'appointment_id' => $id,
                'gateway_name' => 'paymob', 'payment_method' => 'card', 'transaction_id' => 'clinic-'.$clinic->id,
                'doctor_gateway_id' => 1, 'amount' => 100, 'status' => 'paid', 'refunded_amount' => 0,
            ]);
            foreach ([Patient::class, \App\Models\Patient::class, ClinicStaff::class] as $index => $type) {
                $conn->table('personal_access_tokens')->insert([
                    'id' => $id + $index, 'tokenable_type' => $type, 'tokenable_id' => $id,
                    'name' => 'mobile', 'token' => hash('sha256', $clinic->id.':'.$index), 'abilities' => '["*"]', 'created_at' => now(),
                ]);
            }
            $conn->table('clinic_videos')->insert(['id' => $id, 'clinic_id' => $clinic->id, 'title' => 'Video', 'video_path' => 'video.mp4', 'duration_seconds' => 30, 'moderation_status' => 'approved']);
            $conn->table('stories')->insert(['id' => $id, 'clinic_id' => $clinic->id, 'title' => 'Story', 'video_path' => 'story.mp4', 'duration_seconds' => 15, 'expires_at' => now()->addDay(), 'moderation_status' => 'approved']);
            $conn->table('qa_questions')->insert(['id' => $id, 'clinic_id' => $clinic->id, 'question' => 'Question?', 'status' => 'answered', 'is_published' => true]);
        });
    }

    private function tokenCount(Clinic $clinic): int
    {
        return $this->inClinic($clinic, fn () => DB::connection((new Patient())->getConnectionName())->table('personal_access_tokens')->count());
    }

    #[DataProvider('databaseModes')]
    public function test_ambiguous_and_malformed_requests_have_no_effect(bool $multi): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->prepareClinics($multi);
        $operations = [
            ['GET', route('admin.doctor-kyc.show', 7), []],
            ['GET', route('admin.doctor-kyc.document', ['doctor' => 7, 'type' => 'syndicate']), []],
            ['POST', route('admin.doctor-kyc.approve', 7), []],
            ['POST', route('admin.doctor-kyc.reject', 7), ['reason' => 'Test']],
            ['POST', route('admin.patient-payments.refund', 7), ['refund_reason' => 'Test']],
            ['DELETE', route('admin.mobile-sessions.destroy', 7), []],
            ['POST', route('admin.mobile-sessions.revoke-all'), ['tokenable_type' => Patient::class, 'tokenable_id' => 7]],
            ['POST', route('admin.moderation.update-status', ['type' => 'video', 'id' => 7]), ['action' => 'delete']],
        ];
        foreach ($operations as [$method, $url, $payload]) {
            foreach ([[], ['clinic_id' => null], ['clinic_id' => ''], ['clinic_id' => 0], ['clinic_id' => -1], ['clinic_id' => '1.5'], ['clinic_id' => '7oops'], ['clinic_id' => [1]]] as $clinicInput) {
                $this->json($method, $url, $payload + $clinicInput)->assertUnprocessable()->assertJsonValidationErrors('clinic_id');
            }
            $this->json($method, $url, $payload + ['clinic_id' => 999999])->assertNotFound();
        }
        $this->assertSame(6, $this->tokenCount($this->shared));
        if ($multi) {
            $this->assertSame(3, $this->tokenCount($this->isolated));
        }
        $this->inClinic($this->shared, function (): void {
            $this->assertSame('pending', ClinicStaff::withoutGlobalScopes()->findOrFail(7)->kyc_status);
            $this->assertSame('paid', \Modules\Payment\Models\Payment::withoutGlobalScopes()->findOrFail(7)->status);
        });
        Http::assertNothingSent();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'mobile_sessions.revoked_all'], 'sqlite');
    }

    #[DataProvider('databaseModes')]
    public function test_kyc_is_bound_to_both_doctor_and_clinic(bool $multi): void
    {
        $this->prepareClinics($multi);
        foreach (['show' => 'GET', 'approve' => 'POST', 'reject' => 'POST'] as $action => $method) {
            $this->json($method, route('admin.doctor-kyc.'.$action, ['doctor' => 17, 'clinic_id' => $this->shared->id]), ['reason' => 'Test'])->assertNotFound();
        }
        $target = $multi ? $this->isolated : $this->shared;
        $this->getJson(route('admin.doctor-kyc.show', ['doctor' => 7, 'clinic_id' => $target->id]))->assertOk()->assertSee('Doctor '.$target->id);
        Storage::fake('local');
        Storage::disk('local')->put('kyc/clinic-'.$target->id.'.pdf', '%PDF-1.4 test');
        $this->get(route('admin.doctor-kyc.document', ['doctor' => 7, 'type' => 'syndicate', 'clinic_id' => $target->id]))->assertOk();
        $this->postJson(route('admin.doctor-kyc.approve', ['doctor' => 7, 'clinic_id' => $target->id]))->assertRedirect(route('admin.doctor-kyc.index'));
        $this->inClinic($target, fn () => $this->assertSame('approved', ClinicStaff::withoutGlobalScopes()->findOrFail(7)->kyc_status));
        $this->postJson(route('admin.doctor-kyc.reject', ['doctor' => 7, 'clinic_id' => $target->id]), ['reason' => 'Recheck'])->assertRedirect();
        $this->inClinic($target, fn () => $this->assertSame('rejected', ClinicStaff::withoutGlobalScopes()->findOrFail(7)->kyc_status));
        if ($multi) {
            $this->inClinic($this->shared, fn () => $this->assertSame('pending', ClinicStaff::withoutGlobalScopes()->findOrFail(7)->kyc_status));
        }
        $this->inClinic($this->sibling, fn () => $this->assertSame('pending', ClinicStaff::withoutGlobalScopes()->findOrFail(17)->kyc_status));
    }

    public function test_kyc_document_can_be_read_from_private_r2(): void
    {
        $this->prepareClinics(false);
        Storage::fake('r2_private');
        Storage::fake('local');
        app(\App\Services\Storage\StorageConfigService::class)->updateSettings([
            'media_r2_enabled' => '1', 'media_r2_account_id' => 'account123',
            'media_r2_access_key_id' => 'access123', 'media_r2_secret_access_key' => 'secret123',
            'media_r2_private_bucket' => 'private-bucket',
        ]);
        Storage::disk('r2_private')->put('kyc/clinic-'.$this->shared->id.'.pdf', '%PDF-1.4 test');

        $result = app(DoctorKycService::class)->resolveDocument(7, 'syndicate', $this->shared->id);
        $this->assertSame('r2_private', $result['disk']);
        $this->get(route('admin.doctor-kyc.document', ['doctor' => 7, 'type' => 'syndicate', 'clinic_id' => $this->shared->id]))->assertOk();
    }

    #[DataProvider('databaseModes')]
    public function test_revocations_verify_owner_clinic_and_preserve_other_users_and_databases(bool $multi): void
    {
        $this->prepareClinics($multi);
        $this->deleteJson(route('admin.mobile-sessions.destroy', ['id' => 17, 'clinic_id' => $this->shared->id]))->assertNotFound();
        $this->postJson(route('admin.mobile-sessions.revoke-all'), ['clinic_id' => $this->shared->id, 'tokenable_type' => Patient::class, 'tokenable_id' => 17])->assertNotFound();
        $this->assertSame(6, $this->tokenCount($this->shared));
        $target = $multi ? $this->isolated : $this->shared;
        $this->deleteJson(route('admin.mobile-sessions.destroy', ['id' => 7, 'clinic_id' => $target->id]))->assertRedirect();
        $this->postJson(route('admin.mobile-sessions.revoke-all'), ['clinic_id' => $target->id, 'tokenable_type' => Patient::class, 'tokenable_id' => 7])->assertRedirect();
        $this->inClinic($target, function (): void {
            $query = DB::connection((new Patient())->getConnectionName())->table('personal_access_tokens');
            $this->assertFalse((clone $query)->whereIn('id', [7, 8])->exists());
            $this->assertTrue((clone $query)->where('id', 9)->exists());
        });
        $this->postJson(route('admin.mobile-sessions.revoke-all'), ['clinic_id' => $target->id, 'tokenable_type' => \App\Models\ClinicStaff::class, 'tokenable_id' => 7])->assertRedirect();
        $this->assertSame($multi ? 0 : 3, $this->tokenCount($target));
        if ($multi) {
            $this->assertSame(6, $this->tokenCount($this->shared));
        }
        $this->inClinic($this->sibling, fn () => $this->assertSame(3, DB::connection((new Patient())->getConnectionName())->table('personal_access_tokens')->where('tokenable_id', 17)->count()));
        if ($multi) {
            $this->inClinic($target, fn () => $this->assertDatabaseHas('activity_logs', ['action' => 'mobile_sessions.revoked_all', 'clinic_id' => $target->id], 'tenant'));
        } else {
            $this->assertDatabaseHas('activity_logs', ['action' => 'mobile_sessions.revoked_all', 'clinic_id' => $target->id], 'sqlite');
        }
    }

    #[DataProvider('databaseModes')]
    public function test_refund_uses_only_the_selected_clinic_payment_and_gateway(bool $multi): void
    {
        $this->prepareClinics($multi);
        $target = $multi ? $this->isolated : $this->shared;
        $gateway = \Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('refundPayment')->once()->with('clinic-'.$target->id, 100.0, 'Test')->andReturn(['success' => true]);
        $manager = \Mockery::mock(PaymentManager::class);
        $manager->shouldReceive('forCapturedDoctorPayment')->once()->withArgs(fn ($payment, $appointment) => (int) $payment->clinic_id === (int) $target->id && (int) $appointment->clinic_id === (int) $target->id)->andReturn($gateway);
        $this->app->instance(PaymentManager::class, $manager);
        $this->postJson(route('admin.patient-payments.refund', ['payment' => 17, 'clinic_id' => $this->shared->id]), ['refund_reason' => 'Test'])->assertNotFound();
        $this->postJson(route('admin.patient-payments.refund', ['payment' => 7, 'clinic_id' => $target->id]), ['refund_reason' => 'Test'])->assertRedirect(route('admin.patient-payments.index'));
        $this->inClinic($target, function (): void {
            $this->assertSame('refunded', \Modules\Payment\Models\Payment::withoutGlobalScopes()->findOrFail(7)->status);
            $this->assertSame('refunded', \Modules\Appointment\Models\Appointment::withoutGlobalScopes()->findOrFail(7)->payment_status);
        });
        if ($multi) {
            $this->inClinic($this->shared, fn () => $this->assertSame('paid', \Modules\Payment\Models\Payment::withoutGlobalScopes()->findOrFail(7)->status));
        }
        $this->inClinic($this->sibling, fn () => $this->assertSame('paid', \Modules\Payment\Models\Payment::withoutGlobalScopes()->findOrFail(17)->status));
        Http::assertNothingSent();
    }

    #[DataProvider('databaseModes')]
    public function test_services_also_reject_missing_clinic_context(bool $multi): void
    {
        $this->prepareClinics($multi);
        $kyc = app(DoctorKycService::class);
        $sessions = app(MobileSessionService::class);
        foreach ([
            fn () => $kyc->find(7), fn () => $kyc->approve(7, null), fn () => $kyc->reject(7, 'Test', null),
            fn () => $kyc->resolveDocument(7, 'syndicate'), fn () => $sessions->revoke(7),
            fn () => $sessions->revokeAll(Patient::class, 7),
            fn () => app(ContentModerationService::class)->moderate('video', 7, 'delete', null),
        ] as $operation) {
            try {
                $operation();
                $this->fail('An unscoped service operation must fail.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('clinic_id', $exception->errors());
            }
        }
        $this->assertSame(6, $this->tokenCount($this->shared));
    }

    #[DataProvider('databaseModes')]
    public function test_content_moderation_rejects_wrong_clinic_and_selects_the_exact_record(bool $multi): void
    {
        $this->prepareClinics($multi);
        $target = $multi ? $this->isolated : $this->shared;
        foreach (['video' => 'clinic_videos', 'story' => 'stories', 'qa' => 'qa_questions'] as $type => $table) {
            $this->postJson(route('admin.moderation.update-status', ['type' => $type, 'id' => 17]), ['clinic_id' => $this->shared->id, 'action' => 'delete'])->assertNotFound();
            $this->postJson(route('admin.moderation.update-status', ['type' => $type, 'id' => 7]), ['clinic_id' => $target->id, 'action' => 'delete'])->assertOk();
            $this->inClinic($this->sibling, fn () => $this->assertTrue(DB::connection((new Patient())->getConnectionName())->table($table)->where('id', 17)->exists()));
            if ($multi) {
                $this->inClinic($this->shared, fn () => $this->assertTrue(DB::connection('tenant')->table($table)->where('id', 7)->exists()));
            }
        }
    }

    public function test_global_questions_with_matching_ids_are_moderated_in_the_selected_database_only(): void
    {
        $this->prepareClinics(true);
        $manager = app(TenantManager::class);
        foreach (['shared_security', 'isolated_security'] as $database) {
            $manager->runInDatabase($database, fn () => DB::connection('tenant')->table('qa_questions')->insert([
                'id' => 99, 'clinic_id' => null, 'question' => 'General '.$database,
                'status' => 'pending', 'is_published' => false, 'created_at' => now(), 'updated_at' => now(),
            ]));
        }

        $response = $this->get(route('admin.moderation.index', ['tab' => 'qa']));
        $response->assertOk();
        $questions = $response->viewData('items')->getCollection()->where('id', 99);
        $this->assertCount(2, $questions);
        $selected = $questions->first(fn ($question) => $question->question === 'General isolated_security');
        $this->postJson(route('admin.moderation.update-status', ['type' => 'qa', 'id' => 99]), [
            'action' => 'approve', 'moderation_source' => 'invalid',
        ])->assertNotFound();
        $this->postJson(route('admin.moderation.update-status', ['type' => 'qa', 'id' => 99]), [
            'action' => 'approve', 'moderation_source' => $selected->moderation_source,
        ])->assertOk();
        $this->assertSame(0, (int) $manager->runInDatabase('shared_security', fn () => DB::connection('tenant')->table('qa_questions')->where('id', 99)->value('is_published')));
        $this->assertSame(1, (int) $manager->runInDatabase('isolated_security', fn () => DB::connection('tenant')->table('qa_questions')->where('id', 99)->value('is_published')));

        // The shared database remains a source for global questions even if no
        // workspace clinic is registered there anymore.
        $this->shared->delete();
        $this->sibling->delete();
        $this->get(route('admin.moderation.index', ['tab' => 'qa']))->assertOk()->assertSee('General shared_security');
    }

    public function test_packages_and_features_in_isolated_databases_are_counted_and_protected(): void
    {
        $this->prepareClinics(true);
        $package = \Modules\Clinic\Models\Package::factory()->create();
        $feature = \Modules\Clinic\Models\Feature::factory()->create();
        app(TenantManager::class)->runInDatabase('isolated_security', function () use ($package, $feature): void {
            DB::connection('tenant')->table('clinic_features')->insert([
                'clinic_id' => $this->isolated->id, 'feature_id' => $feature->id, 'price' => 10,
            ]);
            foreach ([1, 2] as $month) {
                DB::connection('tenant')->table('clinic_billing')->insert([
                    'clinic_id' => $this->isolated->id, 'package_id' => $package->id,
                    'amount' => 100, 'billing_cycle' => 'monthly',
                    'starts_at' => '2026-0'.$month.'-01', 'ends_at' => '2026-0'.($month + 1).'-01',
                ]);
            }
        });

        $page = app(\Modules\Clinic\Services\PackageService::class)->getPaginated([], 100);
        $this->assertSame(1, $page->getCollection()->firstWhere('id', $package->id)->clinics_count);
        $this->assertTrue($package->inUse());
        $this->assertTrue($feature->inUse());
        $this->assertSame('deactivated', app(\Modules\Clinic\Services\PackageService::class)->delete($package));
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'is_active' => false], 'sqlite');
    }

    public function test_blocked_clinic_deletion_is_audited_in_the_correct_tenant_database(): void
    {
        $this->prepareClinics(true);
        $result = app(\Modules\Clinic\Services\ClinicService::class)->deleteWithBlockers($this->isolated);
        $this->assertFalse($result['deleted']);
        $this->assertFalse($this->isolated->fresh()->isWriteFrozen());
        $manager = app(TenantManager::class);
        $isolatedCount = $manager->runInDatabase('isolated_security', fn () => DB::connection('tenant')->table('activity_logs')->where('action', 'clinic.delete_blocked')->where('clinic_id', $this->isolated->id)->count());
        $sharedCount = $manager->runInDatabase('shared_security', fn () => DB::connection('tenant')->table('activity_logs')->where('action', 'clinic.delete_blocked')->where('clinic_id', $this->isolated->id)->count());
        $this->assertSame(1, $isolatedCount);
        $this->assertSame(0, $sharedCount);
    }

    public function test_shared_clinic_deletion_retries_cleanup_and_preserves_other_clinics_and_audit(): void
    {
        $this->prepareClinics(true);
        $clinic = Clinic::factory()->create([
            'user_id' => auth('web')->id(), 'app_type' => 'workspace', 'database_name' => null,
        ]);
        $manager = app(TenantManager::class);
        Storage::fake('local');
        Storage::disk('local')->put('kyc/deletion-retry.pdf', '%PDF-1.4 test');
        $manager->runInDatabase('shared_security', function () use ($clinic): void {
            $db = DB::connection('tenant');
            $db->table('roles')->insert(['id' => 90, 'clinic_id' => $clinic->id, 'name' => 'Owner', 'is_default' => true]);
            $db->table('clinic_staff')->insert([
                'id' => 90, 'clinic_id' => $clinic->id, 'role_id' => 90, 'staff_type' => 'doctor',
                'name' => 'Owner', 'phone' => '01012349999', 'password' => 'unused',
                'syndicate_card_path' => 'kyc/deletion-retry.pdf',
            ]);
            $db->table('clinic_features')->insert(['clinic_id' => $clinic->id, 'feature_id' => 123, 'price' => 0]);
            $db->table('clinic_apps')->insert(['clinic_id' => $clinic->id, 'app_name' => 'Draft', 'primary_color' => '#123456', 'status' => 'draft']);
            $db->table('activity_logs')->insert(['clinic_id' => $clinic->id, 'action' => 'clinic.created']);
            $db->unprepared("CREATE TRIGGER fail_clinic_cleanup BEFORE DELETE ON clinic_staff WHEN OLD.id = 90 BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        });

        try {
            app(\Modules\Clinic\Services\ClinicService::class)->deleteWithBlockers($clinic);
            $this->fail('The cleanup failure should be reported.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('test failure', $exception->getMessage());
        }
        $this->assertTrue($clinic->fresh()->isWriteFrozen());
        $this->assertSame(['kyc/deletion-retry.pdf'], $clinic->fresh()->deletion_manifest['kyc_paths']);
        Storage::disk('local')->assertExists('kyc/deletion-retry.pdf');

        $manager->inMigrationContext(fn () => $manager->runInDatabase('shared_security', fn () => DB::connection('tenant')->unprepared('DROP TRIGGER fail_clinic_cleanup')));
        $this->assertTrue(app(\Modules\Clinic\Services\ClinicService::class)->deleteWithBlockers($clinic->fresh())['deleted']);
        $this->assertDatabaseMissing('clinics', ['id' => $clinic->id], 'sqlite');
        Storage::disk('local')->assertMissing('kyc/deletion-retry.pdf');
        $manager->runInDatabase('shared_security', function () use ($clinic): void {
            $db = DB::connection('tenant');
            foreach (['roles', 'clinic_staff', 'clinic_features', 'clinic_apps'] as $table) {
                $this->assertSame(0, $db->table($table)->where('clinic_id', $clinic->id)->count());
            }
            $this->assertTrue($db->table('clinic_staff')->where('clinic_id', $this->sibling->id)->exists());
            $this->assertTrue($db->table('activity_logs')->where('clinic_id', $clinic->id)->where('action', 'clinic.created')->exists());
            $this->assertTrue($db->table('activity_logs')->where('clinic_id', $clinic->id)->where('action', 'clinic.deleted')->exists());
        });
    }

    public function test_clinic_with_other_content_is_not_deleted_as_initial_setup(): void
    {
        $this->prepareClinics(true);
        $clinic = Clinic::factory()->create(['user_id' => auth('web')->id(), 'app_type' => 'workspace', 'database_name' => null]);
        $manager = app(TenantManager::class);
        $manager->runInDatabase('shared_security', fn () => DB::connection('tenant')->table('qa_questions')->insert([
            'clinic_id' => $clinic->id, 'question' => 'Historical question', 'status' => 'pending', 'is_published' => false,
        ]));

        $result = app(\Modules\Clinic\Services\ClinicService::class)->deleteWithBlockers($clinic);
        $this->assertFalse($result['deleted']);
        $this->assertArrayHasKey('table:qa_questions', $result['blockers']);
        $this->assertDatabaseHas('clinics', ['id' => $clinic->id], 'sqlite');
        $this->assertFalse($clinic->fresh()->isWriteFrozen());
        $this->assertSame(1, $manager->runInDatabase('shared_security', fn () => DB::connection('tenant')->table('qa_questions')->where('clinic_id', $clinic->id)->count()));
    }

    public function test_clinic_deletion_can_be_retried_when_private_file_removal_fails(): void
    {
        $this->prepareClinics(false);
        $clinic = Clinic::factory()->create(['user_id' => auth('web')->id(), 'app_type' => 'workspace']);
        $role = \Modules\Clinic\Models\Role::create(['clinic_id' => $clinic->id, 'name' => 'Owner', 'is_default' => true]);
        ClinicStaff::create([
            'clinic_id' => $clinic->id, 'role_id' => $role->id, 'staff_type' => 'doctor',
            'name' => 'Owner', 'phone' => '01055554444', 'password' => 'unused',
            'syndicate_card_path' => 'kyc/undeleted.pdf',
        ]);
        Storage::fake('local');
        Storage::disk('local')->put('kyc/undeleted.pdf', '%PDF-1.4 test');
        $files = new class extends \App\Services\FileUploadService {
            public function deletePrivate(?string $path): bool { return false; }
        };
        $service = new \Modules\Clinic\Services\ClinicService($files, app(\App\Services\ActivityLogService::class));

        try {
            $service->deleteWithBlockers($clinic);
            $this->fail('A file that still exists must prevent final deletion.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('can be retried', $exception->getMessage());
        }
        $this->assertTrue($clinic->fresh()->isWriteFrozen());
        $this->assertSame(['kyc/undeleted.pdf'], $clinic->fresh()->deletion_manifest['kyc_paths']);
        Storage::disk('local')->assertExists('kyc/undeleted.pdf');
        $this->assertTrue(app(\Modules\Clinic\Services\ClinicService::class)->deleteWithBlockers($clinic->fresh())['deleted']);
        Storage::disk('local')->assertMissing('kyc/undeleted.pdf');
    }

    public function test_global_patient_revocation_is_explicitly_central_and_never_deletes_local_tokens(): void
    {
        $this->prepareClinics(true);
        $profile = PatientGlobalProfile::create(['name' => 'Central patient', 'phone' => '01234567890', 'password' => 'unused']);
        DB::connection('sqlite')->table('personal_access_tokens')->insert([
            'tokenable_type' => PatientGlobalProfile::class, 'tokenable_id' => $profile->id, 'name' => 'workspace', 'token' => hash('sha256', 'global-test'),
        ]);
        $payload = ['tokenable_type' => PatientGlobalProfile::class, 'tokenable_id' => $profile->id];
        $this->postJson(route('admin.mobile-sessions.revoke-all'), $payload + ['clinic_id' => $this->shared->id])->assertUnprocessable();
        $this->postJson(route('admin.mobile-sessions.revoke-all'), $payload)->assertRedirect();
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_type' => PatientGlobalProfile::class], 'sqlite');
        $this->assertSame(6, $this->tokenCount($this->shared));
        $this->assertSame(3, $this->tokenCount($this->isolated));
    }

    public function test_implicit_tenant_binding_requires_explicit_clinic_in_central_multi_database_mode(): void
    {
        $this->prepareClinics(true);
        $manager = app(TenantManager::class);
        $manager->enableCentralBypass();
        $request = \Illuminate\Http\Request::create('/', 'GET');
        $this->app->instance('request', $request);
        try {
            (new ClinicStaff())->resolveRouteBinding(7);
            $this->fail('An ambiguous tenant route binding must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('clinic_id', $exception->errors());
        }
        $request->query->set('clinic_id', $this->isolated->id);
        $doctor = (new ClinicStaff())->resolveRouteBinding(7);
        $this->assertSame((int) $this->isolated->id, (int) $doctor->clinic_id);
        $this->assertTrue($manager->isCentralBypass());
        $request->query->set('clinic_id', $this->shared->id);
        $this->assertNull((new ClinicStaff())->resolveRouteBinding(17));
        $request->query->set('clinic_id', 999999);
        $this->expectException(ModelNotFoundException::class);
        (new ClinicStaff())->resolveRouteBinding(7);
    }

    protected function tearDown(): void
    {
        if ($this->temporaryDatabases !== []) {
            DB::purge('tenant');
            config(['tenancy.simulate_multi_database_in_tests' => false, 'tenancy.tenant_connection' => 'sqlite', 'tenancy.test_database_paths' => []]);
            DB::setDefaultConnection('sqlite');
        }
        parent::tearDown();
        foreach ($this->temporaryDatabases as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
