<?php

declare(strict_types=1);

namespace Tests\Unit\Mobile;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The app's screens ask and tell through its own dialog (window.appConfirm / appAlert),
 * never the browser's confirm()/alert() box, which shows "The page at https://... says"
 * with English OK/CANCEL buttons.
 */
class NoBrowserDialogsTest extends TestCase
{
    public function test_mobile_screens_do_not_use_browser_confirm_or_alert(): void
    {
        $root = dirname(__DIR__, 3);
        $dirs = [
            $root.'/resources/views/mobile',
            $root.'/resources/views/components/mobile',
            $root.'/resources/js/mobile',
        ];

        $found = [];
        foreach ($dirs as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (! preg_match('/\.(php|js)$/', $file->getFilename())) {
                    continue;
                }
                foreach (file($file->getPathname()) as $number => $line) {
                    $code = preg_replace('#^\s*(//|\*|/\*).*#', '', $line);
                    // window.alert stays allowed only as the fallback in "(window.appAlert || window.alert)".
                    $code = str_replace('(window.appAlert || window.alert)', '', $code);
                    if (preg_match('/(?<![\w.$])(?:window\.)?(confirm|alert)\s*\(/', $code)) {
                        $found[] = str_replace($root.DIRECTORY_SEPARATOR, '', $file->getPathname()).':'.($number + 1);
                    }
                }
            }
        }

        $this->assertSame([], $found, "Use window.appConfirm / window.appAlert instead of the browser box:\n".implode("\n", $found));
    }

    public function test_delete_forms_confirm_through_the_app_dialog(): void
    {
        $root = dirname(__DIR__, 3);
        foreach ([
            'resources/views/mobile/doctor-admin/doctor-certificates.blade.php',
            'resources/views/mobile/doctor-admin/diet-instructions.blade.php',
        ] as $view) {
            $source = file_get_contents($root.'/'.$view);
            $this->assertStringNotContainsString('onsubmit="return confirm', $source, $view);
            $this->assertStringContainsString('data-app-confirm=', $source, $view);
        }
    }

    public function test_add_and_edit_forms_do_not_open_the_keyboard_by_themselves(): void
    {
        $root = dirname(__DIR__, 3);
        $checks = [
            'resources/views/mobile/doctor-admin/roles.blade.php' => "getElementById('role-name-input')?.focus()",
            'resources/views/mobile/doctor-admin/services-pricing.blade.php' => "getElementById('add_title').focus()",
        ];
        foreach ($checks as $view => $call) {
            $this->assertStringNotContainsString($call, file_get_contents($root.'/'.$view), $view);
        }
    }
}
