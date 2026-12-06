<?php

declare(strict_types=1);

namespace Tests\Browser\Concerns;

use Laravel\Dusk\Browser;
use PHPUnit\Framework\Assert;

/**
 * Cross-cutting assertions required by the project constitution:
 * Arabic RTL rendering and explicit empty states.
 */
trait AssertsRtlAndEmptyStates
{
    protected function assertArabicRtl(Browser $browser): void
    {
        $direction = $browser->script('return document.documentElement.getAttribute("dir");')[0] ?? null;
        $language = $browser->script('return document.documentElement.getAttribute("lang");')[0] ?? null;

        Assert::assertSame('rtl', $direction, 'The page must render right-to-left for Arabic.');
        Assert::assertStringStartsWith('ar', strtolower((string) $language), 'The page language must be Arabic.');
    }

    protected function assertVisibleEmptyState(Browser $browser, string $selector): void
    {
        $browser->waitFor($selector)->assertVisible($selector);
    }

    protected function assertNoFabricatedNumbers(Browser $browser, string $selector, string $unexpected): void
    {
        $text = $browser->text($selector);
        Assert::assertStringNotContainsString($unexpected, $text, 'Empty or unknown state must not fabricate values.');
    }
}
