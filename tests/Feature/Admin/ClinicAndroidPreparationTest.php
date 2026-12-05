<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ClinicAndroidPreparationTest extends TestCase
{
    public function test_preparation_refuses_to_run_in_the_live_project(): void
    {
        $previous = getenv('BUILD_WORKSPACE_DIR');
        try {
            putenv('BUILD_WORKSPACE_DIR');
            $this->assertSame(1, Artisan::call('clinic-apps:prepare-android'));
            $this->assertStringContainsString('isolated build session', Artisan::output());
        } finally {
            $previous === false ? putenv('BUILD_WORKSPACE_DIR') : putenv('BUILD_WORKSPACE_DIR='.$previous);
        }
    }

    public function test_bundle_copy_and_archive_exclude_private_files_and_clean_environment(): void
    {
        $root = storage_path('app/clinic-bundle-fixture');
        $source = $root.'/source';
        $destination = $root.'/destination';
        foreach ([$source.'/bootstrap', $source.'/vendor/nativephp/mobile/resources', $source.'/storage/app/private', $destination] as $directory) {
            File::makeDirectory($directory, 0755, true, true);
        }
        File::put($source.'/.env', "APP_KEY=fixture-secret\nMOBILE_APP_MODE=white_label\n");
        File::put($source.'/auth.json', 'private');
        File::put($source.'/signing.p12', 'private');
        File::put($source.'/storage/app/private/secret.txt', 'private');
        File::put($source.'/vendor/nativephp/mobile/resources/template.txt', 'build-only');
        File::put($source.'/vendor/autoload.php', random_bytes(2048));
        File::put($source.'/bootstrap/app.php', '<?php return true;');
        $command = new class extends \App\Console\Commands\PrepareClinicAndroidBuild {
            public function copyForTest(string $source, string $destination): void { $this->copyClinicBundleSource($source, $destination); }
            public function prepareDirectoriesForTest(string $destination): void { $this->prepareClinicRuntimeDirectories($destination); }
            public function cleanForTest(string $path): void { $this->cleanEnvFile($path); }
            public function archiveForTest(string $source, string $destination): void { $this->writeClinicBundleArchive($source, $destination); }
        };
        $command->copyForTest($source, $destination);
        $command->prepareDirectoriesForTest($destination);
        $this->assertDirectoryExists($destination.'/bootstrap/cache');
        $this->assertDirectoryExists($destination.'/storage/framework/views');
        $this->assertFileDoesNotExist($destination.'/auth.json');
        $this->assertFileDoesNotExist($destination.'/signing.p12');
        $this->assertDirectoryDoesNotExist($destination.'/storage/app/private');
        $this->assertFileExists($destination.'/vendor/nativephp/mobile/resources/template.txt');
        $command->cleanForTest($destination.'/.env');
        File::put($destination.'/.version', '1.0.0b1');
        File::put($destination.'/artisan.php', '<?php return true;');
        $archive = $root.'/bundle.zip';
        $command->archiveForTest($destination, $archive);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($archive, \ZipArchive::RDONLY));
        try {
            $this->assertStringNotContainsString('fixture-secret', (string) $zip->getFromName('.env'));
            $this->assertFalse($zip->locateName('vendor/nativephp/mobile/resources/template.txt'));
            $this->assertNotFalse($zip->locateName('vendor/autoload.php'));
        } finally {
            $zip->close();
        }
    }

    public function test_android_label_preserves_special_characters_as_valid_xml(): void
    {
        $directory = storage_path('app/clinic-label-fixture');
        File::makeDirectory($directory, 0755, true, true);
        $manifest = $directory.'/AndroidManifest.xml';
        File::put($manifest, '<manifest xmlns:android="http://schemas.android.com/apk/res/android"><application android:label="__CLINIC_ANDROID_LABEL__" /></manifest>');
        $command = new class extends \App\Console\Commands\PrepareClinicAndroidBuild {
            public function writeForTest(string $path, string $name): void { $this->writeSafeAndroidLabel($path, $name); }
        };
        $name = 'عيادة "أ" & $1';
        $command->writeForTest($manifest, $name);
        $xml = new \DOMDocument();
        $this->assertTrue($xml->load($manifest));
        $this->assertSame($name, $xml->getElementsByTagName('application')->item(0)->getAttributeNS('http://schemas.android.com/apk/res/android', 'label'));
    }
}
