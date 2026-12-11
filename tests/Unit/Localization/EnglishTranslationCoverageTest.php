<?php

declare(strict_types=1);

namespace Tests\Unit\Localization;

use PHPUnit\Framework\TestCase;

/**
 * Every Arabic text the app passes through __() needs an English entry in
 * lang/en.json, or English users see Arabic.
 */
class EnglishTranslationCoverageTest extends TestCase
{
    public function test_every_translated_arabic_text_has_an_english_entry(): void
    {
        $root = dirname(__DIR__, 3);
        $english = json_decode((string) file_get_contents($root.'/lang/en.json'), true);
        $this->assertIsArray($english, 'lang/en.json is not valid JSON.');

        $files = [];
        foreach (['app', 'Modules', 'resources/views/mobile', 'resources/views/components/mobile', 'resources/views/admin', 'resources/views/layouts'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/'.$dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                $path = str_replace('\\', '/', $file->getPathname());
                if (str_ends_with($path, '.php') && ! preg_match('~/(tests?|database|Database)/~', $path)) {
                    $files[] = $path;
                }
            }
        }

        $missing = [];
        foreach ($files as $path) {
            preg_match_all("/__\(\s*'((?:[^'\\\\]|\\\\.)*)'/u", (string) file_get_contents($path), $matches);
            foreach ($matches[1] as $key) {
                $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $key);
                if (preg_match('/\p{Arabic}/u', $key) && ! array_key_exists($key, $english)) {
                    $missing[$key] = substr($path, strlen($root) + 1);
                }
            }
        }

        $this->assertSame([], $missing, 'Arabic texts with no English entry in lang/en.json.');
    }
}
