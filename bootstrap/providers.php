<?php

return array_values(array_filter([
    App\Providers\TenancyServiceProvider::class,
    App\Providers\AppServiceProvider::class,
    App\Providers\RateLimiterServiceProvider::class,
    class_exists(Laravel\Telescope\TelescopeApplicationServiceProvider::class)
        ? App\Providers\TelescopeServiceProvider::class
        : null,
]));
