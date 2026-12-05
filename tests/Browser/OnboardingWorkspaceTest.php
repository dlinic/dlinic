<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\AssertsRtlAndEmptyStates;
use Tests\DuskTestCase;

class OnboardingWorkspaceTest extends DuskTestCase
{
    use AssertsRtlAndEmptyStates;

    public function test_onboarding_is_arabic_first_launch(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/mobile/onboarding')
                ->waitFor('#onboarding-page-root')
                ->assertPresent('#onboarding-page-root')
                ->assertPathIs('/mobile/onboarding');

            $this->assertArabicRtl($browser);
        });
    }

    public function test_workspace_selector_renders_the_guest_gateway(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/mobile/workspaces')
                ->waitFor('#gateway-welcome-banner-wrapper')
                ->assertPresent('#gateway-unauth-state')
                ->assertPresent('#gateway-doctors-list')
                ->assertPathIs('/mobile/workspaces');

            $this->assertArabicRtl($browser);
        });
    }
}
