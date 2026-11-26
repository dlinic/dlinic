<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class DlinicUiKitTest extends TestCase
{
    public function test_legacy_dlinic_ui_kit_redirects_to_mobile_onboarding(): void
    {
        $response = $this->get('/dlinic/ui-kit');

        $response->assertRedirect(route('mobile.onboarding'));
        $response->assertDontSee('مكتبة المكونات الموحدة');
    }

    public function test_legacy_dlinic_home_does_not_expose_ui_kit_preview(): void
    {
        $response = $this->get('/dlinic/home');

        $response->assertRedirect(route('mobile.onboarding'));
        $response->assertDontSee('/dlinic/ui-kit');
    }
}
