<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Specialty;
use Tests\TestCase;

class SlugGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_names_have_distinct_slugs_and_use_english_name_when_available(): void
    {
        $first = Specialty::create(['name' => 'طب الأطفال', 'name_en' => 'Pediatrics']);
        $second = Specialty::create(['name' => 'طب الأطفال', 'name_en' => 'Pediatrics']);
        $package = Package::create(['name' => 'الباقة الأساسية', 'price' => 100, 'billing_cycle' => 'monthly']);

        $this->assertStringStartsWith('pediatrics-', $first->slug);
        $this->assertNotSame($first->slug, $second->slug);
        $this->assertNotSame('', $package->slug);
    }

    public function test_generated_slug_retries_a_database_uniqueness_collision(): void
    {
        Specialty::create(['name' => 'General', 'slug' => 'general-aaaaaaaaaaaaaaaa']);
        Str::createRandomStringsUsingSequence(['AAAAAAAAAAAAAAAA', 'BBBBBBBBBBBBBBBB']);
        try {
            $specialty = Specialty::create(['name' => 'General']);
            $this->assertSame('general-bbbbbbbbbbbbbbbb', $specialty->slug);
        } finally {
            Str::createRandomStringsNormally();
        }
    }
}
