<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Services\AppContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The platform's privacy policy and terms open for anyone, in both languages, and follow the admin's text. */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pages_open_for_a_plain_browser_in_both_languages(): void
    {
        $this->get('/privacy-policy')->assertOk()->assertSee('سياسة الخصوصية')->assertSee('مين المسؤول عن بياناتك');
        $this->get('/terms')->assertOk()->assertSee('الشروط والأحكام');
        $this->get('/privacy-policy?lang=en')->assertOk()->assertSee('Who is responsible for your data');
        $this->get('/terms?lang=en')->assertOk()->assertSee('Governing law');
    }

    public function test_the_admin_text_replaces_the_built_in_one(): void
    {
        PlatformSetting::set(AppContentService::storageKey('platform_terms', 'ar'), "## بند خاص\nنص <b>مخصص</b> للمنصة");
        PlatformSetting::forgetCache();

        $this->get('/terms')->assertOk()
            ->assertSee('بند خاص')
            ->assertSee('نص &lt;b&gt;مخصص&lt;/b&gt; للمنصة', false);
    }
}
