<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Factories\Factory;

trait UsesLegacyFactory
{
    protected static function newFactory(): Factory
    {
        $modelName = substr(strrchr(static::class, '\\'), 1);
        $legacyFactory = 'Database\\Factories\\'.$modelName.'Factory';

        if (class_exists($legacyFactory)) {
            return $legacyFactory::new();
        }

        return parent::newFactory();
    }
}
