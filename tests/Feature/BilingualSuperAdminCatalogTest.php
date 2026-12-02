<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppVersion;
use App\Models\Clinic;
use App\Models\Feature;
use App\Models\InAppBanner;
use App\Models\Package;
use App\Models\Permission;
use App\Models\PlatformBroadcast;
use App\Models\PushNotificationTemplate;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Models\Branch;
use Tests\TestCase;

class BilingualSuperAdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'broadcasting.default' => 'null',
            'services.fcm.project_id' => null,
            'services.fcm.credentials_file' => null,
            'services.fcm.credentials_json' => null,
            'services.fcm.client_email' => null,
            'services.fcm.private_key' => null,
            'services.fcm.server_key' => null,
        ]);

        Http::fake();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
    }

    public function test_specialty_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.specialties.create'))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.specialties.store'), [
                'name' => 'تخصص الاختبار',
                'name_en' => '   ',
                'description' => 'وصف عربي',
                'description_en' => '  English specialty description  ',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.specialties.index'));

        $specialty = Specialty::where('name', 'تخصص الاختبار')->firstOrFail();
        $this->assertNull($specialty->name_en);
        $this->assertSame('English specialty description', $specialty->description_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.specialties.edit', $specialty))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.specialties.update', $specialty), [
                'name' => 'تخصص محدث',
                'description' => 'وصف محدث',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.specialties.index'));

        $specialty->refresh();
        $this->assertSame('English specialty description', $specialty->description_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.specialties.update', $specialty), [
                'name' => 'تخصص محدث',
                'name_en' => '   ',
                'description' => 'وصف محدث',
                'description_en' => 'Updated English description',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.specialties.index'));

        $specialty->refresh();
        $this->assertNull($specialty->name_en);
        $this->assertSame('Updated English description', $specialty->description_en);
    }

    public function test_feature_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.features.create'))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.features.store'), [
                'name' => 'ميزة الاختبار',
                'name_en' => '  ',
                'key' => 'bilingual-test-feature',
                'description' => 'وصف الميزة',
                'description_en' => 'English feature description',
                'price' => '25',
                'price_type' => 'monthly',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.features.index'));

        $feature = Feature::where('key', 'bilingual-test-feature')->firstOrFail();
        $this->assertNull($feature->name_en);
        $this->assertSame('English feature description', $feature->description_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.features.edit', $feature))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.features.update', $feature), [
                'name' => 'ميزة محدثة',
                'key' => 'bilingual-test-feature',
                'description' => 'وصف محدث',
                'price' => '30',
                'price_type' => 'monthly',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.features.index'));

        $feature->refresh();
        $this->assertSame('English feature description', $feature->description_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.features.update', $feature), [
                'name' => 'ميزة محدثة',
                'name_en' => 'Updated English feature',
                'key' => 'bilingual-test-feature',
                'description' => 'وصف محدث',
                'description_en' => ' ',
                'price' => '30',
                'price_type' => 'monthly',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.features.index'));

        $feature->refresh();
        $this->assertSame('Updated English feature', $feature->name_en);
        $this->assertNull($feature->description_en);
    }

    public function test_package_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $feature = Feature::create([
            'name' => 'ميزة الباقة',
            'key' => 'bilingual-package-feature',
            'price' => 10,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.packages.create'))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.packages.store'), [
                'name' => 'باقة الاختبار',
                'name_en' => '   ',
                'description' => 'وصف الباقة',
                'description_en' => 'English package description',
                'price' => '100',
                'billing_cycle' => 'monthly',
                'features' => [$feature->id],
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package = Package::where('name', 'باقة الاختبار')->firstOrFail();
        $this->assertNull($package->name_en);
        $this->assertSame('English package description', $package->description_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.packages.update', $package), [
                'name' => 'باقة محدثة',
                'description' => 'وصف محدث',
                'price' => '120',
                'billing_cycle' => 'monthly',
                'features' => [$feature->id],
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $this->assertSame('English package description', $package->description_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.packages.update', $package), [
                'name' => 'باقة محدثة',
                'name_en' => 'Updated English package',
                'description' => 'وصف محدث',
                'description_en' => '  ',
                'price' => '120',
                'billing_cycle' => 'monthly',
                'features' => [$feature->id],
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();
        $this->assertSame('Updated English package', $package->name_en);
        $this->assertNull($package->description_en);
    }

    public function test_permission_edit_form_renders_and_english_fields_persist_non_destructively(): void
    {
        $permission = Permission::create([
            'key' => 'bilingual_test_permission',
            'name' => 'صلاحية الاختبار',
            'description' => 'وصف الصلاحية',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.permissions.edit', $permission))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="description_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.permissions.update', $permission), [
                'name' => 'صلاحية محدثة',
                'name_en' => '   ',
                'description' => 'وصف محدث',
                'description_en' => 'English permission description',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.permissions.index'));

        $permission->refresh();
        $this->assertNull($permission->name_en);
        $this->assertSame('English permission description', $permission->description_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.permissions.update', $permission), [
                'name' => 'صلاحية محدثة',
                'description' => 'وصف محدث',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.permissions.index'));

        $permission->refresh();
        $this->assertSame('English permission description', $permission->description_en);
    }

    public function test_clinic_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $specialty = Specialty::create(['name' => 'تخصص العيادة', 'is_active' => true]);
        $package = Package::create([
            'name' => 'باقة العيادة',
            'price' => 100,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.create'))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="doctor_name_en"', false)
            ->assertSee('name="description_en"', false);

        $payload = [
            'doctor_name' => 'د. عربي',
            'doctor_name_en' => '  Dr. English  ',
            'doctor_phone' => '01090000001',
            'doctor_email' => 'bilingual-clinic@example.com',
            'name' => 'عيادة الاختبار',
            'name_en' => '   ',
            'specialty_id' => $specialty->id,
            'description' => 'وصف العيادة',
            'description_en' => 'English clinic description',
            'primary_color' => '#0284c7',
            'secondary_color' => '#0d9488',
            'status' => 'active',
            'package_id' => $package->id,
            'app_type' => 'workspace',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ];

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinics.store'), $payload)
            ->assertRedirect(route('admin.clinics.index'));

        $clinic = Clinic::where('name', 'عيادة الاختبار')->firstOrFail();
        $this->assertNull($clinic->name_en);
        $this->assertSame('Dr. English', $clinic->doctor_name_en);
        $this->assertSame('English clinic description', $clinic->description_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.edit', $clinic))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="doctor_name_en"', false)
            ->assertSee('name="description_en"', false);

        $updatePayload = [
            'doctor_name' => 'د. عربي محدث',
            'doctor_phone' => '01090000001',
            'name' => 'عيادة الاختبار',
            'specialty_id' => $specialty->id,
            'description' => 'وصف محدث',
            'primary_color' => '#0284c7',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ];

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.clinics.update', $clinic), $updatePayload)
            ->assertRedirect(route('admin.clinics.index'));

        $clinic->refresh();
        $this->assertSame('Dr. English', $clinic->doctor_name_en);
        $this->assertSame('English clinic description', $clinic->description_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.clinics.update', $clinic), array_merge($updatePayload, [
                'name_en' => 'Updated English Clinic',
                'doctor_name_en' => '   ',
                'description_en' => 'Updated English clinic description',
            ]))
            ->assertRedirect(route('admin.clinics.index'));

        $clinic->refresh();
        $this->assertSame('Updated English Clinic', $clinic->name_en);
        $this->assertNull($clinic->doctor_name_en);
        $this->assertSame('Updated English clinic description', $clinic->description_en);
    }

    public function test_branch_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $specialty = Specialty::create(['name' => 'تخصص الفرع', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. الفرع',
            'doctor_phone' => '01090000002',
            'name' => 'عيادة الفرع',
            'primary_color' => '#0284c7',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.branches.create'))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="address_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.branches.store'), [
                'clinic_id' => $clinic->id,
                'name' => 'فرع الاختبار',
                'name_en' => '   ',
                'phone' => '0220000000',
                'address' => 'عنوان عربي',
                'address_en' => 'English branch address',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $branch = Branch::withoutGlobalScopes()->where('name', 'فرع الاختبار')->firstOrFail();
        $this->assertNull($branch->name_en);
        $this->assertSame('English branch address', $branch->address_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.branches.edit', $branch))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="address_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.branches.update', $branch), [
                'clinic_id' => $clinic->id,
                'name' => 'فرع محدث',
                'address' => 'عنوان محدث',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $branch->refresh();
        $this->assertSame('English branch address', $branch->address_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.branches.update', $branch), [
                'clinic_id' => $clinic->id,
                'name' => 'فرع محدث',
                'name_en' => 'Updated English Branch',
                'address' => 'عنوان محدث',
                'address_en' => '   ',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $branch->refresh();
        $this->assertSame('Updated English Branch', $branch->name_en);
        $this->assertNull($branch->address_en);
    }

    public function test_banner_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.banners.create'))
            ->assertOk()
            ->assertSee('name="title_en"', false)
            ->assertSee('name="subtitle_en"', false)
            ->assertSee('name="badge_text_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'title' => 'بنر الاختبار',
                'title_en' => '   ',
                'subtitle' => 'وصف البنر',
                'subtitle_en' => 'English banner subtitle',
                'badge_text' => 'شارة',
                'badge_text_en' => 'English badge',
                'link_type' => 'none',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = InAppBanner::where('title', 'بنر الاختبار')->firstOrFail();
        $this->assertNull($banner->title_en);
        $this->assertSame('English banner subtitle', $banner->subtitle_en);
        $this->assertSame('English badge', $banner->badge_text_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.banners.edit', $banner))
            ->assertOk()
            ->assertSee('name="title_en"', false)
            ->assertSee('name="subtitle_en"', false)
            ->assertSee('name="badge_text_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.banners.update', $banner), [
                'title' => 'بنر محدث',
                'link_type' => 'none',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner->refresh();
        $this->assertSame('English banner subtitle', $banner->subtitle_en);
        $this->assertSame('English badge', $banner->badge_text_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.banners.update', $banner), [
                'title' => 'بنر محدث',
                'title_en' => 'Updated English Banner',
                'subtitle_en' => '   ',
                'badge_text_en' => '   ',
                'link_type' => 'none',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner->refresh();
        $this->assertSame('Updated English Banner', $banner->title_en);
        $this->assertNull($banner->subtitle_en);
        $this->assertNull($banner->badge_text_en);
    }

    public function test_push_template_edit_form_renders_and_english_fields_persist_non_destructively(): void
    {
        $template = PushNotificationTemplate::create([
            'trigger_key' => 'bilingual_test_template',
            'name' => 'قالب الاختبار',
            'title_template' => 'عنوان القالب',
            'body_template' => 'نص القالب',
            'target_audience' => 'patient',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.push-templates.edit', $template))
            ->assertOk()
            ->assertSee('name="name_en"', false)
            ->assertSee('name="title_template_en"', false)
            ->assertSee('name="body_template_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.push-templates.update', $template), [
                'name' => 'قالب محدث',
                'name_en' => '   ',
                'title_template' => 'عنوان محدث',
                'title_template_en' => 'English template title',
                'body_template' => 'نص محدث',
                'body_template_en' => 'English template body',
                'target_audience' => 'patient',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.push-templates.index'));

        $template->refresh();
        $this->assertNull($template->name_en);
        $this->assertSame('English template title', $template->title_template_en);
        $this->assertSame('English template body', $template->body_template_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.push-templates.update', $template), [
                'name' => 'قالب محدث',
                'title_template' => 'عنوان محدث',
                'body_template' => 'نص محدث',
                'target_audience' => 'patient',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.push-templates.index'));

        $template->refresh();
        $this->assertSame('English template title', $template->title_template_en);
        $this->assertSame('English template body', $template->body_template_en);
    }

    public function test_broadcast_create_form_renders_and_english_fields_persist(): void
    {
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.platform-broadcasts.create'))
            ->assertOk()
            ->assertSee('name="title_en"', false)
            ->assertSee('name="message_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.platform-broadcasts.store'), [
                'title' => 'إشعار الاختبار',
                'title_en' => '   ',
                'message' => 'نص الإشعار',
                'message_en' => 'English broadcast message',
                'target_audience' => 'all',
                'platform' => 'all',
            ])
            ->assertRedirect(route('admin.platform-broadcasts.index'));

        $broadcast = PlatformBroadcast::where('title', 'إشعار الاختبار')->firstOrFail();
        $this->assertNull($broadcast->title_en);
        $this->assertSame('English broadcast message', $broadcast->message_en);
    }

    public function test_app_version_forms_render_and_english_fields_persist_non_destructively(): void
    {
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.app-versions.create'))
            ->assertOk()
            ->assertSee('name="update_title_en"', false)
            ->assertSee('name="update_message_en"', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.app-versions.store'), [
                'platform' => 'android',
                'app_type' => 'patient',
                'min_supported_version' => '1.0.0',
                'latest_version' => '1.1.0',
                'update_title' => 'تحديث مطلوب',
                'update_title_en' => '   ',
                'update_message' => 'يرجى التحديث',
                'update_message_en' => 'English update message',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.app-versions.index'));

        $version = AppVersion::where('latest_version', '1.1.0')->firstOrFail();
        $this->assertNull($version->update_title_en);
        $this->assertSame('English update message', $version->update_message_en);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.app-versions.edit', $version))
            ->assertOk()
            ->assertSee('name="update_title_en"', false)
            ->assertSee('name="update_message_en"', false);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.app-versions.update', $version), [
                'platform' => 'android',
                'app_type' => 'patient',
                'min_supported_version' => '1.0.0',
                'latest_version' => '1.2.0',
                'update_title' => 'تحديث محدث',
                'update_message' => 'يرجى التحديث',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.app-versions.index'));

        $version->refresh();
        $this->assertSame('English update message', $version->update_message_en);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.app-versions.update', $version), [
                'platform' => 'android',
                'app_type' => 'patient',
                'min_supported_version' => '1.0.0',
                'latest_version' => '1.2.0',
                'update_title' => 'تحديث محدث',
                'update_title_en' => 'Updated English title',
                'update_message' => 'يرجى التحديث',
                'update_message_en' => '   ',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.app-versions.index'));

        $version->refresh();
        $this->assertSame('Updated English title', $version->update_title_en);
        $this->assertNull($version->update_message_en);
    }
}
