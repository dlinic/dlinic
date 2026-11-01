<?php

declare(strict_types=1);

namespace App\Enums;

use Modules\Appointment\Enums\DepositType as ModuleDepositType;

if (!class_exists('App\Enums\DepositType', false)) {
    class_alias(ModuleDepositType::class, 'App\Enums\DepositType');
}
