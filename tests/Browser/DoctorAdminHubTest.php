<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\AssertsRtlAndEmptyStates;
use Tests\Browser\Concerns\SeedsDemoClinics;
use Tests\DuskTestCase;

class DoctorAdminHubTest extends DuskTestCase
{
    use AssertsRtlAndEmptyStates;
    use SeedsDemoClinics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureDuskFixtures();
    }

    public function test_doctor_opens_dashboard_and_patient_directory(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsDoctor($browser, 1);

            $browser->assertPathBeginsWith('/mobile/doctor-admin/dashboard');

            $browser->visit('/mobile/doctor-admin/patients')
                ->waitFor('#patients-directory-container', 20)
                ->assertPresent('#patient-search-input')
                ->assertPathIs('/mobile/doctor-admin/patients');

            $this->assertArabicRtl($browser);
        });
    }

    public function test_patient_cannot_access_the_doctor_admin_hub(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsPatient($browser, 1);

            $status = $browser->script(
                'const xhr = new XMLHttpRequest();'
                ."xhr.open('GET', '/mobile/doctor-admin/dashboard', false);"
                ."xhr.setRequestHeader('Accept', 'application/json');"
                .'xhr.send();'
                .'return xhr.status;'
            )[0] ?? 0;

            $this->assertContains(
                (int) $status,
                [401, 403],
                'A patient session must be rejected by the doctor admin hub.'
            );
        });
    }
}
