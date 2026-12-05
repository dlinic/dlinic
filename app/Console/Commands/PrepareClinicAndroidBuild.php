<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Native\Mobile\Traits\PlatformFileOperations;
use Native\Mobile\Traits\RunsAndroid;

/** Prepare the isolated NativePHP project before signing credentials are provided. */
class PrepareClinicAndroidBuild extends Command
{
    use RunsAndroid, PlatformFileOperations;

    protected $signature = 'clinic-apps:prepare-android';

    protected $description = 'Prepare an isolated clinic Android project without signing credentials';

    protected string $buildType = 'release';

    public function handle(): int
    {
        $workspaceValue = getenv('BUILD_WORKSPACE_DIR');
        $workspace = is_string($workspaceValue) ? realpath($workspaceValue) : false;
        $project = realpath(base_path());
        $expected = $workspace === false ? '' : $workspace.DIRECTORY_SEPARATOR.'project';
        $same = $project !== false && (PHP_OS_FAMILY === 'Windows'
            ? strcasecmp($project, $expected) === 0
            : $project === $expected);
        if (! $same || basename(dirname($workspace)) !== 'build_sessions'
            || ! preg_match('/^[0-9]+_[0-9]+_[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', basename($workspace))) {
            $this->error('Clinic Android preparation requires an isolated build session.');
            return self::FAILURE;
        }
        if (! is_dir(base_path('nativephp/android')) || ! $this->validateBuildEnvironment()) {
            $this->error('NativePHP Android project or configuration is missing.');
            return self::FAILURE;
        }
        $this->androidLogPath = base_path('nativephp/android-build.log');
        $appName = (string) config('app.name');
        config(['app.name' => '__CLINIC_ANDROID_LABEL__']);
        try {
            $this->prepareAndroidBuild();
        } finally {
            config(['app.name' => $appName]);
        }
        $this->writeSafeAndroidLabel(base_path('nativephp/android/app/src/main/AndroidManifest.xml'), $appName);
        if (! $this->compileAndroidPlugins()) {
            $this->error('NativePHP Android plugin preparation failed.');
            return self::FAILURE;
        }
        $bundle = base_path('nativephp/android/app/src/main/assets/laravel_bundle.zip');
        if (! is_file($bundle) || filesize($bundle) <= 1000) {
            $this->error('NativePHP did not prepare the application bundle.');
            return self::FAILURE;
        }
        return self::SUCCESS;
    }

    protected function writeSafeAndroidLabel(string $manifest, string $name): void
    {
        $content = is_file($manifest) ? file_get_contents($manifest) : false;
        $needle = 'android:label="__CLINIC_ANDROID_LABEL__"';
        if (! is_string($content) || substr_count($content, $needle) !== 1) {
            throw new \RuntimeException('Android application label could not be prepared.');
        }
        $escaped = htmlspecialchars($name, ENT_QUOTES | ENT_XML1, 'UTF-8');
        if (file_put_contents($manifest, str_replace($needle, 'android:label="'.$escaped.'"', $content)) === false) {
            throw new \RuntimeException('Could not write Android application label.');
        }
    }

    /** Keep NativePHP's intermediate Laravel bundle inside this build session. */
    protected function prepareLaravelBundle(bool $excludeDevDependencies = true): void
    {
        $workspace = realpath((string) getenv('BUILD_WORKSPACE_DIR'));
        $source = realpath(base_path());
        if ($workspace === false || $source === false) throw new \RuntimeException('Invalid build session.');
        $scratch = $workspace.DIRECTORY_SEPARATOR.'laravel-bundle';
        if (file_exists($scratch) || is_link($scratch) || ! mkdir($scratch, 0700)) {
            throw new \RuntimeException('Could not create isolated bundle directory.');
        }
        $this->info('Copying application files into the isolated build session.');
        $this->copyClinicBundleSource($source, $scratch);
        $this->prepareClinicRuntimeDirectories($scratch);
        $composer = ['composer', 'install', '--no-interaction', '--prefer-dist'];
        if ($excludeDevDependencies) $composer[] = '--no-dev';
        foreach ([$composer, ['composer', 'dump-autoload', '--optimize', '--classmap-authoritative', '--no-interaction']] as $command) {
            $this->info('Preparing application dependencies.');
            $result = Process::path($scratch)->timeout(600)->run($command);
            if (! $result->successful()) throw new \RuntimeException('Could not prepare the application dependencies.');
        }

        $gradle = base_path('nativephp/android/app/build.gradle.kts');
        $gradleText = is_file($gradle) ? file_get_contents($gradle) : false;
        if (! is_string($gradleText) || ! preg_match('/^\s*versionCode\s*=\s*(\d+)/m', $gradleText, $match)) {
            throw new \RuntimeException('Android build version is missing.');
        }
        $version = (string) config('nativephp.version', '1.0.0');
        $versionCode = (int) $match[1];
        if (file_put_contents($scratch.DIRECTORY_SEPARATOR.'.version', $version.'b'.$versionCode.PHP_EOL) === false) {
            throw new \RuntimeException('Could not prepare application version.');
        }
        $envFile = $scratch.DIRECTORY_SEPARATOR.'.env';
        if (! is_file($envFile)) throw new \RuntimeException('Build environment is missing.');
        $this->cleanEnvFile($envFile);
        $artisanSource = base_path('vendor/nativephp/mobile/bootstrap/android/artisan.php');
        if (! is_file($artisanSource) || ! copy($artisanSource, $scratch.DIRECTORY_SEPARATOR.'artisan.php')) {
            throw new \RuntimeException('NativePHP Android bootstrap is missing.');
        }

        $assets = realpath(base_path('nativephp/android/app/src/main/assets'));
        $expectedAssets = $source.DIRECTORY_SEPARATOR.'nativephp'.DIRECTORY_SEPARATOR.'android'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'main'.DIRECTORY_SEPARATOR.'assets';
        if ($assets === false || (PHP_OS_FAMILY === 'Windows' ? strcasecmp($assets, $expectedAssets) !== 0 : $assets !== $expectedAssets)) {
            throw new \RuntimeException('Android asset directory is unavailable or unsafe.');
        }
        $destination = $assets.DIRECTORY_SEPARATOR.'laravel_bundle.zip';
        if (file_exists($destination) || is_link($destination)) throw new \RuntimeException('Android bundle already exists.');
        $this->info('Creating the isolated application archive.');
        $this->writeClinicBundleArchive($scratch, $destination);
        $meta = json_encode([
            'version' => $version, 'version_code' => $versionCode, 'bifrost_app_id' => null,
            'runtime_mode' => config('nativephp.runtime.mode', 'persistent'),
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        if (file_put_contents($assets.DIRECTORY_SEPARATOR.'bundle_meta.json', $meta) === false) {
            throw new \RuntimeException('Could not write Android bundle metadata.');
        }
    }

    protected function prepareClinicRuntimeDirectories(string $scratch): void
    {
        foreach (['bootstrap/cache', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
            $path = $scratch.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $directory);
            if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
                throw new \RuntimeException('Could not create application runtime directories.');
            }
        }
    }

    /** Copy only files from this checkout, without following links out of it. */
    protected function copyClinicBundleSource(string $source, string $destination): void
    {
        $source = realpath($source);
        $destination = realpath($destination);
        if ($source === false || $destination === false) throw new \RuntimeException('Invalid bundle copy paths.');
        $prefix = rtrim($source, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $destinationInsideSource = PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($destination.DIRECTORY_SEPARATOR, $prefix, strlen($prefix)) === 0
            : str_starts_with($destination.DIRECTORY_SEPARATOR, $prefix);
        if ($destinationInsideSource) throw new \RuntimeException('Bundle destination must be outside the checkout.');
        $patterns = array_merge((array) config('nativephp.cleanup_exclude_files', []), [
            '.git', '.github', '.aws', 'nativephp', 'node_modules', 'fastlane', 'public/storage',
            'storage/app/private', 'storage/app/tmp', '*.key', '*.p12', '*.p8', '*.mobileprovision', '*.cer', 'auth.json',
        ]);
        if (PHP_OS_FAMILY === 'Windows') {
            // Use one /XD and one /XF group; repeated switches in NativePHP's
            // Windows copier can make robocopy fail while reporting success.
            $excludedDirs = ['.git', 'node_modules', 'tests'];
            $excludedFiles = [];
            foreach ($patterns as $pattern) {
                if (! is_string($pattern) || $pattern === '') continue;
                $pattern = trim(str_replace('\\', '/', $pattern), '/');
                if ($pattern === '*/tests') continue;
                if (str_ends_with($pattern, '/*')) {
                    $excludedDirs[] = $source.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, substr($pattern, 0, -2));
                } elseif (str_contains($pattern, '*')) {
                    // Robocopy rejects a wildcard combined with a full directory path.
                    $excludedFiles[] = basename($pattern);
                } else {
                    $candidate = $source.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $pattern);
                    if (is_dir($candidate) || ! is_file($candidate)) $excludedDirs[] = $candidate;
                    if (is_file($candidate) || ! is_dir($candidate)) $excludedFiles[] = $candidate;
                }
            }
            $command = array_merge(['robocopy', $source, $destination, '/E', '/XJ', '/SL', '/R:0', '/W:0', '/NFL', '/NDL', '/NJH', '/NJS', '/NP', '/MT:8', '/XD'], array_values(array_unique($excludedDirs)));
            if ($excludedFiles !== []) $command = array_merge($command, ['/XF'], array_values(array_unique($excludedFiles)));
            $result = Process::timeout(1200)->run($command);
            if ($result->exitCode() === null || $result->exitCode() >= 8) throw new \RuntimeException('Could not copy application files into the build session.');
            // Windows wildcard matching may exclude .env when excluding .env.*.
            $envSource = $source.DIRECTORY_SEPARATOR.'.env';
            if (is_file($envSource)) {
                $resolvedEnv = realpath($envSource);
                if (is_link($envSource) || $resolvedEnv === false || strcasecmp(dirname($resolvedEnv), $source) !== 0
                    || ! copy($envSource, $destination.DIRECTORY_SEPARATOR.'.env')) {
                    throw new \RuntimeException('Could not copy the isolated build environment.');
                }
            }
            return;
        }
        $excluded = static function (string $relative, bool $isDir) use ($patterns): bool {
            $relative = str_replace('\\', '/', $relative);
            $name = basename($relative);
            if ($isDir && in_array($name, ['.git', 'node_modules', 'tests'], true)) return true;
            foreach ($patterns as $pattern) {
                if (! is_string($pattern) || $pattern === '') continue;
                $pattern = trim(str_replace('\\', '/', $pattern), '/');
                if (str_contains($pattern, '*')) {
                    $relativeMatch = fnmatch(strtolower($pattern), strtolower($relative), FNM_PATHNAME);
                    $nameMatch = ! str_contains($pattern, '/') && fnmatch(strtolower($pattern), strtolower($name));
                    $nestedName = str_starts_with($pattern, '*/') && ! str_contains(substr($pattern, 2), '/')
                        && fnmatch(strtolower(substr($pattern, 2)), strtolower($name));
                    if ($relativeMatch || $nameMatch || $nestedName) return true;
                } elseif ($relative === $pattern || str_starts_with($relative, $pattern.'/')) return true;
            }
            return false;
        };
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
                static function (\SplFileInfo $entry) use ($source, $prefix, $excluded): bool {
                    $resolved = $entry->getRealPath();
                    $inside = $resolved !== false && (PHP_OS_FAMILY === 'Windows'
                        ? strncasecmp($resolved, $prefix, strlen($prefix)) === 0
                        : str_starts_with($resolved, $prefix));
                    if (! $inside || $entry->isLink()) return false;
                    $relative = substr($entry->getPathname(), strlen($source) + 1);
                    return ! $excluded($relative, $entry->isDir());
                }
            ),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $entry) {
            $relative = substr($entry->getPathname(), strlen($source) + 1);
            $target = $destination.DIRECTORY_SEPARATOR.$relative;
            if ($entry->isDir()) {
                if (! is_dir($target) && ! mkdir($target, 0755, true)) throw new \RuntimeException('Could not create bundle directory.');
            } elseif ($entry->isFile() && ! copy($entry->getPathname(), $target)) {
                throw new \RuntimeException('Could not copy application files.');
            }
        }
    }

    protected function writeClinicBundleArchive(string $source, string $destination): void
    {
        $source = realpath($source);
        if ($source === false) throw new \RuntimeException('Invalid application archive source.');
        $prefix = rtrim($source, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $zip = new \ZipArchive();
        if ($zip->open($destination, \ZipArchive::CREATE | \ZipArchive::EXCL) !== true) throw new \RuntimeException('Could not create application archive.');
        try {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
            foreach ($iterator as $entry) {
                if ($entry->isLink()) continue;
                $resolved = $entry->getRealPath();
                $inside = $resolved !== false && (PHP_OS_FAMILY === 'Windows'
                    ? strncasecmp($resolved, $prefix, strlen($prefix)) === 0
                    : str_starts_with($resolved, $prefix));
                if (! $inside) continue;
                $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($source) + 1));
                if ($relative === 'vendor/nativephp/mobile/resources' || str_starts_with($relative, 'vendor/nativephp/mobile/resources/')) continue;
                $lower = strtolower($relative);
                if (preg_match('~(?:^|/)(?:\.git|\.aws|node_modules|fastlane|tests)(?:/|$)~', $lower)
                    || preg_match('~(?:^|/)(?:auth\.json|\.env\..+|[^/]+\.(?:key|jks|keystore|p12|p8|mobileprovision|cer))$~', $lower)
                    || preg_match('~^storage/app/(?:private|tmp)(?:/|$)~', $lower)
                    || $lower === 'bootstrap/cache/config.php') continue;
                if ($entry->isDir()) {
                    if (! $zip->addEmptyDir($relative)) throw new \RuntimeException('Could not archive application directory.');
                } elseif ($entry->isFile() && ! $zip->addFile($entry->getPathname(), $relative)) {
                    throw new \RuntimeException('Could not archive application file.');
                }
            }
            foreach (['bootstrap/cache', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views'] as $dir) {
                if ($zip->locateName($dir.'/') === false) $zip->addEmptyDir($dir);
            }
        } catch (\Throwable $exception) {
            $zip->close();
            @unlink($destination);
            throw $exception;
        }
        if (! $zip->close() || ! is_file($destination) || filesize($destination) <= 1000) {
            throw new \RuntimeException('Could not finish application archive.');
        }
        if ($zip->open($destination, \ZipArchive::RDONLY) !== true) throw new \RuntimeException('Could not verify application archive.');
        try {
            foreach (['.env', '.version', 'artisan.php', 'vendor/autoload.php', 'bootstrap/app.php'] as $required) {
                if ($zip->locateName($required) === false) throw new \RuntimeException('Application archive is incomplete.');
            }
        } finally {
            $zip->close();
        }
    }
}
