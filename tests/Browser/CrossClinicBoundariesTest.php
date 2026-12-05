<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsDemoClinics;
use Tests\DuskTestCase;

class CrossClinicBoundariesTest extends DuskTestCase
{
    use SeedsDemoClinics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureDuskFixtures();
    }

    public function test_clinic_one_patient_cannot_read_a_clinic_two_appointment(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsPatient($browser, 1);
            $token = $this->browserAuthToken($browser);
            $this->assertNotNull($token);

            $ownStatus = $this->statusForAppointment($browser, (string) $token, 6);
            $foreignStatus = $this->statusForAppointment($browser, (string) $token, 13);

            $this->assertSame(200, $ownStatus, 'A patient must be able to read their own appointment.');
            $this->assertContains(
                $foreignStatus,
                [403, 404],
                'A cross-clinic appointment read must be rejected.'
            );
        });
    }

    private function statusForAppointment(Browser $browser, string $token, int $appointmentId): int
    {
        $script = 'const xhr = new XMLHttpRequest();'
            ."xhr.open('GET', '/api/v1/appointments/{$appointmentId}', false);"
            ."xhr.setRequestHeader('Accept', 'application/json');"
            ."xhr.setRequestHeader('Authorization', 'Bearer ".addslashes($token)."');"
            .'xhr.send();'
            .'return xhr.status;';

        return (int) ($browser->script($script)[0] ?? 0);
    }
}
