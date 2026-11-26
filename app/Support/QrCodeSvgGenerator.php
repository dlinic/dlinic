<?php

declare(strict_types=1);

namespace App\Support;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

final class QrCodeSvgGenerator
{
    public static function generate(string $payload, int $size = 300): string
    {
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
    }
}
