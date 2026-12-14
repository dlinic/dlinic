<?php

namespace App\Console\Commands;

use App\Support\LandingImage;
use Illuminate\Console\Command;

/**
 * Makes the WebP copies of the landing page images (the bundled ones and those
 * uploaded from the dashboard before uploads were converted). Safe to run again.
 */
class LandingWebpCommand extends Command
{
    protected $signature = 'landing:webp';

    protected $description = 'Create WebP copies of the landing page PNG/JPG images';

    public function handle(): int
    {
        $files = array_merge(
            glob(public_path('images/landing/**/*.{png,jpg,jpeg,PNG,JPG,JPEG}'), GLOB_BRACE) ?: [],
            glob(public_path('images/landing/*.{png,jpg,jpeg,PNG,JPG,JPEG}'), GLOB_BRACE) ?: [],
            // The brand images the landing page links to.
            array_filter([public_path('images/dlinic/Dlinic_Logo_Transparent.png'), public_path('images/dlinic/Dlinic_Symbol_Transparent.png')], 'is_file'),
        );
        $made = 0;
        foreach (array_unique($files) as $file) {
            $relative = ltrim(str_replace('\\', '/', substr($file, strlen(public_path()))), '/');
            if (LandingImage::makeWebp($relative)) {
                $made++;
            }
        }
        $this->info("WebP copies ready: {$made}");

        return self::SUCCESS;
    }
}
