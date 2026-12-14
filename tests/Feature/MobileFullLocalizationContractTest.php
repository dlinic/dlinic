<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class MobileFullLocalizationContractTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);
        parent::tearDown();
    }

    public function test_ar_and_en_mobile_dictionaries_have_exact_key_parity_and_no_arabic_leaks_in_en(): void
    {
        $ar = require base_path('lang/ar/mobile.php');
        $en = require base_path('lang/en/mobile.php');

        $flatten = function (array $array, string $prefix = '') use (&$flatten): array {
            $out = [];
            foreach ($array as $key => $value) {
                $fullKey = $prefix === '' ? (string) $key : $prefix.'.'.$key;
                if (is_array($value)) {
                    $out += $flatten($value, $fullKey);
                } else {
                    $out[$fullKey] = (string) $value;
                }
            }

            return $out;
        };

        $arFlat = $flatten($ar);
        $enFlat = $flatten($en);

        $this->assertNotEmpty($arFlat);
        $this->assertSame([], array_keys(array_diff_key($arFlat, $enFlat)), 'Keys missing from lang/en/mobile.php');
        $this->assertSame([], array_keys(array_diff_key($enFlat, $arFlat)), 'Keys missing from lang/ar/mobile.php');

        $allowedArabicKeys = [
            'common.arabic',
            'switcher.ar_name',
            'switcher.ar_desc',
            'preferences.ar_short',
        ];

        $leaks = [];
        foreach ($enFlat as $key => $value) {
            if (! in_array($key, $allowedArabicKeys, true) && preg_match('/[\x{0600}-\x{06FF}]/u', $value)) {
                $leaks[$key] = $value;
            }
        }

        $this->assertSame([], $leaks, 'Unexpected Arabic strings detected inside lang/en/mobile.php');
    }

    public function test_patient_mobile_blade_views_have_no_unlocalized_static_ui_strings(): void
    {
        $roots = [
            resource_path('views/mobile'),
            resource_path('views/components/mobile'),
        ];

        $excludedFiles = array_map(static fn (string $path): string => str_replace('\\', '/', $path), [
            resource_path('views/mobile/foundation.blade.php'),
            resource_path('views/mobile/ui-kit.blade.php'),
            resource_path('views/components/mobile/doctor-bottom-nav.blade.php'),
            resource_path('views/components/mobile/desktop-screens-sidebar.blade.php'),
        ]);

        $allowedPatterns = [
            '/\{\{.*?\}\}/u',
            '/\$isAr\s*\?/u',
            "/app\(\)->getLocale\(\)\s*===\s*'ar'/u",
            "/trans\('mobile\.preferences',\s*\[\],\s*'ar'\)/u",
            '/in:male,female/u',
            '/str_contains\(/u',
            '/str_starts_with\(/u',
            '/preg_match\(/u',
            '/preg_replace\(/u',
            '/oninput=/u',
            "/text x=\"15\" y=\"10\".*>عربي<\/text>/u",
            '/^\s*[\'"]?[A-Za-z]+[\'"]?\s*=>/u',
            '/^\s*[\'"]?(?:الزوجة|الزوج|الابن|الابنة|الوالد|الوالدة|الحمية والتغذية|النشاط البدني|الأدوية|يناير|فبراير|مارس|أبريل|مايو|يونيو|يوليو|أغسطس|سبتمبر|أكتوبر|نوفمبر|ديسمبر)[\'"]?/u',
            '/^.*(?:str_replace|in_array|startsWith|===\s*\'الكل|@if\(app\(\)->getLocale\(\)\s*===\s*\'en\'\)|value="عام").*$/u',
        ];

        $violations = [];

        foreach ($roots as $root) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }

                $path = str_replace('\\', '/', $file->getPathname());
                if (str_contains($path, '/doctor-admin/') || in_array($path, $excludedFiles, true)) {
                    continue;
                }

                $content = (string) file_get_contents($path);
                // Strip Blade comments, HTML comments, CSS/JS block comments
                $content = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $content);
                $content = (string) preg_replace('/<!--.*?-->/s', '', $content);
                $content = (string) preg_replace('/\/\*.*?\*\//s', '', $content);
                $content = (string) preg_replace('/@else\b.*?@endif/s', '@endif', $content);
                // Collapse multiline $isAr ? '...' : '...' expressions so ternary branches pass reliably
                $content = (string) preg_replace('/\$isAr\s*\?\s*\'[^\']*\'\s*:\s*\'[^\']*\'/su', '', $content);
                $content = (string) preg_replace('/\$days\s*=\s*\[.*?\];/su', '', $content);

                foreach (explode("\n", $content) as $lineNumber => $line) {
                    $cleanLine = (string) preg_replace('/(^|\s)\/\/.*$/u', '', $line);
                    if (! preg_match('/[\x{0600}-\x{06FF}]/u', $cleanLine)) {
                        continue;
                    }
                    if (str_contains($cleanLine, "=== 'غير مسجل'")) {
                        continue;
                    }

                    // Check specifically for raw attribute literals or standalone tag text not driven by __()
                    $withoutDirectives = $cleanLine;
                    foreach ($allowedPatterns as $pattern) {
                        if (preg_match($pattern, $cleanLine)) {
                            $withoutDirectives = '';
                            break;
                        }
                    }

                    if ($withoutDirectives !== '' && preg_match('/[\x{0600}-\x{06FF}]/u', $withoutDirectives)) {
                        $relative = str_replace(str_replace('\\', '/', base_path()).'/', '', $path);
                        $violations[] = $relative.':'.($lineNumber + 1).' => '.trim($cleanLine);
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Unlocalized Arabic strings found in Patient Blade files:\n".implode("\n", $violations));
    }

    public function test_patient_mobile_javascript_has_no_unlocalized_ui_strings(): void
    {
        $root = resource_path('js/mobile');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        $violations = [];

        $allowedJsLines = [
            'const eastern = [',
            'includes(\'م\')',
            'includes(\'ص\')',
            'header a[title="Back"], header a[title="الرجوع"]',
            'val === \'لا أعلم\'',
            'cb.value.includes(\'لا أعاني\')',
            "getLocale() === 'en' ? ', ' : '، '",
            "isEnglishMode ? ', ' : '، '",
        ];

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'js') {
                continue;
            }

            $path = $file->getPathname();
            if (str_contains($path, DIRECTORY_SEPARATOR.'mocks'.DIRECTORY_SEPARATOR) || str_ends_with($path, DIRECTORY_SEPARATOR.'i18n.js')) {
                continue;
            }

            $content = (string) file_get_contents($path);
            $content = (string) preg_replace('/\/\*.*?\*\//s', '', $content);

            foreach (explode("\n", $content) as $lineNumber => $line) {
                $cleanLine = (string) preg_replace('/(^|\s)\/\/.*$/u', '', $line);
                if (! preg_match('/[\x{0600}-\x{06FF}]/u', $cleanLine)) {
                    continue;
                }
                if (str_contains($cleanLine, 't(\'')) {
                    continue;
                }

                $isAllowed = false;
                foreach ($allowedJsLines as $allowed) {
                    if (str_contains($cleanLine, $allowed)) {
                        $isAllowed = true;
                        break;
                    }
                }

                if (! $isAllowed) {
                    $relative = str_replace(base_path().'/', '', $path);
                    $violations[] = $relative.':'.($lineNumber + 1).' => '.trim($cleanLine);
                }
            }
        }

        $this->assertSame([], $violations, "Unlocalized Arabic strings found in Mobile JS:\n".implode("\n", $violations));
    }

    public function test_patient_mobile_screens_render_english_ltr_and_arabic_rtl(): void
    {
        $owner = User::factory()->create();
        $specialty = Specialty::create([
            'name' => 'Pediatrics',
            'is_active' => true,
        ]);

        $clinic = Clinic::create([
            'user_id' => $owner->id,
            'specialty_id' => $specialty->id,
            'name' => 'Dlinic Care Clinic',
            'doctor_name' => 'Dr. Ahmed Hassan',
            'doctor_phone' => '01012345678',
            'primary_color' => '#0875D1',
            'status' => 'active',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'Main Branch',
            'address' => '15 Tahrir St, Cairo',
            'phone' => '01012345678',
            'status' => 'active',
        ]);

        Service::create([
            'clinic_id' => $clinic->id,
            'name' => 'General Consultation',
            'title' => 'General Consultation',
            'price' => 300,
            'estimated_duration' => 20,
            'is_active' => true,
        ]);

        foreach (['online-booking', 'video-consultations', 'medical-chat', 'health-tracker', 'clinic-store'] as $featureKey) {
            $feature = Feature::firstOrCreate(
                ['key' => $featureKey],
                [
                    'name' => $featureKey,
                    'description' => $featureKey,
                    'price' => 300,
                    'price_type' => 'monthly',
                    'is_active' => true,
                ]
            );
            ClinicFeature::firstOrCreate(
                ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
                ['price' => 300, 'is_enabled' => true, 'is_active' => true]
            );
        }

        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'Test Patient',
            'phone' => '01099887766',
            'password' => bcrypt('password'),
        ]);

        // 1. Flag disabled forces AR / RTL even with ?lang=en
        config(['clinicapps.multi_language_enabled' => false]);
        $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/home?lang=en')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSee(__('mobile.home.in_clinic_booking', [], 'ar'));

        // 2. Flag enabled with ?lang=en renders EN / LTR across all core patient screens
        config(['clinicapps.multi_language_enabled' => true]);

        // The login screen is for guests: a signed-in patient opening it goes straight home.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/mobile/login?lang=en')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr"', false)
            ->assertSee(__('mobile.login.submit_btn', [], 'en'));

        $englishScreens = [
            '/mobile/home?lang=en' => __('mobile.home.in_clinic_booking', [], 'en'),
            '/mobile/booking?lang=en' => __('mobile.booking.header_title', [], 'en'),
            '/mobile/appointments?lang=en' => __('mobile.appointments.header_title', [], 'en'),
            '/mobile/notifications?lang=en' => __('mobile.notifications.header_title', [], 'en'),
            '/mobile/profile?lang=en' => __('mobile.profile.index_header_title', [], 'en'),
            '/mobile/telehealth/chat?lang=en' => __('mobile.telehealth.chat.faq_btn', [], 'en'),
            '/mobile/telehealth/qa?lang=en' => __('mobile.telehealth.qa.ask_now_btn', [], 'en'),
        ];

        foreach ($englishScreens as $uri => $expectedEnglishText) {
            $response = $this->actingAs($patient, 'patient')
                ->withSession(['active_clinic_id' => $clinic->id])
                ->get($uri);

            $this->assertSame(200, $response->status(), "Failed rendering {$uri}: HTTP {$response->status()}");
            $response->assertSee('<html lang="en" dir="ltr"', false);
            $response->assertSee($expectedEnglishText);
        }
    }
}
