<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LandingItem;
use App\Models\Package;
use App\Models\PlatformSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LandingPageService
{
    public const CACHE_KEY_PAYLOAD = 'landing_page_payload_v2';

    public const DEFAULT_SECTIONS_CONFIG = [
        'hero'        => ['visible' => true, 'order' => 1],
        'stats'       => ['visible' => true, 'order' => 2],
        'about'       => ['visible' => true, 'order' => 3],
        'comparison'  => ['visible' => true, 'order' => 4],
        'features'    => ['visible' => true, 'order' => 5],
        'roi'         => ['visible' => true, 'order' => 6],
        'screenshots' => ['visible' => true, 'order' => 7],
        'steps'       => ['visible' => true, 'order' => 8],
        'packages'    => ['visible' => true, 'order' => 9],
        'faq'         => ['visible' => true, 'order' => 10],
        'contact'     => ['visible' => true, 'order' => 11],
        'cta'         => ['visible' => true, 'order' => 12],
    ];

    /**
     * Default settings map (every key is editable from Super Admin).
     *
     * @return array<string, mixed>
     */
    public static function defaultSettings(): array
    {
        return [
            'landing_enabled' => '1',
            'landing_default_theme' => 'light',

            // Branding & SEO
            'landing_brand_name_ar' => 'دلينيك',
            'landing_brand_name_en' => 'Dlinic',
            'landing_tagline_ar' => 'المنظومة الطبية الذكية لإدارة العيادات وتجربة المريض',
            'landing_tagline_en' => 'Smart Healthcare Platform for Clinic Management & Patient Experience',
            'landing_meta_title_ar' => 'دلينيك (Dlinic) — المنظومة الطبية الذكية للعيادات والمرضى',
            'landing_meta_title_en' => 'Dlinic — Smart Healthcare Platform for Clinics & Patients',
            'landing_meta_description_ar' => 'احجز موعدك، تابع دورك لحظياً، تواصل مع طبيبك عبر الفيديو، وأدر عيادتك باحترافية كاملة عبر تطبيق دلينيك.',
            'landing_meta_description_en' => 'Book appointments, track live clinic queues, consult doctors via video, and manage your clinic professionally with Dlinic.',
            'landing_logo_path' => 'images/dlinic/Dlinic_Logo_Transparent.png',
            'landing_logo_dark_path' => 'images/dlinic/Dlinic_Logo_Transparent.png',
            'landing_favicon_path' => 'images/dlinic/favicon-32x32.png',
            'landing_og_image_path' => 'images/dlinic/Dlinic_Logo_Transparent.png',

            // Colors (Dlinic Design System v1.0)
            'landing_color_primary' => '#0875D1',
            'landing_color_primary_hover' => '#0759A8',
            'landing_color_accent' => '#00A6B5',
            'landing_color_bg_light' => '#F8FBFD',
            'landing_color_card_light' => '#FFFFFF',
            'landing_color_text_light' => '#0B172A',
            'landing_color_bg_dark' => '#0B1120',
            'landing_color_card_dark' => '#162238',
            'landing_color_text_dark' => '#F1F5F9',

            // App Store & Google Play Links
            'landing_google_play_enabled' => '1',
            'landing_google_play_url' => 'https://play.google.com/store/apps',
            'landing_app_store_enabled' => '1',
            'landing_app_store_url' => 'https://apps.apple.com/',
            'landing_direct_apk_enabled' => '0',
            'landing_direct_apk_url' => '',

            // Contact & Email
            'landing_contact_email' => 'support@dlinic.com',
            'landing_contact_phone' => '+20 100 000 0000',
            'landing_contact_whatsapp' => '',
            'landing_contact_address_ar' => 'القاهرة، جمهورية مصر العربية',
            'landing_contact_address_en' => 'Cairo, Egypt',
            'landing_contact_form_enabled' => '1',

            // Hero Section
            'landing_hero_badge_ar' => 'رعاية طبية أقرب إليك — إصدار 2026',
            'landing_hero_badge_en' => 'Care Closer To You — 2026 Edition',
            'landing_hero_title_ar' => 'منظومتك الطبية المتكاملة في جيبك، لحظة بلحظة',
            'landing_hero_title_en' => 'Your Complete Healthcare Ecosystem, Right in Your Pocket',
            'landing_hero_subtitle_ar' => 'دلينيك يربط المرضى بالأطباء والعيادات عبر تجربة هاتف ذكية وسلسة: حجز فوري، تتبع الدور المباشر، استشارات مرئية، وملف طبي رقمي متكامل.',
            'landing_hero_subtitle_en' => 'Dlinic connects patients with doctors and clinics through a seamless mobile experience: instant booking, live queue tracking, video consultations, and unified medical records.',
            'landing_hero_primary_cta_ar' => 'حمّل التطبيق الآن',
            'landing_hero_primary_cta_en' => 'Download the App',
            'landing_hero_secondary_cta_ar' => 'استكشف المميزات',
            'landing_hero_secondary_cta_en' => 'Explore Features',
            'landing_hero_image_light' => 'images/landing/screenshots/onboarding-light.png',
            'landing_hero_image_dark' => 'images/landing/screenshots/onboarding-dark.png',

            // About Section
            'landing_about_badge_ar' => 'فكرة المشروع',
            'landing_about_badge_en' => 'Our Vision',
            'landing_about_title_ar' => 'لماذا دلينيك؟ تجربة رعاية صحية بلا انتظار أو تعقيد',
            'landing_about_title_en' => 'Why Dlinic? Healthcare Without Waiting or Complexity',
            'landing_about_description_ar' => 'انطلقت فكرة دلينيك لحل أكبر تحديين في العيادات العربية: انتظار المرضى الطويل دون معرفة دورهم الفعلي، وتشتت إدارة العيادة بين السجلات الورقية وتطبيقات غير مترابطة. نجمع المريض والطبيب والطاقم الطبي في منصة واحدة تدعم الوضعين النهاري والليلي.',
            'landing_about_description_en' => 'Dlinic was built to solve two major healthcare challenges: long unpredictable clinic waits for patients, and fragmented clinic operations for doctors. We unify patients, doctors, and clinic staff in one modern platform.',
            'landing_about_highlight_ar' => 'يدعم العيادات المستقلة (White-Label) والمنصة الموحدة للعيادات.',
            'landing_about_highlight_en' => 'Supports both standalone White-Label clinic apps and the unified Dlinic network.',

            // Section Headings
            'landing_features_title_ar' => 'كل ما تحتاجه في تطبيق واحد',
            'landing_features_title_en' => 'Everything You Need in One Platform',
            'landing_features_subtitle_ar' => 'مصمم بعناية ليخدم المريض في رحلته العلاجية، والطبيب في إدارة عيادته.',
            'landing_features_subtitle_en' => 'Thoughtfully crafted for both the patient journey and clinic management.',

            'landing_screenshots_title_ar' => 'جولة داخل تطبيق دلينيك',
            'landing_screenshots_title_en' => 'Inside the Dlinic App',
            'landing_screenshots_subtitle_ar' => 'واجهات مصممة لراحة العين في الوضع النهاري والوضع الليلي.',
            'landing_screenshots_subtitle_en' => 'Interfaces crafted for clarity in both Light and Dark modes.',

            'landing_steps_title_ar' => 'ابدأ في 3 خطوات بسيطة',
            'landing_steps_title_en' => 'Get Started in 3 Simple Steps',
            'landing_steps_subtitle_ar' => 'من تحميل التطبيق وحتى متابعة كشفك الطبي في دقائق.',
            'landing_steps_subtitle_en' => 'From downloading the app to tracking your visit in minutes.',

            'landing_packages_title_ar' => 'باقات مرنة تناسب كل عيادة',
            'landing_packages_title_en' => 'Flexible Plans for Every Clinic',
            'landing_packages_subtitle_ar' => 'اختر الباقة المناسبة لحجم عيادتك أو مركزك الطبي.',
            'landing_packages_subtitle_en' => 'Choose the plan that fits your clinic or medical center.',

            'landing_faq_title_ar' => 'الأسئلة الشائعة',
            'landing_faq_title_en' => 'Frequently Asked Questions',
            'landing_faq_subtitle_ar' => 'إجابات سريعة على أكثر الاستفسارات شيوعاً حول دلينيك.',
            'landing_faq_subtitle_en' => 'Quick answers to the most common questions about Dlinic.',

            'landing_contact_title_ar' => 'تواصل معنا مباشرة',
            'landing_contact_title_en' => 'Get in Touch With Us',
            'landing_contact_subtitle_ar' => 'هل لديك استفسار أو ترغب في انضمام عيادتك لمنظومة دلينيك؟ راسلنا وسنرد عليك سريعاً.',
            'landing_contact_subtitle_en' => 'Have a question or want to onboard your clinic to Dlinic? Send us a message anytime.',

            'landing_cta_title_ar' => 'جاهز لتجربة طبية أذكى وأقرب؟',
            'landing_cta_title_en' => 'Ready for a Smarter Healthcare Experience?',
            'landing_cta_subtitle_ar' => 'انضم لمنظومة دلينيك وابدأ تجربة طبية أسهل لعيادتك ومرضاك.',
            'landing_cta_subtitle_en' => 'Join Dlinic and start an easier care experience for your clinic and your patients.',

            // Footer & Legal
            'landing_footer_about_ar' => 'دلينيك منصة طبية متكاملة تربط المرضى بالعيادات والأطباء عبر تجربة هاتف ذكية وسريعة.',
            'landing_footer_about_en' => 'Dlinic is an integrated healthcare platform connecting patients with clinics and doctors through a fast mobile experience.',
            'landing_footer_copyright_ar' => 'جميع الحقوق محفوظة © دلينيك (Dlinic)',
            'landing_footer_copyright_en' => 'All rights reserved © Dlinic',
            'landing_privacy_url' => '/privacy-policy',
            'landing_terms_url' => '/terms',
            'landing_refund_url' => '/refund-policy',

            // Interactive Chatbot (100% Free Rule-Based for Doctors/Clinics)
            'landing_chatbot_enabled' => '1',
            'landing_chatbot_welcome_ar' => 'أهلاً بك دكتور في دلينيك! أنا مساعدك التفاعلي. اختر من الأزرار التالية لمعرفة التفاصيل فوراً:',
            'landing_chatbot_welcome_en' => 'Welcome Doctor to Dlinic! I am your interactive assistant. Pick a topic below to get instant details:',
            'landing_chatbot_add_clinic_ar' => "لإضافة عيادتك إلى منظومة دلينيك:\n1️⃣ أرسل اسمك واسم العيادة ورقمك في نموذج التواصل بالأسفل.\n2️⃣ يتواصل معك فريقنا لتحديد الباقة المناسبة (تطبيق موحد أو White-Label خاص).\n3️⃣ يتم تفعيل عيادتك ولوحة التحكم ورمز QR خلال 24 ساعة.",
            'landing_chatbot_add_clinic_en' => "To onboard your clinic to Dlinic:\n1️⃣ Submit your name, clinic name, and phone in the contact form below.\n2️⃣ Our team helps you pick the right plan (Unified or White-Label app).\n3️⃣ Your clinic dashboard and QR code go live within 24 hours.",

            // Sections Visibility & Order
            'landing_sections_config' => json_encode(self::DEFAULT_SECTIONS_CONFIG),
        ];
    }

    public static function isLandingEnabled(): bool
    {
        try {
            // Remembered answer: this runs on every visit to the landing page.
            if (! \App\Support\TableCheck::exists('platform_settings')) {
                return true;
            }
            $val = PlatformSetting::get('landing_enabled', '1');

            return filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? ($val === '1' || $val === 1 || $val === true);
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * Build complete cached payload for the public Landing Page.
     *
     * @return array<string, mixed>
     */
    public function getPublicPayload(): array
    {
        return Cache::remember(self::CACHE_KEY_PAYLOAD, 300, function (): array {
            $settings = $this->getSettings();
            $items = $this->getGroupedItems(onlyActive: true);
            $sections = $this->getSectionsConfig($settings);

            $packages = collect();
            try {
                if (Schema::connection((new Package())->getConnectionName())->hasTable('packages')) {
                    $packages = Package::query()
                        ->with(['features' => fn ($q) => $q->where('is_active', true)])
                        ->where('is_active', true)
                        ->orderBy('price')
                        ->take(6)
                        ->get();
                }
            } catch (\Throwable) {
                $packages = collect();
            }

            $clinicsPublic = collect();
            try {
                if (\App\Support\TableCheck::exists('clinics', (new \App\Models\Clinic())->getConnectionName())) {
                    // STRICT WHITELIST: Only public, patient-visible clinic & doctor names. No trial/awaiting-KYC clinics.
                    $clinicsPublic = \App\Models\Clinic::query()
                        ->where('status', 'active')
                        ->visibleToPatients()
                        ->orderBy('name')
                        ->take(20)
                        ->get(['name', 'name_en', 'doctor_name', 'doctor_name_en']);
                }
            } catch (\Throwable) {
                $clinicsPublic = collect();
            }

            $specialtiesPublic = collect();
            try {
                if (\App\Support\TableCheck::exists('specialties', (new \App\Models\Specialty())->getConnectionName())) {
                    $specialtiesPublic = \App\Models\Specialty::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->take(30)
                        ->get(['name', 'name_en']);
                }
            } catch (\Throwable) {
                $specialtiesPublic = collect();
            }

            return [
                'settings' => $settings,
                'items' => $items,
                'sections' => $sections,
                'packages' => $packages,
                'clinicsPublic' => $clinicsPublic,
                'specialtiesPublic' => $specialtiesPublic,
            ];
        });
    }

    /**
     * Merge stored PlatformSettings with defaults.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $defaults = self::defaultSettings();
        $stored = [];

        try {
            if (Schema::connection((new PlatformSetting())->getConnectionName())->hasTable('platform_settings')) {
                $all = PlatformSetting::allCached();
                foreach (array_keys($defaults) as $key) {
                    if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
                        $stored[$key] = $all[$key];
                    }
                }
            }
        } catch (\Throwable) {
            // Fall back cleanly to defaults
        }

        return array_merge($defaults, $stored);
    }

    /**
     * Parse and sort sections visibility/order configuration.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, array{visible: bool, order: int}>
     */
    public function getSectionsConfig(array $settings): array
    {
        $raw = $settings['landing_sections_config'] ?? null;
        $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        if (! is_array($decoded)) {
            $decoded = [];
        }

        $merged = [];
        foreach (self::DEFAULT_SECTIONS_CONFIG as $key => $default) {
            $item = is_array($decoded[$key] ?? null) ? $decoded[$key] : [];
            $merged[$key] = [
                'visible' => (bool) ($item['visible'] ?? $default['visible']),
                'order'   => (int) ($item['order'] ?? $default['order']),
            ];
        }

        uasort($merged, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $merged;
    }

    /**
     * Group LandingItems by section.
     *
     * @return array<string, \Illuminate\Support\Collection<int, LandingItem>>
     */
    public function getGroupedItems(bool $onlyActive = false): array
    {
        $grouped = [];
        foreach (LandingItem::SECTIONS as $section) {
            $grouped[$section] = collect();
        }

        try {
            if (! Schema::connection((new LandingItem())->getConnectionName())->hasTable('landing_items')) {
                return $grouped;
            }

            $query = LandingItem::query()->ordered();
            if ($onlyActive) {
                $query->active();
            }

            foreach ($query->get() as $item) {
                if (isset($grouped[$item->section])) {
                    $grouped[$item->section]->push($item);
                }
            }
        } catch (\Throwable) {
            // Ignore during pre-migration
        }

        return $grouped;
    }

    /**
     * Persist updated settings and uploaded images.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|null>  $files
     */
    public function updateSettings(array $data, array $files = []): void
    {
        $defaults = self::defaultSettings();
        $current = $this->getSettings();

        $fileKeys = [
            'landing_logo_path',
            'landing_logo_dark_path',
            'landing_favicon_path',
            'landing_og_image_path',
            'landing_hero_image_light',
            'landing_hero_image_dark',
        ];

        foreach ($fileKeys as $key) {
            if (! empty($files[$key]) && $files[$key] instanceof UploadedFile) {
                $newPath = $this->storePublicImage($files[$key], 'uploads');
                $this->deleteOldUploadedFile($current[$key] ?? null);
                $data[$key] = $newPath;
            }
        }

        // Normalize sections config if submitted as form array
        if (isset($data['sections']) && is_array($data['sections'])) {
            $sectionsConfig = [];
            foreach (self::DEFAULT_SECTIONS_CONFIG as $key => $def) {
                $row = $data['sections'][$key] ?? [];
                $sectionsConfig[$key] = [
                    'visible' => filter_var($row['visible'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'order'   => max(1, (int) ($row['order'] ?? $def['order'])),
                ];
            }
            $data['landing_sections_config'] = json_encode($sectionsConfig);
            unset($data['sections']);
        }

        $conn = (new PlatformSetting())->getConnectionName();
        DB::connection($conn)->transaction(function () use ($data, $defaults): void {
            foreach ($data as $key => $value) {
                if (! array_key_exists($key, $defaults)) {
                    continue;
                }
                PlatformSetting::set($key, is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''));
            }
        });

        self::forgetCache();
    }

    public function storePublicImage(UploadedFile $file, string $subfolder = 'uploads'): string
    {
        $dir = public_path("images/landing/{$subfolder}");
        File::ensureDirectoryExists($dir);

        // The extension comes from the file's real content, from a short list of images only:
        // a ".html" or ".svg" upload must never be served from the site itself.
        $ext = strtolower((string) $file->guessExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        if (! in_array($ext, ['png', 'jpg', 'webp', 'gif'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['image' => __('الصورة يجب أن تكون PNG أو JPG أو WEBP أو GIF.')]);
        }
        $filename = Str::uuid()->toString() . '.' . $ext;
        $file->move($dir, $filename);
        $path = "images/landing/{$subfolder}/{$filename}";
        // Photos can carry the camera, the date and the place they were taken: re-saved without it.
        \App\Support\LandingImage::stripMetadata($path);
        // A lighter WebP copy is what the page shows; the upload stays as the original.
        \App\Support\LandingImage::makeWebp($path);

        return $path;
    }

    public function deleteOldUploadedFile(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, 'images/landing/uploads/')) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
        \App\Support\LandingImage::deleteWebp($relativePath);
    }

    public static function forgetCache(): void
    {
        PlatformSetting::forgetCache();
        LandingItem::forgetCache();
        Cache::forget(self::CACHE_KEY_PAYLOAD);
    }
}
