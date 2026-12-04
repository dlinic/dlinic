<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use \Tests\Support\ClinicFlowTestHelpers;

    private static ?string $isolatedSuiteStoragePath = null;

    protected function setUp(): void
    {
        // Long-running test processes keep static per-request memoization
        // between tests; start every test with a clean memo state.
        \App\Services\Mobile\DoctorAdminHubService::resetMemoization();

        parent::setUp();
    }

    public function createApplication()
    {
        $this->prepareIsolatedTestStorage();
        $app = parent::createApplication();
        if (rtrim(str_replace('\\', '/', $app->storagePath()), '/') !== str_replace('\\', '/', self::$isolatedSuiteStoragePath)) {
            throw new \RuntimeException('Refusing to run filesystem-mutating tests outside isolated test storage.');
        }
        $config = $app['config'];
        foreach (array_unique([
            $config->get('database.default'),
            $config->get('tenancy.central_connection'),
            $config->get('tenancy.tenant_connection'),
        ]) as $name) {
            $connection = (new \Illuminate\Database\ConfigurationUrlParser)->parseConfiguration(
                $config->get("database.connections.{$name}", [])
            );
            $driver = $connection['driver'] ?? null;
            $database = (string) ($connection['database'] ?? '');
            $tempRoot = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
            $testingRoot = rtrim(storage_path('framework/testing'), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
            $sqliteIsIsolated = $driver === 'sqlite' && (
                $database === ':memory:'
                || str_contains($database, 'mode=memory')
                || str_starts_with($database, $tempRoot)
                || str_starts_with($database, $testingRoot)
            );

            if (($driver === 'sqlite' && ! $sqliteIsIsolated)
                || ($driver === 'mysql' && ! str_starts_with($database, 'dlinic_booking_race_test_'))
                || ! in_array($driver, ['sqlite', 'mysql'], true)) {
                throw new \RuntimeException('Refusing to run database-refreshing tests outside an isolated test database.');
            }
        }
        if ($path = getenv('PHPUNIT_MEMORY_AUDIT_LOG')) {
            file_put_contents($path, json_encode([
                'application_boot' => static::class.'::'.$this->name(),
                'driver' => $config->get('database.default'),
                'memory_bytes' => memory_get_usage(true),
            ], JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND | LOCK_EX);
        }

        return $app;
    }

    private function prepareIsolatedTestStorage(): void
    {
        if (self::$isolatedSuiteStoragePath === null) {
            $temporaryRoot = realpath(sys_get_temp_dir());
            if ($temporaryRoot === false) {
                throw new \RuntimeException('Unable to resolve temporary test storage.');
            }
            self::$isolatedSuiteStoragePath = $temporaryRoot.DIRECTORY_SEPARATOR.'my_clinic_phpunit_storage_'.getmypid().'_'.bin2hex(random_bytes(8));
            foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
                $target = self::$isolatedSuiteStoragePath.DIRECTORY_SEPARATOR.$directory;
                if (! mkdir($target, 0700, true) && ! is_dir($target)) {
                    throw new \RuntimeException('Unable to create isolated test storage.');
                }
            }
            fwrite(STDERR, 'Isolated test storage: '.self::$isolatedSuiteStoragePath.PHP_EOL);
        }
        $_ENV['LARAVEL_STORAGE_PATH'] = self::$isolatedSuiteStoragePath;
        $_SERVER['LARAVEL_STORAGE_PATH'] = self::$isolatedSuiteStoragePath;
        putenv('LARAVEL_STORAGE_PATH='.self::$isolatedSuiteStoragePath);
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        // actingAs bypasses Laravel's Login event; simulate its session binding.
        // Authentication/security regression tests also exercise real login requests.
        if (($guard === null || $guard === 'web') && $user instanceof \App\Models\User) {
            $this->startSession();
            $request = \Illuminate\Http\Request::create('/');
            $request->setLaravelSession($this->app['session.store']);
            if ($request->session()->get('auth_user_id') !== (int) $user->id
                || $request->session()->get('auth_security_version') !== (string) $user->security_version) {
                \App\Support\UserSessionSecurity::bind($user, $request);
            }
        }

        return $this;
    }
}
