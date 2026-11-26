<?php

namespace Tests\Feature;

use App\Services\Admin\ClinicFeatureService;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MobileI18nTest extends TestCase
{
    protected function tearDown(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);
        parent::tearDown();
    }

    /**
     * Test full integration driven strictly by the real config source (clinicapps.multi_language_enabled):
     * Proves:
     * - flag=false: forces AR/RTL, hides language switcher UI, rejects switcher endpoints, returns false in clinic-app/config.
     * - flag=true: allows EN/LTR, renders switcher UI, allows switcher endpoints, returns true in clinic-app/config.
     */
    public function test_multi_language_flag_integration_via_real_config_source(): void
    {
        // 1. Explicitly verify flag=false via real config (default source of truth)
        config(['clinicapps.multi_language_enabled' => false]);
        $this->assertFalse(app(ClinicFeatureService::class)->isMultiLanguageEnabled());

        // Screen rendering forced to AR & RTL
        $respDisabled = $this->get('/mobile/login?lang=en');
        $respDisabled->assertStatus(200);
        $respDisabled->assertSee('<html lang="ar" dir="rtl"', false);
        $respDisabled->assertDontSee('<html lang="en"', false);
        $respDisabled->assertDontSee('data-open-language-modal', false);
        $respDisabled->assertDontSee('id="language-switcher-btn"', false);
        $respDisabled->assertSee('window.__multiLanguageEnabled = false', false);

        // Blade inner-header hides language switcher
        $innerHeaderDisabled = $this->blade('<x-mobile.inner-header :show-language-switcher="true" title="Test" />');
        $this->assertStringNotContainsString('data-open-language-modal', (string) $innerHeaderDisabled);

        // Switching endpoints strictly rejected
        $postDisabled = $this->post('/mobile/locale', ['locale' => 'en']);
        $postDisabled->assertStatus(403);
        $postDisabled->assertJson([
            'success' => false,
            'status' => 'disabled',
            'locale' => 'ar',
            'direction' => 'rtl',
        ]);

        $getDisabled = $this->from('/mobile/login?lang=en')->get('/mobile/set-locale/en');
        $getDisabled->assertRedirect(route('mobile.onboarding', ['lang' => 'ar']));

        // 2. Explicitly verify flag=true via real config source
        config(['clinicapps.multi_language_enabled' => true]);
        $this->assertTrue(app(ClinicFeatureService::class)->isMultiLanguageEnabled());

        // Screen rendering allows EN & LTR and has language switcher modal
        $respEnabled = $this->get('/mobile/login?lang=en');
        $respEnabled->assertStatus(200);
        $respEnabled->assertSee('<html lang="en" dir="ltr"', false);
        $respEnabled->assertSee('data-open-language-modal', false);
        $respEnabled->assertSee('window.__multiLanguageEnabled = true', false);

        // Blade inner-header shows language switcher
        $innerHeaderEnabled = $this->blade('<x-mobile.inner-header :show-language-switcher="true" title="Test" />');
        $this->assertStringContainsString('data-open-language-modal', (string) $innerHeaderEnabled);

        // Switching endpoints accepted
        $postEnabled = $this->post('/mobile/locale', ['locale' => 'en']);
        $postEnabled->assertStatus(200);
        $postEnabled->assertJson([
            'success' => true,
            'status' => 'success',
            'locale' => 'en',
            'direction' => 'ltr',
        ]);

        $getEnabled = $this->from('/mobile/login?lang=ar')->get('/mobile/set-locale/en');
        $getEnabled->assertRedirect('/mobile/login?lang=en');
    }

    /**
     * Test that multi_language_enabled defaults to false and strictly forces Arabic & RTL and hides switcher.
     */
    public function test_default_flag_disabled_forces_arabic_and_rtl_and_hides_switcher(): void
    {
        $response = $this->get('/mobile/login?lang=en');

        $response->assertStatus(200);
        $response->assertSee('lang="ar"', false);
        $response->assertSee('dir="rtl"', false);
        $response->assertDontSee('data-open-language-modal', false);
        $response->assertDontSee('id="language-switcher-btn"', false);
        $response->assertSee('window.__multiLanguageEnabled = false', false);
    }

    /**
     * Test that when flag is disabled, POST /mobile/locale returns 403 Forbidden.
     */
    public function test_default_flag_disabled_rejects_post_locale(): void
    {
        $response = $this->post('/mobile/locale', [
            'locale' => 'en',
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'status' => 'disabled',
            'locale' => 'ar',
            'direction' => 'rtl',
        ]);
        $response->assertSessionHas('locale', 'ar');
        $this->assertLocaleCookie($response, 'ar');
    }

    /**
     * Test that when flag is disabled, GET /mobile/set-locale/{locale} redirects to onboarding with lang=ar.
     */
    public function test_default_flag_disabled_rejects_get_set_locale(): void
    {
        $response = $this->from('/mobile/login?lang=en')
            ->get('/mobile/set-locale/en');

        $response->assertRedirect(route('mobile.onboarding', ['lang' => 'ar']));
        $response->assertSessionHas('locale', 'ar');
        $this->assertLocaleCookie($response, 'ar');
    }

    /**
     * Test inner header conditionally hides language switcher when multi-language is disabled.
     */
    public function test_inner_header_conditionally_hides_language_switcher(): void
    {
        // When disabled (default)
        config(['clinicapps.multi_language_enabled' => false]);
        $viewDisabled = $this->blade('<x-mobile.inner-header :show-language-switcher="true" title="Test" />');
        $this->assertStringNotContainsString('data-open-language-modal', (string) $viewDisabled);

        // When enabled
        config(['clinicapps.multi_language_enabled' => true]);
        $viewEnabled = $this->blade('<x-mobile.inner-header :show-language-switcher="true" title="Test" />');
        $this->assertStringContainsString('data-open-language-modal', (string) $viewEnabled);
    }

    /**
     * Test locale switcher endpoint changes session and cookie when flag is enabled.
     */
    public function test_locale_switcher_endpoint_sets_session_and_cookie(): void
    {
        config(['clinicapps.multi_language_enabled' => true]);

        $response = $this->post('/mobile/locale', [
            'locale' => 'en',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'locale' => 'en']);
        $response->assertSessionHas('locale', 'en');
        $this->assertLocaleCookie($response, 'en');

        // Test switching back to Arabic
        $responseAr = $this->post('/mobile/locale', [
            'locale' => 'ar',
        ]);
        $responseAr->assertStatus(200);
        $responseAr->assertJson(['success' => true, 'locale' => 'ar']);
        $responseAr->assertSessionHas('locale', 'ar');
        $this->assertLocaleCookie($responseAr, 'ar');
    }

    /**
     * Test GET /mobile/set-locale/{locale} redirects AR -> EN preserving new locale when flag is enabled.
     */
    public function test_get_set_locale_redirects_ar_to_en_preserving_query_and_session(): void
    {
        config(['clinicapps.multi_language_enabled' => true]);

        $response = $this->from('/mobile/login?lang=ar')
            ->get('/mobile/set-locale/en');

        $response->assertRedirect('/mobile/login?lang=en');
        $response->assertSessionHas('locale', 'en');
        $this->assertLocaleCookie($response, 'en');

        $followed = $this->get('/mobile/login?lang=en');
        $followed->assertStatus(200);
        $followed->assertSee('lang="en"', false);
        $followed->assertSee('dir="ltr"', false);
        $followed->assertSee('data-open-language-modal', false);
    }

    /**
     * Test GET /mobile/set-locale/{locale} redirects EN -> AR preserving new locale when flag is enabled.
     */
    public function test_get_set_locale_redirects_en_to_ar_preserving_query_and_session(): void
    {
        config(['clinicapps.multi_language_enabled' => true]);

        $response = $this->from('/mobile/login?lang=en')
            ->get('/mobile/set-locale/ar');

        $response->assertRedirect('/mobile/login?lang=ar');
        $response->assertSessionHas('locale', 'ar');
        $this->assertLocaleCookie($response, 'ar');

        $followed = $this->get('/mobile/login?lang=ar');
        $followed->assertStatus(200);
        $followed->assertSee('lang="ar"', false);
        $followed->assertSee('dir="rtl"', false);
    }

    /**
     * Test GET /mobile/set-locale/{locale} strictly prevents open redirect from external referer.
     */
    public function test_set_locale_blocks_external_referer_open_redirect(): void
    {
        config(['clinicapps.multi_language_enabled' => true]);

        $response = $this->from('https://evil.com/phish?steal=credentials')
            ->get('/mobile/set-locale/en');

        $response->assertRedirect(route('mobile.onboarding', ['lang' => 'en']));
        $this->assertStringNotContainsString('evil.com', (string) $response->headers->get('Location'));
        $response->assertSessionHas('locale', 'en');
        $this->assertLocaleCookie($response, 'en');
    }

    /**
     * Test GET /mobile/set-locale/{locale} prevents protocol-relative or dangerous schemes.
     */
    public function test_set_locale_blocks_protocol_relative_and_malformed_schemes(): void
    {
        config(['clinicapps.multi_language_enabled' => true]);

        // Protocol-relative referer
        $response1 = $this->withHeaders(['Referer' => '//evil.com/phish'])
            ->get('/mobile/set-locale/en');
        $response1->assertRedirect(route('mobile.onboarding', ['lang' => 'en']));
        $this->assertStringNotContainsString('evil.com', (string) $response1->headers->get('Location'));

        // Javascript scheme
        $response2 = $this->withHeaders(['Referer' => 'javascript:alert(1)'])
            ->get('/mobile/set-locale/ar');
        $response2->assertRedirect(route('mobile.onboarding', ['lang' => 'ar']));
        $this->assertStringNotContainsString('javascript', (string) $response2->headers->get('Location'));
    }

    /**
     * Test all 12 mobile screens render properly in Arabic with dir="rtl".
     *
     * @dataProvider mobileScreensProvider
     */
    public function test_screens_render_arabic_rtl(string $uri): void
    {
        config(['clinicapps.multi_language_enabled' => false]);

        $response = $this->withSession(['locale' => 'ar'])->get($uri);

        $response->assertStatus(200);
        $response->assertSee('lang="ar"', false);
        $response->assertSee('dir="rtl"', false);
        $this->assertDoesNotMatchRegularExpression('/\bmobile\.[a-zA-Z0-9_.]+/u', $response->getContent(), "Unresolved mobile translation keys leaked in {$uri} (AR)");
        $this->assertDoesNotMatchRegularExpression('/(&amp;#0?39;|&#0?39;|&amp;apos;|&apos;)/i', $response->getContent(), "Unrendered HTML entity leaked in {$uri} (AR)");
    }

    /**
     * Test all 12 mobile screens render properly in English with dir="ltr".
     *
     * @dataProvider mobileScreensProvider
     */
    public function test_screens_render_english_ltr(string $uri): void
    {
        config(['clinicapps.multi_language_enabled' => true]);

        $response = $this->withSession(['locale' => 'en'])->get($uri);

        $response->assertStatus(200);
        $response->assertSee('lang="en"', false);
        $response->assertSee('dir="ltr"', false);
        $this->assertDoesNotMatchRegularExpression('/\bmobile\.[a-zA-Z0-9_.]+/u', $response->getContent(), "Unresolved mobile translation keys leaked in {$uri} (EN)");
        $this->assertDoesNotMatchRegularExpression('/(&amp;#0?39;|&#0?39;|&amp;apos;|&apos;)/i', $response->getContent(), "Unrendered HTML entity leaked in {$uri} (EN)");
    }

    /**
     * Test that all t() keys used across JS codebase exist in both AR and EN dictionaries.
     */
    public function test_all_js_translation_keys_exist_in_ar_and_en_dictionaries(): void
    {
        $ar = require resource_path('../lang/ar/mobile.php');
        $en = require resource_path('../lang/en/mobile.php');

        $flatten = function ($arr, $prefix = '') use (&$flatten) {
            $res = [];
            foreach ($arr as $k => $v) {
                $key = $prefix ? "{$prefix}.{$k}" : $k;
                if (is_array($v)) {
                    $res = array_merge($res, $flatten($v, $key));
                } else {
                    $res[$key] = $v;
                }
            }

            return $res;
        };

        $flatAr = $flatten($ar);
        $flatEn = $flatten($en);

        $jsFiles = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js/mobile')));
        $usedKeys = [];

        foreach ($jsFiles as $file) {
            if ($file->isFile() && $file->getExtension() === 'js') {
                $content = file_get_contents($file->getPathname());
                if (preg_match_all('/(?<![a-zA-Z0-9_\$])t\s*\(\s*([\'"])(.*?)\1/', $content, $matches)) {
                    foreach ($matches[2] as $rawKey) {
                        if (! str_starts_with($rawKey, '#') && ! str_starts_with($rawKey, '.') && ! str_starts_with($rawKey, '[') && ! str_starts_with($rawKey, '/') && strlen($rawKey) > 1) {
                            $cleanKey = str_starts_with($rawKey, 'mobile.') ? substr($rawKey, 7) : $rawKey;
                            $usedKeys[$cleanKey] = true;
                        }
                    }
                }
            }
        }

        $usedKeys = array_keys($usedKeys);
        $this->assertGreaterThanOrEqual(100, count($usedKeys));

        $missingInAr = [];
        $missingInEn = [];

        foreach ($usedKeys as $k) {
            if (! isset($flatAr[$k])) {
                $missingInAr[] = $k;
            }
            if (! isset($flatEn[$k])) {
                $missingInEn[] = $k;
            }
        }

        $this->assertEmpty($missingInAr, 'Keys missing in lang/ar/mobile.php: '.implode(', ', $missingInAr));
        $this->assertEmpty($missingInEn, 'Keys missing in lang/en/mobile.php: '.implode(', ', $missingInEn));
    }

    /**
     * Test that all translation keys used across Blade views and components exist in both AR and EN dictionaries.
     */
    public function test_all_blade_translation_keys_exist_in_ar_and_en_dictionaries(): void
    {
        $ar = require resource_path('../lang/ar/mobile.php');
        $en = require resource_path('../lang/en/mobile.php');

        $getNestedKey = function (array $array, string $key) {
            $parts = explode('.', $key);
            $current = $array;
            foreach ($parts as $part) {
                if (! is_array($current) || ! array_key_exists($part, $current)) {
                    return null;
                }
                $current = $current[$part];
            }

            return $current;
        };

        $viewsDir = resource_path('views');
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsDir));

        $bladeKeys = [];
        foreach ($it as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            $relPath = str_replace($viewsDir.'/', '', $file->getPathname());

            if (preg_match_all("/__\(\s*['\"]mobile\.([^'\"]+)['\"]/u", $content, $m)) {
                foreach ($m[1] as $k) {
                    $bladeKeys[$k][] = $relPath;
                }
            }
            if (preg_match_all("/@lang\(\s*['\"]mobile\.([^'\"]+)['\"]/u", $content, $m)) {
                foreach ($m[1] as $k) {
                    $bladeKeys[$k][] = $relPath;
                }
            }
            if (preg_match_all("/trans\(\s*['\"]mobile\.([^'\"]+)['\"]/u", $content, $m)) {
                foreach ($m[1] as $k) {
                    $bladeKeys[$k][] = $relPath;
                }
            }
            if (preg_match_all("/data-i18n=['\"]([^'\"]+)['\"]/u", $content, $m)) {
                foreach ($m[1] as $k) {
                    $kClean = str_starts_with($k, 'mobile.') ? substr($k, 7) : $k;
                    $bladeKeys[$kClean][] = $relPath;
                }
            }
        }

        $this->assertGreaterThanOrEqual(150, count($bladeKeys), 'Expected at least 150 translation keys in Blade templates');

        $missingInAr = [];
        $missingInEn = [];

        foreach ($bladeKeys as $key => $locations) {
            $valAr = $getNestedKey($ar, $key);
            $valEn = $getNestedKey($en, $key);

            if ($valAr === null || is_array($valAr) || $valAr === '') {
                $missingInAr[] = "{$key} (in ".implode(', ', array_unique($locations)).')';
            }
            if ($valEn === null || is_array($valEn) || $valEn === '') {
                $missingInEn[] = "{$key} (in ".implode(', ', array_unique($locations)).')';
            }
        }

        $this->assertEmpty($missingInAr, 'Blade keys missing in lang/ar/mobile.php: '.implode('; ', $missingInAr));
        $this->assertEmpty($missingInEn, 'Blade keys missing in lang/en/mobile.php: '.implode('; ', $missingInEn));
    }

    /**
     * Ensure all Section 1 mobile Blade components have no hardcoded Arabic default props in @props.
     */
    public function test_section1_components_have_no_hardcoded_arabic_default_props(): void
    {
        $baseDir = resource_path('views/components/mobile/');
        $dirs = ['gateway', 'workspace', 'scan-qr', 'auth', 'onboarding'];
        $rootFiles = ['layout.blade.php', 'inner-header.blade.php', 'preauth-header.blade.php'];

        $filesToCheck = [];
        foreach ($rootFiles as $f) {
            $path = $baseDir.$f;
            if (file_exists($path)) {
                $filesToCheck[$f] = $path;
            }
        }
        foreach ($dirs as $dir) {
            $dirPath = $baseDir.$dir;
            if (! is_dir($dirPath)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dirPath));
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $rel = substr($file->getPathname(), strlen($baseDir));
                    $filesToCheck[$rel] = $file->getPathname();
                }
            }
        }

        $this->assertNotEmpty($filesToCheck, 'Expected to find Section 1 mobile components to check.');

        $leakedProps = [];
        foreach ($filesToCheck as $relName => $filePath) {
            $content = file_get_contents($filePath);
            if (preg_match('/@props\(\s*\[(.*?)\]\s*\)/s', $content, $m)) {
                $propsBlock = $m[1];
                if (preg_match_all("/[\x{0600}-\x{06FF}]+/u", $propsBlock, $arabicMatches)) {
                    $leakedProps[$relName] = array_unique($arabicMatches[0]);
                }
            }
        }

        $this->assertEmpty(
            $leakedProps,
            'Hardcoded Arabic found in @props defaults of Section 1 components: '.json_encode($leakedProps, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    private function assertLocaleCookie(TestResponse $response, string $expected): void
    {
        $cookie = collect($response->baseResponse->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'mobile_locale');

        $this->assertNotNull($cookie, 'Expected mobile_locale cookie to be set.');
        $this->assertSame($expected, $cookie->getValue());
    }

    /**
     * Provider for all 12 section 1 screens.
     */
    public static function mobileScreensProvider(): array
    {
        return [
            'onboarding' => ['/mobile/onboarding'],
            'auth-welcome' => ['/mobile/auth-welcome'],
            'login' => ['/mobile/login'],
            'register' => ['/mobile/register'],
            'login-otp' => ['/mobile/login-otp'],
            'forgot-password' => ['/mobile/forgot-password'],
            'new-password' => ['/mobile/new-password'],
            'complete-profile' => ['/mobile/complete-profile'],
            'workspaces' => ['/mobile/workspaces'],
            'choose-doctor' => ['/mobile/choose-doctor'],
            'active-doctor' => ['/mobile/active-doctor'],
            'scan-qr' => ['/mobile/scan-qr'],
        ];
    }
}
