<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    /**
     * Verify the Dusk stack boots Chrome and the app serves its public surfaces.
     */
    public function test_mobile_app_smoke(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/api/health')
                ->assertPathIs('/api/health')
                ->assertSee('status');

            $browser->visit('/mobile/onboarding')
                ->assertPathIs('/mobile/onboarding')
                ->assertSee('Dlinic');

            $browser->visit('/mobile/login')
                ->waitFor('#login-form')
                ->assertPathIs('/mobile/login')
                ->assertPresent('#login-phone-input')
                ->assertPresent('#login-password-input');
        });
    }
}
