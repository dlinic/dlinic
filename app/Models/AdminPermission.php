<?php

namespace App\Models;

use App\Traits\BelongsToCentral;
use Spatie\Permission\Models\Permission;

class AdminPermission extends Permission
{
    use BelongsToCentral;
}
