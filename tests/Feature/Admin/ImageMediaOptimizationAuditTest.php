<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff;
use App\Models\InAppBanner;
use App\Models\MediaStorageEntry;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\FileService;
use App\Services\FileUploadService;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Notification\Services\InAppBannerService;
use Tests\TestCase;

class ImageMediaOptimizationAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        StorageConfigService::resetInMemoryCache();

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
        ]);

        $this->specialty = Specialty::create([
            'name' => 'الباطنة',
            'code' => 'INT_MED',
            'is_active' => true,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    protected function tearDown(): void
    {
        StorageConfigService::resetInMemoryCache();
        parent::tearDown();
    }

    /**
     * Build a real JPEG binary with embedded APP1 Exif (Orientation=6 + GPS tag) and APP1 XMP metadata.
     */
    private function makeJpegWithExifGpsAndXmp(int $width = 40, int $height = 30): string
    {
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 20, 120, 210);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $bg);
        ob_start();
        imagejpeg($img, null, 75);
        $jpeg = (string) ob_get_clean();
        unset($img);

        // Build minimal little-endian TIFF with IFD0 (Orientation=6, GPSIFDPointer) + GPS IFD (GPSLatitudeRef='N')
        $ifd0Start = 8;
        $ifd0Size = 2 + (2 * 12) + 4; // 30 bytes
        $gpsIfdOffset = $ifd0Start + $ifd0Size; // 38
        $tiff = 'II'
            . pack('v', 42)
            . pack('V', $ifd0Start)
            // IFD0 count = 2
            . pack('v', 2)
            // Tag 0x0112 (Orientation), SHORT(3), count=1, value=6
            . pack('vvVV', 0x0112, 3, 1, 6)
            // Tag 0x8825 (GPS IFD Pointer), LONG(4), count=1, offset=$gpsIfdOffset
            . pack('vvVV', 0x8825, 4, 1, $gpsIfdOffset)
            // Next IFD = 0
            . pack('V', 0)
            // GPS IFD count = 1
            . pack('v', 1)
            // Tag 0x0001 (GPSLatitudeRef), ASCII(2), count=2, value="N\0"
            . pack('vvV', 0x0001, 2, 2) . "N\0\0\0"
            // Next IFD = 0
            . pack('V', 0);

        $exifPayload = "Exif\0\0" . $tiff;
        $exifSegment = "\xFF\xE1" . pack('n', strlen($exifPayload) + 2) . $exifPayload;

        $xmpPayload = "http://ns.adobe.com/xap/1.0/\0<x:xmpmeta>SENSITIVE_GPS_XMP</x:xmpmeta>";
        $xmpSegment = "\xFF\xE1" . pack('n', strlen($xmpPayload) + 2) . $xmpPayload;

        return substr($jpeg, 0, 2) . $exifSegment . $xmpSegment . substr($jpeg, 2);
    }

    private function makeSolidPng(int $width, int $height): string
    {
        $img = imagecreatetruecolor($width, $height);
        imagesavealpha($img, true);
        $alpha = imagecolorallocatealpha($img, 16, 185, 129, 30);
        imagefill($img, 0, 0, $alpha);
        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();
        unset($img);

        return $png;
    }

    private function createClinic(array $overrides = []): Clinic
    {
        return Clinic::create(array_merge([
            'user_id' => $this->admin->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. طارق محمود',
            'doctor_phone' => '010'.random_int(10000000, 99999999),
            'primary_color' => '#0875D1',
            'secondary_color' => '#0D9488',
            'specialty_id' => $this->specialty->id,
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ], $overrides));
    }

    public function test_exif_gps_and_xmp_are_always_stripped_even_for_small_or_uncompressed_images(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        $rawWithExif = $this->makeJpegWithExifGpsAndXmp(40, 30);
        $this->assertStringContainsString("Exif\0\0", $rawWithExif);
        $this->assertStringContainsString('SENSITIVE_GPS_XMP', $rawWithExif);

        $compression = app(MediaCompressionService::class);

        // 1. Standard profile (even on a small image where WebP might not save much or might be >= original)
        $standard = $compression->processBytes($rawWithExif, 'small_photo.jpg', 'jpg', 'image/jpeg', 'standard');
        $this->assertStringNotContainsString("Exif\0\0", $standard['bytes']);
        $this->assertStringNotContainsString('SENSITIVE_GPS_XMP', $standard['bytes']);
        if (function_exists('exif_read_data')) {
            $stream = fopen('php://memory', 'rb+');
            fwrite($stream, $standard['bytes']);
            rewind($stream);
            $exif = @exif_read_data($stream);
            fclose($stream);
            $this->assertFalse(is_array($exif) && isset($exif['GPSLatitudeRef']));
        }
        // Orientation=6 rotates 40x30 to 30x40 before stripping EXIF
        $info = getimagesizefromstring($standard['bytes']);
        $this->assertSame(30, $info[0]);
        $this->assertSame(40, $info[1]);

        // 2. Store asset profile (preserves JPEG format & dimensions, still strips EXIF/GPS/XMP)
        $store = $compression->processBytes($rawWithExif, 'store_splash.jpg', 'jpg', 'image/jpeg', 'store_asset');
        $this->assertSame('jpg', $store['extension']);
        $this->assertStringNotContainsString("Exif\0\0", $store['bytes']);
        $this->assertStringNotContainsString('SENSITIVE_GPS_XMP', $store['bytes']);

        // 3. Even when global WebP compression is disabled, EXIF/GPS/XMP is still stripped
        app(StorageConfigService::class)->updateSettings(['media_compress_images' => '0']);
        $disabled = $compression->processBytes($rawWithExif, 'disabled.jpg', 'jpg', 'image/jpeg', 'standard');
        $this->assertSame('jpg', $disabled['extension']);
        $this->assertStringNotContainsString("Exif\0\0", $disabled['bytes']);
        $this->assertStringNotContainsString('SENSITIVE_GPS_XMP', $disabled['bytes']);
    }

    public function test_clinic_app_store_assets_preserve_png_format_and_2732_dimensions_and_generate_thumbnails(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        $clinic = $this->createClinic();
        $iconPng = $this->makeSolidPng(1024, 1024);
        $splashPng = $this->makeSolidPng(2732, 2732);

        $iconFile = UploadedFile::fake()->createWithContent('icon.png', $iconPng);
        $splashFile = UploadedFile::fake()->createWithContent('splash.png', $splashPng);

        $service = app(ClinicAppService::class);
        $app = $service->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق النور الطبي',
            'android_package_name' => 'com.myclinic.alnoor',
            'ios_bundle_id' => 'com.myclinic.alnoor.ios',
            'primary_color' => '#0875D1',
            'secondary_color' => '#0D9488',
            'version' => '1.0.0',
            'store_description' => 'وصف التطبيق',
        ], $iconFile, $splashFile);

        $this->assertStringEndsWith('.png', (string) $app->icon);
        $this->assertStringEndsWith('.png', (string) $app->splash_screen);
        Storage::disk('public')->assertExists($app->icon);
        Storage::disk('public')->assertExists($app->splash_screen);

        $savedIconInfo = getimagesizefromstring(Storage::disk('public')->get($app->icon));
        $savedSplashInfo = getimagesizefromstring(Storage::disk('public')->get($app->splash_screen));
        $this->assertSame([1024, 1024], [$savedIconInfo[0], $savedIconInfo[1]]);
        $this->assertSame([2732, 2732], [$savedSplashInfo[0], $savedSplashInfo[1]]);

        // Thumbnails must exist as small WebPs
        $iconThumb = MediaCompressionService::thumbnailPathFor($app->icon);
        $splashThumb = MediaCompressionService::thumbnailPathFor($app->splash_screen);
        $this->assertNotNull($iconThumb);
        $this->assertNotNull($splashThumb);
        Storage::disk('public')->assertExists($iconThumb);
        Storage::disk('public')->assertExists($splashThumb);

        $iconThumbInfo = getimagesizefromstring(Storage::disk('public')->get($iconThumb));
        $this->assertLessThanOrEqual(160, max($iconThumbInfo[0], $iconThumbInfo[1]));

        $this->assertStringContainsString('/thumbs/', (string) $app->icon_thumbnail_url);
        $this->assertStringContainsString('/thumbs/', (string) $app->splash_thumbnail_url);
    }

    public function test_clinic_app_request_rejects_webp_icons_and_banner_request_rejects_gif_bmp_and_tiny_images(): void
    {
        $clinic = $this->createClinic();

        // WebP icon must be rejected (Apple App Store rejects WebP icons)
        $webpImg = imagecreatetruecolor(1024, 1024);
        ob_start();
        imagewebp($webpImg, null, 80);
        $webpBytes = (string) ob_get_clean();
        unset($webpImg);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.store'), [
                'clinic_id' => $clinic->id,
                'app_name' => 'تطبيق ويب بي',
                'android_package_name' => 'com.myclinic.webp',
                'ios_bundle_id' => 'com.myclinic.webp.ios',
                'version' => '1.0.0',
                'primary_color' => '#0875D1',
                'store_description' => 'وصف',
                'icon' => UploadedFile::fake()->createWithContent('icon.webp', $webpBytes),
                'splash_screen' => UploadedFile::fake()->createWithContent('splash.png', $this->makeSolidPng(100, 100)),
            ])
            ->assertSessionHasErrors(['icon']);

        // Banner rejects GIF
        $gifImg = imagecreatetruecolor(800, 400);
        ob_start();
        imagegif($gifImg);
        $gifBytes = (string) ob_get_clean();
        unset($gifImg);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'title' => 'بنر GIF',
                'link_type' => 'none',
                'is_active' => '1',
                'image' => UploadedFile::fake()->createWithContent('anim.gif', $gifBytes),
            ])
            ->assertSessionHasErrors(['image']);

        // Banner rejects BMP
        $bmpImg = imagecreatetruecolor(800, 400);
        ob_start();
        imagebmp($bmpImg);
        $bmpBytes = (string) ob_get_clean();
        unset($bmpImg);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'title' => 'بنر BMP',
                'link_type' => 'none',
                'is_active' => '1',
                'image' => UploadedFile::fake()->createWithContent('raw.bmp', $bmpBytes),
            ])
            ->assertSessionHasErrors(['image']);

        // Banner rejects tiny dimensions (< 200x100)
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'title' => 'بنر صغير',
                'link_type' => 'none',
                'is_active' => '1',
                'image' => UploadedFile::fake()->createWithContent('tiny.png', $this->makeSolidPng(50, 50)),
            ])
            ->assertSessionHasErrors(['image']);

        // Banner accepts valid 800x400 PNG and creates thumbnail
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'title' => 'بنر سليم',
                'link_type' => 'none',
                'is_active' => '1',
                'image' => UploadedFile::fake()->createWithContent('banner.png', $this->makeSolidPng(800, 400)),
            ])
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHasNoErrors();

        $banner = InAppBanner::where('title', 'بنر سليم')->firstOrFail();
        Storage::disk('public')->assertExists($banner->image_path);
        $bannerThumb = MediaCompressionService::thumbnailPathFor($banner->image_path);
        $this->assertNotNull($bannerThumb);
        Storage::disk('public')->assertExists($bannerThumb);
    }

    public function test_banner_and_clinic_app_updates_preserve_old_files_on_db_failure_and_delete_them_after_commit(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        // 1. InAppBannerService safe update & rollback cleanup
        $bannerService = app(InAppBannerService::class);
        $banner = $bannerService->store([
            'title' => 'بنر أصلي',
            'link_type' => 'none',
        ], UploadedFile::fake()->createWithContent('orig.png', $this->makeSolidPng(800, 400)), true);

        $originalPath = $banner->image_path;
        $originalThumb = MediaCompressionService::thumbnailPathFor($originalPath);
        Storage::disk('public')->assertExists($originalPath);
        Storage::disk('public')->assertExists($originalThumb);

        // Simulate DB failure during update via model saving event on the service's model class
        \Modules\Notification\Models\InAppBanner::saving(function () {
            throw new \RuntimeException('Simulated DB constraint failure');
        });

        try {
            $bannerService->update(
                $banner,
                ['title' => 'بنر محدث', 'link_type' => 'none'],
                UploadedFile::fake()->createWithContent('new.png', $this->makeSolidPng(800, 400)),
                true
            );
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated DB constraint failure', $e->getMessage());
        } finally {
            \Modules\Notification\Models\InAppBanner::flushEventListeners();
        }

        // Old banner file & thumbnail MUST remain intact; no orphan files left in banners/
        Storage::disk('public')->assertExists($originalPath);
        Storage::disk('public')->assertExists($originalThumb);
        $this->assertCount(1, Storage::disk('public')->files('banners'));

        // Now perform a successful update: old file & thumb must be removed, new file & thumb kept
        $bannerService->update(
            $banner->fresh(),
            ['title' => 'بنر محدث ناجح', 'link_type' => 'none'],
            UploadedFile::fake()->createWithContent('new2.png', $this->makeSolidPng(800, 400)),
            true
        );

        $banner->refresh();
        $this->assertNotSame($originalPath, $banner->image_path);
        Storage::disk('public')->assertMissing($originalPath);
        Storage::disk('public')->assertMissing($originalThumb);
        Storage::disk('public')->assertExists($banner->image_path);
        Storage::disk('public')->assertExists(MediaCompressionService::thumbnailPathFor($banner->image_path));

        // 2. ClinicAppService safe update & rollback cleanup
        $clinic = $this->createClinic();
        $clinicAppService = app(ClinicAppService::class);
        $app = $clinicAppService->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق عيادة الاختبار',
            'android_package_name' => 'com.myclinic.safeupdate',
            'ios_bundle_id' => 'com.myclinic.safeupdate.ios',
            'primary_color' => '#0875D1',
            'version' => '1.0.0',
            'store_description' => 'وصف',
        ], UploadedFile::fake()->createWithContent('icon1.png', $this->makeSolidPng(512, 512)));

        $oldIcon = $app->icon;
        $oldIconThumb = MediaCompressionService::thumbnailPathFor($oldIcon);
        Storage::disk('public')->assertExists($oldIcon);
        Storage::disk('public')->assertExists($oldIconThumb);

        \Modules\Clinic\Models\ClinicApp::saving(function () {
            throw new \RuntimeException('Simulated tenant DB failure');
        });

        try {
            $clinicAppService->storeOrUpdate([
                'clinic_id' => $clinic->id,
                'app_name' => 'تطبيق عيادة الاختبار',
                'android_package_name' => 'com.myclinic.safeupdate',
                'ios_bundle_id' => 'com.myclinic.safeupdate.ios',
                'primary_color' => '#0875D1',
                'version' => '1.0.1',
                'store_description' => 'وصف',
            ], UploadedFile::fake()->createWithContent('icon2.png', $this->makeSolidPng(512, 512)));
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated tenant DB failure', $e->getMessage());
        } finally {
            \Modules\Clinic\Models\ClinicApp::flushEventListeners();
        }

        Storage::disk('public')->assertExists($oldIcon);
        Storage::disk('public')->assertExists($oldIconThumb);
        $this->assertCount(1, Storage::disk('public')->files('dlinic/clinics/apps/icons'));
    }

    public function test_r2_urls_resolve_for_clinic_apps_clinics_banners_and_build_config_json(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        Storage::fake('r2_public');
        app(StorageConfigService::class)->updateSettings([
            'media_r2_enabled' => '1',
            'media_r2_account_id' => 'acc_test1234',
            'media_r2_access_key_id' => 'key_test1234',
            'media_r2_secret_access_key' => 'secret_test1234',
            'media_r2_public_bucket' => 'dlinic-pub',
            'media_r2_public_url' => 'https://cdn.dlinic.test',
        ]);

        $clinic = $this->createClinic();
        $clinicAppService = app(ClinicAppService::class);

        $app = $clinicAppService->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق R2',
            'android_package_name' => 'com.myclinic.r2app',
            'ios_bundle_id' => 'com.myclinic.r2app.ios',
            'primary_color' => '#0875D1',
            'version' => '1.0.0',
            'store_description' => 'وصف',
        ], UploadedFile::fake()->createWithContent('icon.png', $this->makeSolidPng(512, 512)), UploadedFile::fake()->createWithContent('splash.png', $this->makeSolidPng(1024, 1024)));

        Storage::disk('r2_public')->assertExists($app->icon);
        Storage::disk('r2_public')->assertExists($app->splash_screen);
        Storage::disk('r2_public')->assertExists(MediaCompressionService::thumbnailPathFor($app->icon));

        $this->assertStringStartsWith('https://cdn.dlinic.test/', (string) $app->icon_url);
        $this->assertStringStartsWith('https://cdn.dlinic.test/', (string) $app->splash_url);
        $this->assertStringStartsWith('https://cdn.dlinic.test/', (string) $app->icon_thumbnail_url);

        // Verify buildConfigJsonPayload uses R2 CDN URLs rather than local asset('storage/...')
        config(['clinicapps.simulate_build' => true]);
        $builtApp = $clinicAppService->triggerBuild($app, 'both');
        $payload = $builtApp->build_artifacts['config_payload'] ?? [];
        $this->assertStringStartsWith('https://cdn.dlinic.test/', (string) ($payload['icon_url'] ?? ''));
        $this->assertStringStartsWith('https://cdn.dlinic.test/', (string) ($payload['splash_url'] ?? ''));

        // Verify admin views render the R2 thumbnail URLs
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.index'))
            ->assertOk()
            ->assertSee($app->icon_thumbnail_url, false);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $clinic->id]))
            ->assertOk()
            ->assertSee($app->icon_thumbnail_url, false);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.edit', ['clinic_app' => $app, 'clinic_id' => $clinic->id]))
            ->assertOk()
            ->assertSee($app->icon_thumbnail_url, false)
            ->assertSee($app->splash_thumbnail_url, false);
    }

    public function test_all_15_super_admin_img_tags_have_webp_thumbnails_dimensions_lazy_and_alt(): void
    {
        // Brand WebP assets exist and are dramatically smaller than legacy PNGs
        $symbolWebp = public_path('images/dlinic/Dlinic_Symbol_Transparent.webp');
        $logoWebp = public_path('images/dlinic/Dlinic_Logo_Transparent.webp');
        $this->assertFileExists($symbolWebp);
        $this->assertFileExists($logoWebp);
        $this->assertLessThan(5 * 1024, filesize($symbolWebp));
        $this->assertLessThan(20 * 1024, filesize($logoWebp));
        $symbolInfo = getimagesize($symbolWebp);
        $this->assertSame([64, 64], [$symbolInfo[0], $symbolInfo[1]]);

        // 1. Login & 2FA pages use WebP logo + width/height + fetchpriority="high"
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Dlinic_Logo_Transparent.webp', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('width="108" height="90"', false)
            ->assertDontSee('Dlinic_Logo_Transparent.png', false);

        $twoFaHtml = view('admin.auth.two_factor_challenge', ['email' => 'admin@dlinic.com'])->render();
        $this->assertStringContainsString('Dlinic_Logo_Transparent.webp', $twoFaHtml);
        $this->assertStringContainsString('fetchpriority="high"', $twoFaHtml);
        $this->assertStringContainsString('width="108" height="90"', $twoFaHtml);

        // Prepare clinic with logo, app with icon & splash, banner with image, and KYC doctor
        $logoPath = app(FileUploadService::class)->upload(
            UploadedFile::fake()->createWithContent('logo.png', $this->makeSolidPng(300, 300)),
            'clinics/logos',
            'public',
            'avatar',
            'clinic_photo',
            null,
            96
        );
        $clinic = $this->createClinic(['logo' => $logoPath]);

        $app = app(ClinicAppService::class)->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => 'عيادة الأداء',
            'android_package_name' => 'com.myclinic.perf',
            'ios_bundle_id' => 'com.myclinic.perf.ios',
            'primary_color' => '#0875D1',
            'version' => '1.0.0',
            'store_description' => 'وصف',
        ], UploadedFile::fake()->createWithContent('icon.png', $this->makeSolidPng(512, 512)), UploadedFile::fake()->createWithContent('splash.png', $this->makeSolidPng(1024, 1024)));

        $banner = app(InAppBannerService::class)->store([
            'clinic_id' => $clinic->id,
            'title' => 'بنر الأداء',
            'link_type' => 'none',
        ], UploadedFile::fake()->createWithContent('banner.png', $this->makeSolidPng(800, 400)), true);

        $role = Role::create([
            'clinic_id' => $clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
        ]);

        $doctor = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. أحمد سامي',
            'phone' => '01099887766',
            'password' => 'Secret123!',
            'kyc_status' => 'pending',
            'syndicate_card_path' => 'kyc/syndicate/card.png',
            'medical_license_path' => 'kyc/licenses/lic.png',
            'facility_license_path' => 'kyc/facilities/fac.png',
        ]);

        // 2. Admin header symbol + Clinics index & edit
        $clinicsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.clinics.index'));
        $clinicsIndex->assertOk()
            ->assertSee('Dlinic_Symbol_Transparent.webp', false)
            ->assertSee('width="32" height="32" fetchpriority="high"', false)
            ->assertSee($clinic->logo_thumbnail_url, false)
            ->assertSee('alt="'.$clinic->name.'"', false)
            ->assertSee('loading="lazy" decoding="async"', false)
            ->assertDontSee('alt="Logo"', false);

        $this->actingAs($this->admin, 'web')->get(route('admin.clinics.edit', $clinic))
            ->assertOk()
            ->assertSee($clinic->logo_thumbnail_url, false)
            ->assertSee('alt="'.$clinic->name.'" width="45" height="45" loading="lazy" decoding="async"', false);

        // 3. Banners index & edit
        $this->actingAs($this->admin, 'web')->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee($banner->image_thumbnail_url, false)
            ->assertSee('width="120" height="50" loading="lazy" decoding="async"', false);

        $this->actingAs($this->admin, 'web')->get(route('admin.banners.edit', $banner))
            ->assertOk()
            ->assertSee($banner->image_thumbnail_url, false)
            ->assertSee('width="144" height="60" loading="lazy" decoding="async"', false);

        // 4. Clinic Apps index, show & edit
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.index'))
            ->assertOk()
            ->assertSee($app->icon_thumbnail_url, false)
            ->assertSee('width="48" height="48" loading="lazy" decoding="async"', false);

        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $clinic->id]))
            ->assertOk()
            ->assertSee($app->icon_thumbnail_url, false)
            ->assertSee('alt="'.$app->app_name.'" width="80" height="80" loading="lazy" decoding="async"', false);

        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.edit', ['clinic_app' => $app, 'clinic_id' => $clinic->id]))
            ->assertOk()
            ->assertSee($app->icon_thumbnail_url, false)
            ->assertSee($app->splash_thumbnail_url, false)
            ->assertSee('width="60" height="60" loading="lazy" decoding="async"', false);

        // 5. Doctor KYC show (avatar + 3 documents with fixed 220px containers and lazy/async)
        $kycShow = $this->actingAs($this->admin, 'web')
            ->get(route('admin.doctor-kyc.show', ['doctor' => $doctor->id, 'clinic_id' => $clinic->id]));
        $kycShow->assertOk()
            ->assertSee('width="90" height="90" loading="lazy" decoding="async"', false)
            ->assertSee('style="height: 220px;"', false)
            ->assertSee('width="320" height="220" loading="lazy" decoding="async"', false);
    }
}
