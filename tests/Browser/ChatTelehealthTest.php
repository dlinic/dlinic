<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\AssertsRtlAndEmptyStates;
use Tests\Browser\Concerns\SeedsDemoClinics;
use Tests\DuskTestCase;

class ChatTelehealthTest extends DuskTestCase
{
    use AssertsRtlAndEmptyStates;
    use SeedsDemoClinics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureDuskFixtures();
    }

    public function test_patient_opens_chat_and_pre_call_check(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsPatient($browser, 1);

            $browser->visit('/mobile/telehealth/chat')
                ->waitFor('#chat-screen-root', 20)
                ->assertPresent('#chat-scroll-container')
                ->assertPresent('#chat-messages-stream')
                ->assertPathIs('/mobile/telehealth/chat');

            $this->assertArabicRtl($browser);

            $browser->visit('/mobile/telehealth/pre-call-check')
                ->waitFor('#pre-call-root', 20)
                ->assertPathBeginsWith('/mobile/telehealth/pre-call-check');

            $this->assertArabicRtl($browser);
        });
    }
}
