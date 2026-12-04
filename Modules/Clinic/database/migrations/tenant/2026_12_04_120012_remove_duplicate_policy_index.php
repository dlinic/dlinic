<?php

use App\Support\RemoveDuplicateIndexMigration;

return new class extends RemoveDuplicateIndexMigration
{
    protected function tableName(): string { return 'clinic_policies'; }
    protected function duplicateName(): string { return 'clinic_policies_clinic_id_type_index'; }
    protected function columns(): array { return ['clinic_id', 'type']; }
};
