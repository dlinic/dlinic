<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Mobile\MobileTranslationsController;
use Tests\TestCase;

class MobileTranslationsScriptTest extends TestCase
{
    public function test_translations_script_serves_the_mobile_strings_and_is_cacheable(): void
    {
        $response = $this->get('/mobile-i18n/ar.js');

        $response->assertOk();
        $this->assertStringStartsWith('application/javascript', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('max-age=31536000', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));

        $body = (string) $response->getContent();
        $this->assertStringStartsWith('window.__translations = ', $body);
        $decoded = json_decode(substr($body, strlen('window.__translations = '), -1), true);
        $this->assertSame(trans('mobile', [], 'ar'), $decoded);
        $this->assertNull($response->headers->get('Set-Cookie'));
    }

    public function test_unknown_locale_is_not_found(): void
    {
        $this->get('/mobile-i18n/zz.js')->assertNotFound();
    }

    public function test_script_url_is_versioned_by_the_translation_file(): void
    {
        $url = MobileTranslationsController::url('ar');

        $this->assertMatchesRegularExpression('#/mobile-i18n/ar\.js\?v=[0-9a-f]{10}$#', $url);
        $this->assertSame($url, MobileTranslationsController::url('ar'));
    }
}
