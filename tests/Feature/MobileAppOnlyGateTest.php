<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class MobileAppOnlyGateTest extends TestCase
{
    public function test_public_browser_sees_app_only_page_at_root(): void
    {
        $this->app['env'] = 'production';

        $this->get('/')
            ->assertOk()
            ->assertSee('متاح من خلال التطبيق');
    }

    public function test_public_browser_cannot_open_mobile_screens(): void
    {
        $this->app['env'] = 'production';

        $this->get('/mobile/preferences')->assertNotFound();
    }

    public function test_native_app_can_open_mobile_screens(): void
    {
        $this->app['env'] = 'production';

        $this->withHeader('X-Native-App', '1')
            ->get('/mobile/preferences')
            ->assertOk();
    }
}
