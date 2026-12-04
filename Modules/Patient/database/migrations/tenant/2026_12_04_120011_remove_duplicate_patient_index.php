<?php

use App\Support\RemoveDuplicateIndexMigration;

return new class extends RemoveDuplicateIndexMigration
{
    protected function tableName(): string { return 'patients'; }
    protected function duplicateName(): string { return 'patients_clinic_phone_idx'; }
    protected function columns(): array { return ['clinic_id', 'phone']; }
};
