<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Database\Seeders\ClinicPoliciesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Modules\Clinic\Models\ClinicPolicy;
use Tests\TestCase;

class ClinicPoliciesAndInfoScreensTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;
    protected Clinic $clinic2;
    protected ClinicStaff $doctor1;
    protected ClinicStaff $authorizedStaff1;
    protected ClinicStaff $unauthorizedStaff1;
    protected Patient $patient1;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب الباطنة',
            'is_active' => true,
        ]);

        $this->clinic1 = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الشفاء التخصصية',
            'doctor_name'   => 'د. كريم منصور',
            'doctor_phone'  => '01011112222',
            'doctor_email'  => 'dr.karim@shifa.test',
            'description'   => 'وصف تعريفي لعيادة الشفاء التخصصية.',
            'primary_color' => '#0284c7',
            'slug'          => 'shifa-clinic',
            'status'        => 'active',
        ]);

        Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'فرع الدقي',
            'address'   => 'شارع التحرير - الدقي - الجيزة',
            'phone'     => '01011112222',
            'status'    => 'active',
        ]);

        $this->clinic2 = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل الطبية',
            'doctor_name'   => 'د. سلمى فؤاد',
            'doctor_phone'  => '01033334444',
            'doctor_email'  => 'dr.salma@amal.test',
            'primary_color' => '#0d9488',
            'slug'          => 'amal-clinic',
            'status'        => 'active',
        ]);

        $policyPerm = Permission::firstOrCreate(
            ['key' => 'manage_terms_and_policies'],
            [
                'name'        => 'إدارة الشروط والأحكام وسياسة الخصوصية',
                'description' => 'تعديل وصياغة السياسات وصفحات التواصل بالعيادة.',
                'is_active'   => true,
            ]
        );

        $doctorRole = Role::create(['clinic_id' => $this->clinic1->id, 'name' => 'طبيب', 'is_default' => true]);
        $this->doctor1 = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $doctorRole->id,
            'staff_type' => 'doctor',
            'name'       => 'د. كريم منصور',
            'phone'      => '01011112222',
            'kyc_status' => 'approved',
            'password'   => bcrypt('123456789'),
            'is_active'  => true,
        ]);

        $managerRole = Role::create(['clinic_id' => $this->clinic1->id, 'name' => 'مدير إداري', 'is_default' => false]);
        $managerRole->permissions()->attach($policyPerm->id);
        $this->authorizedStaff1 = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $managerRole->id,
            'staff_type' => 'secretary',
            'name'       => 'منى سامي',
            'phone'      => '01055556666',
            'password'   => bcrypt('123456789'),
            'is_active'  => true,
        ]);

        $basicRole = Role::create(['clinic_id' => $this->clinic1->id, 'name' => 'استقبال محدود', 'is_default' => false]);
        $this->unauthorizedStaff1 = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $basicRole->id,
            'staff_type' => 'secretary',
            'name'       => 'موظف بدون صلاحية',
            'phone'      => '01077778888',
            'password'   => bcrypt('123456789'),
            'is_active'  => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'أحمد حسن',
            'phone'     => '01099990000',
            'status'    => 'active',
        ]);
    }

    public function test_seeder_creates_single_record_per_type_per_clinic_and_preserves_edits(): void
    {
        $this->seed(ClinicPoliciesSeeder::class);

        foreach ([$this->clinic1, $this->clinic2] as $clinic) {
            foreach (ClinicPolicy::ALL_TYPES as $type) {
                $this->assertSame(
                    1,
                    ClinicPolicy::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->where('type', $type)
                        ->count()
                );
            }
        }

        // Customize one record and rerun seeder: must not overwrite doctor edits or duplicate rows
        $terms = ClinicPolicy::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic1->id)
            ->where('type', ClinicPolicy::TYPE_TERMS)
            ->firstOrFail();
        $terms->update(['content' => 'نص مخصص من الطبيب يجب ألا يتغير']);

        $this->seed(ClinicPoliciesSeeder::class);

        $this->assertSame(
            1,
            ClinicPolicy::withoutGlobalScopes()
                ->where('clinic_id', $this->clinic1->id)
                ->where('type', ClinicPolicy::TYPE_TERMS)
                ->count()
        );
        $this->assertSame(
            'نص مخصص من الطبيب يجب ألا يتغير',
            $terms->fresh()->content
        );
    }

    public function test_section_6_has_no_create_or_delete_routes_for_policies(): void
    {
        $routes = collect(Route::getRoutes())->map(fn ($r) => $r->methods()[0] . ' ' . $r->uri());

        foreach (['terms', 'refund-policy', 'privacy-policy', 'contact-us', 'about-us'] as $slug) {
            $this->assertFalse($routes->contains('DELETE mobile/doctor-admin/' . $slug));
            $this->assertFalse($routes->contains('DELETE api/v1/clinic/' . $slug));
            $this->assertFalse($routes->contains('GET mobile/doctor-admin/' . $slug . '/create'));
        }
    }

    public function test_doctor_can_view_and_update_all_five_section_6_screens_with_x_clinic_id(): void
    {
        $this->actingAs($this->doctor1, 'staff');

        $screens = [
            'terms'          => ['title' => 'شروط محدثة', 'content' => 'محتوى شروط وأحكام محدث من الطبيب.'],
            'refund-policy'  => ['title' => 'استرداد محدث', 'content' => 'محتوى سياسة الاسترداد المحدث.'],
            'privacy-policy' => ['title' => 'خصوصية محدثة', 'content' => 'محتوى سياسة الخصوصية المحدث.'],
            'about-us'       => ['title' => 'عن عيادة الشفاء', 'content' => 'نبذة محدثة عن عيادة الشفاء.'],
        ];

        foreach ($screens as $slug => $payload) {
            $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
                ->get('/mobile/doctor-admin/' . $slug)
                ->assertStatus(200)
                ->assertSee($this->clinic1->name);

            $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
                ->postJson('/mobile/doctor-admin/' . $slug, $payload)
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.title', $payload['title']);
        }

        // Contact Us screen
        $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->get('/mobile/doctor-admin/contact-us')
            ->assertStatus(200)
            ->assertSee('dr.karim@shifa.test');

        $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->postJson('/mobile/doctor-admin/contact-us', [
                'title'           => 'تواصل مع عيادة الشفاء',
                'email'           => 'support@shifa-clinic.com',
                'phone'           => '01088887777',
                'address'         => 'المهندسين - شارع جامعة الدول العربية',
                'working_hours'   => 'السبت للخميس 12م - 9م',
                'google_maps_url' => 'https://maps.google.com/?q=30.05,31.20',
                'content'         => 'يسعدنا الرد على استفساراتكم.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.meta.email', 'support@shifa-clinic.com')
            ->assertJsonPath('data.meta.phone', '01088887777')
            ->assertJsonPath('data.meta.address', 'المهندسين - شارع جامعة الدول العربية');

        // Confirm single record invariant across all 5 types
        $this->assertSame(
            5,
            ClinicPolicy::withoutGlobalScopes()->where('clinic_id', $this->clinic1->id)->count()
        );
    }

    public function test_authorized_staff_can_access_and_unauthorized_staff_and_cross_clinic_are_rejected(): void
    {
        // Authorized staff passes
        $this->actingAs($this->authorizedStaff1, 'staff');
        $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->get('/mobile/doctor-admin/contact-us')
            ->assertStatus(200);

        // Cross-clinic X-Clinic-ID rejected
        $this->withHeader('X-Clinic-ID', (string) $this->clinic2->id)
            ->get('/mobile/doctor-admin/terms')
            ->assertStatus(403);

        // Unauthorized staff rejected on GET and POST
        $this->actingAs($this->unauthorizedStaff1, 'staff');
        foreach (['terms', 'refund-policy', 'privacy-policy', 'contact-us', 'about-us'] as $slug) {
            $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
                ->get('/mobile/doctor-admin/' . $slug)
                ->assertStatus(403);

            $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
                ->postJson('/mobile/doctor-admin/' . $slug, [
                    'title'   => 'x',
                    'content' => 'y',
                    'email'   => 'a@b.com',
                    'phone'   => '01000000000',
                    'address' => 'Cairo',
                ])
                ->assertStatus(403);
        }
    }

    public function test_patient_can_only_view_read_only_pages_and_cannot_access_doctor_admin(): void
    {
        $this->seed(ClinicPoliciesSeeder::class);

        // Update contact us as doctor first
        $this->actingAs($this->doctor1, 'staff');
        $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->postJson('/mobile/doctor-admin/contact-us', [
                'email'   => 'hello@shifa.eg',
                'phone'   => '01234567890',
                'address' => 'القاهرة - مدينة نصر',
            ])
            ->assertStatus(200);

        // Now switch cleanly to patient guard
        auth('staff')->forgetUser();
        $this->flushSession();
        $this->actingAs($this->patient1, 'patient');

        // Patient blocked from Section 6
        $this->get('/mobile/doctor-admin/terms')->assertStatus(302);
        $this->postJson('/mobile/doctor-admin/terms', ['content' => 'hack'])->assertStatus(403);

        // Patient views all 5 read-only pages
        foreach (['terms', 'refund-policy', 'privacy-policy', 'about-us'] as $slug) {
            $this->get('/mobile/' . $slug)
                ->assertStatus(200)
                ->assertSee($this->clinic1->name)
                ->assertDontSee('policy-editor-form')
                ->assertDontSee('<textarea');
        }

        $this->get('/mobile/contact-us')
            ->assertStatus(200)
            ->assertSee('hello@shifa.eg')
            ->assertSee('01234567890')
            ->assertSee('القاهرة - مدينة نصر')
            ->assertSee('tel:01234567890')
            ->assertSee('mailto:hello@shifa.eg')
            ->assertDontSee('contact-us-form')
            ->assertDontSee('<input');

        // Patient API read-only endpoints with X-Clinic-ID
        Sanctum::actingAs($this->patient1);
        foreach (['terms', 'refund-policy', 'privacy-policy', 'contact-us', 'about-us'] as $slug) {
            $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
                ->getJson('/api/v1/patient/' . $slug)
                ->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.clinic_id', $this->clinic1->id);
        }
    }

    /**
     * The contact page used to show a made-up "Saturday to Thursday 10 AM - 10 PM" that was
     * filled in when the clinic was created. Until the clinic writes its own hours, it now
     * shows the real branch schedule.
     */
    public function test_contact_page_shows_real_branch_hours_instead_of_the_old_built_in_text(): void
    {
        $this->seed(ClinicPoliciesSeeder::class);
        app()->setLocale('ar');

        $branch = Branch::where('clinic_id', $this->clinic1->id)->firstOrFail();
        foreach ([['saturday', '12:00:00', '16:00:00'], ['monday', '12:00:00', '16:00:00'], ['saturday', '18:00:00', '21:00:00']] as [$day, $start, $end]) {
            \App\Models\Schedule::create([
                'clinic_id' => $this->clinic1->id,
                'branch_id' => $branch->id,
                'clinic_staff_id' => $this->doctor1->id,
                'day_of_week' => $day,
                'start_time' => $start,
                'end_time' => $end,
                'slot_duration' => 30,
                'capacity' => 10,
                'is_active' => true,
            ]);
        }

        $policy = ClinicPolicy::withoutGlobalScopes()->where('clinic_id', $this->clinic1->id)->where('type', 'contact')->firstOrFail();
        $policy->update(['meta' => array_merge((array) $policy->meta, ['working_hours' => ClinicPolicy::DEFAULT_WORKING_HOURS_AR])]);

        $this->actingAs($this->patient1, 'patient');
        $this->get('/mobile/contact-us')
            ->assertStatus(200)
            ->assertDontSee(ClinicPolicy::DEFAULT_WORKING_HOURS_AR)
            ->assertSee(__('mobile.backend.booking.days.saturday'))
            ->assertSee(__('mobile.backend.booking.days.monday'));

        // Hours the clinic wrote itself are shown as written.
        $policy->update(['meta' => array_merge((array) $policy->meta, ['working_hours' => 'السبت للخميس 12م - 9م'])]);
        $this->get('/mobile/contact-us')->assertStatus(200)->assertSee('السبت للخميس 12م - 9م');

        // A new clinic no longer gets made-up hours.
        $this->assertSame('', ClinicPolicy::getDefaultMeta('contact', $this->clinic2)['working_hours']);
    }

    /**
     * In the app the signed-in staff member comes back as the Modules ClinicStaff class
     * (morph map), and the save button used to be hidden for the clinic's own doctor.
     */
    public function test_doctor_signed_in_through_the_app_can_edit_policy_pages(): void
    {
        $appDoctor = \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()->findOrFail($this->doctor1->id);
        $this->assertNotInstanceOf(ClinicStaff::class, $appDoctor);

        $this->actingAs($appDoctor, 'staff');
        $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->get('/mobile/doctor-admin/about-us')
            ->assertStatus(200)
            ->assertSee('id="policy-save-btn"', false);
    }

    public function test_public_policy_page_respects_english_content_for_english_locale(): void
    {
        $this->seed(ClinicPoliciesSeeder::class);

        // Doctor stores Arabic base content plus an English translation via the management API.
        Sanctum::actingAs($this->doctor1);
        $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->putJson('/api/v1/clinic/terms', [
                'title'      => 'الشروط والأحكام',
                'content'    => 'الشروط والأحكام بالنسخة العربية المعتمدة.',
                'content_en' => 'The approved English version of our terms.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        auth('staff')->forgetUser();
        auth('patient')->forgetUser();
        $this->flushSession();

        config(['clinicapps.multi_language_enabled' => true]);

        // English visitors see the stored English translation.
        $this->get('/mobile/terms?lang=en&clinic_id=' . $this->clinic1->id)
            ->assertStatus(200)
            ->assertSee('The approved English version of our terms.')
            ->assertDontSee('الشروط والأحكام بالنسخة العربية المعتمدة.');

        // Arabic visitors keep seeing the Arabic base content.
        $this->get('/mobile/terms?lang=ar&clinic_id=' . $this->clinic1->id)
            ->assertStatus(200)
            ->assertSee('الشروط والأحكام بالنسخة العربية المعتمدة.')
            ->assertDontSee('The approved English version of our terms.');
    }
}
