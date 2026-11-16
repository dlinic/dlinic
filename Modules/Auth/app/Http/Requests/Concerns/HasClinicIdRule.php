<?php

namespace Modules\Auth\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait HasClinicIdRule
{
    /**
     * Returns the clinic_id validation rule array.
     *
     * In unit tests (SQLite with no central connection) we skip the connection
     * prefix so the exists check hits the default test database.
     * In production / device (TENANCY_MULTI_DATABASE=false, MySQL) we explicitly
     * target the 'central' connection so the rule does not accidentally fall
     * through to a SQLite tenant connection.
     */
    protected function clinicIdRule(): array
    {
        $table = app()->runningUnitTests()
            ? 'clinics'
            : 'central.clinics';

        return ['nullable', 'integer', Rule::exists($table, 'id')];
    }
}
