<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\QrCodeSvgGenerator;
use PHPUnit\Framework\TestCase;

class QrCodeSvgGeneratorTest extends TestCase
{
    public function test_it_generates_a_valid_svg_for_the_exact_payload_and_requested_size(): void
    {
        $payload = 'myclinicapp://join-workspace?token=unit-test-token';

        $svg = QrCodeSvgGenerator::generate($payload, 250);

        $document = simplexml_load_string($svg);

        self::assertNotFalse($document);
        self::assertSame('svg', $document->getName());
        self::assertSame('250px', (string) $document['width']);
        self::assertSame('250px', (string) $document['height']);
        self::assertStringNotContainsString($payload, $svg);
    }
}
