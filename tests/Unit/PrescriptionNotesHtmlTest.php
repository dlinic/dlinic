<?php

namespace Tests\Unit;

use App\Support\PrescriptionNotesHtml;
use Tests\TestCase;

class PrescriptionNotesHtmlTest extends TestCase
{
    public function test_mixed_text_parts_are_isolated(): void
    {
        $html = PrescriptionNotesHtml::render(
            "1. Doxycycline (1 capsule) - Once daily لمدة 30 days [After breakfast]\n\nملاحظات الطبيب: Take with water."
        );

        $this->assertStringContainsString('لمدة <bdi>30 days</bdi> <bdi>[After breakfast]</bdi>', $html);
        $this->assertStringContainsString('ملاحظات الطبيب: <bdi>Take with water.</bdi>', $html);
    }

    public function test_text_is_still_escaped(): void
    {
        $html = PrescriptionNotesHtml::render('1. <script>x</script> لمدة <b>5</b>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_empty_text(): void
    {
        $this->assertSame('', PrescriptionNotesHtml::render(null));
    }
}
