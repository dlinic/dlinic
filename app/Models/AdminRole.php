<?php

namespace App\Models;

use App\Traits\BelongsToCentral;
use Spatie\Permission\Models\Role;

class AdminRole extends Role
{
    use BelongsToCentral;
}
