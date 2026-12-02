<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MediaCompressionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_compresses_large_raster_images_to_webp_and_respects_profiles(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP extension is not enabled.');
        }

        // Create a realistic large JPEG photo (> 2200px) so resizing + WebP compression triggers.
        $img = imagecreatetruecolor(2400, 1800);
        for ($i = 0; $i < 400; $i++) {
            $color = imagecolorallocate($img, ($i * 37) % 255, ($i * 73) % 255, ($i * 19) % 255);
            imagefilledrectangle($img, ($i * 11) % 2400, ($i * 7) % 1800, (($i * 11) % 2400) + 120, (($i * 7) % 1800) + 120, $color);
        }
        ob_start();
        imagejpeg($img, null, 95);
        $rawImage = (string) ob_get_clean();
        unset($img);

        $compression = app(MediaCompressionService::class);

        $standard = $compression->processBytes($rawImage, 'clinic_photo.jpg', 'jpg', 'image/jpeg', 'standard');
        $this->assertTrue($standard['compressed']);
        $this->assertSame('webp', $standard['extension']);
        $this->assertSame('image/webp', $standard['mime_type']);
        $this->assertSame('clinic_photo.webp', $standard['file_name']);
        $this->assertLessThan($standard['original_size'], $standard['stored_size']);

        $stdInfo = getimagesizefromstring($standard['bytes']);
        $this->assertLessThanOrEqual(1600, $stdInfo[0]);

        $avatar = $compression->processBytes($rawImage, 'logo.jpg', 'jpg', 'image/jpeg', 'avatar');
        $avatarInfo = getimagesizefromstring($avatar['bytes']);
        $this->assertLessThanOrEqual(512, $avatarInfo[0]);

        $medical = $compression->processBytes($rawImage, 'rx.jpg', 'jpg', 'image/jpeg', 'medical');
        $medInfo = getimagesizefromstring($medical['bytes']);
        $this->assertLessThanOrEqual(2200, $medInfo[0]);
        $this->assertGreaterThan(1600, $medInfo[0]);
    }

    public function test_it_leaves_pdfs_and_non_image_files_untouched(): void
    {
        $compression = app(MediaCompressionService::class);
        $pdf = UploadedFile::fake()->create('lab_report.pdf', 120, 'application/pdf');

        $result = $compression->processUploadedFile($pdf, 'medical');
        $this->assertFalse($result['compressed']);
        $this->assertSame('pdf', $result['extension']);
        $this->assertSame('lab_report.pdf', $result['file_name']);
    }

    public function test_it_enforces_super_admin_video_and_pdf_size_limits(): void
    {
        $config = app(StorageConfigService::class);
        $config->updateSettings([
            'media_video_max_mb' => '5',
            'media_pdf_max_mb' => '2',
        ]);

        $compression = app(MediaCompressionService::class);

        $videoTooBig = $compression->validateSizeLimits(6 * 1024 * 1024, 'video/mp4', 'mp4');
        $this->assertFalse($videoTooBig['valid']);

        $videoOk = $compression->validateSizeLimits(4 * 1024 * 1024, 'video/mp4', 'mp4');
        $this->assertTrue($videoOk['valid']);

        $pdfTooBig = $compression->validateSizeLimits(3 * 1024 * 1024, 'application/pdf', 'pdf');
        $this->assertFalse($pdfTooBig['valid']);
    }
}
