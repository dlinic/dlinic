<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The iPhone app (Dlinic and white-label clinic apps) must carry the camera, microphone and photo
 * permission reasons, or iOS closes it on first use and App Review rejects it. NativePHP no longer
 * reads them from nativephp.json, so native:sync-ios-permissions writes them into the Xcode
 * project's Info.plist files, starting from NativePHP's own templates.
 */
class SyncNativeIosPermissionsTest extends TestCase
{
    private string $iosDir;

    private bool $createdIosDir = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->iosDir = base_path('nativephp/ios');
        if (is_dir($this->iosDir)) {
            $this->markTestSkipped('A real NativePHP iOS project is here; not touching it.');
        }
        $this->createdIosDir = true;
        $templates = base_path('vendor/nativephp/mobile/resources/xcode');
        File::ensureDirectoryExists($this->iosDir.'/NativePHP');
        File::copy($templates.'/NativePHP/Info.plist', $this->iosDir.'/NativePHP/Info.plist');
        File::copy($templates.'/NativePHP-simulator-Info.plist', $this->iosDir.'/NativePHP-simulator-Info.plist');
    }

    protected function tearDown(): void
    {
        if ($this->createdIosDir) {
            File::deleteDirectory($this->iosDir);
        }
        parent::tearDown();
    }

    /** @return array<string, string> top-level string values of a plist */
    private function plistStrings(string $file): array
    {
        $dom = new \DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->load($file);
        $values = [];
        $key = null;
        foreach ($dom->getElementsByTagName('dict')->item(0)->childNodes as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }
            if ($node->tagName === 'key') {
                $key = $node->textContent;
            } else {
                if ($key !== null && $node->tagName === 'string') {
                    $values[$key] = $node->textContent;
                }
                $key = null;
            }
        }

        return $values;
    }

    public function test_the_templates_lack_the_texts_and_the_sync_writes_them_into_both_plists(): void
    {
        $texts = config('nativephp.ios.usage_descriptions');
        $this->assertArrayHasKey('NSCameraUsageDescription', $texts);
        $this->assertArrayHasKey('NSMicrophoneUsageDescription', $texts);
        $this->assertArrayHasKey('NSPhotoLibraryUsageDescription', $texts);

        $this->artisan('native:sync-ios-permissions', ['--check' => true])->assertExitCode(1);
        $this->artisan('native:sync-ios-permissions')->assertExitCode(0);
        $this->artisan('native:sync-ios-permissions', ['--check' => true])->assertExitCode(0);

        foreach (\App\Console\Commands\SyncNativeIosPermissionsCommand::plistPaths() as $file) {
            $values = $this->plistStrings($file);
            foreach ($texts as $key => $text) {
                $this->assertSame($text, $values[$key] ?? null, "$key missing in $file");
            }
            // The rest of NativePHP's settings are kept.
            $this->assertStringContainsString('<key>CFBundleURLTypes</key>', file_get_contents($file));
            $this->assertStringContainsString('<key>NSAppTransportSecurity</key>', file_get_contents($file));
        }
    }

    public function test_running_it_again_changes_nothing_and_a_changed_text_is_replaced_not_duplicated(): void
    {
        $file = $this->iosDir.'/NativePHP/Info.plist';
        $this->artisan('native:sync-ios-permissions')->assertExitCode(0);
        $first = file_get_contents($file);
        $this->artisan('native:sync-ios-permissions')->assertExitCode(0);
        $this->assertSame($first, file_get_contents($file));

        config(['nativephp.ios.usage_descriptions.NSCameraUsageDescription' => 'نص جديد للكاميرا']);
        $this->artisan('native:sync-ios-permissions')->assertExitCode(0);
        $this->assertSame('نص جديد للكاميرا', $this->plistStrings($file)['NSCameraUsageDescription']);
        $this->assertSame(1, substr_count(file_get_contents($file), '<key>NSCameraUsageDescription</key>'));
    }
}
