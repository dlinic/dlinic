<?php

declare(strict_types=1);

namespace App\Support;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Cache;

final class QrCodeSvgGenerator
{
    public static function generate(string $payload, int $size = 300): string
    {
        $cacheKey = 'qr_svg_v1:'.sha1($payload.':'.$size);

        return Cache::remember($cacheKey, 86400, static function () use ($payload, $size): string {
            $qrCode = new QrCode(
                data: $payload,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Low,
                size: $size,
                margin: 0,
                roundBlockSizeMode: RoundBlockSizeMode::None,
            );

            return (new SvgWriter)->write(
                $qrCode,
                options: [SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true],
            )->getString();
        });
    }
}
