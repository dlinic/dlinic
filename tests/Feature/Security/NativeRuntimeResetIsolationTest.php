<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Container\Container;
use Native\Mobile\Runtime;
use ReflectionFunction;
use ReflectionProperty;
use Tests\TestCase;

class NativeRuntimeResetIsolationTest extends TestCase
{
    public function test_native_auth_reset_callback_does_not_retain_an_old_application_and_cleans_the_current_one(): void
    {
        $property = new ReflectionProperty(Runtime::class, 'resetCallbacks');
        $callbacks = $property->getValue();
        $found = false;
        foreach ($callbacks as $callback) {
            if (! $callback instanceof Closure) {
                continue;
            }
            $reflection = new ReflectionFunction($callback);
            if (realpath($reflection->getFileName()) !== realpath(app_path('Providers/AppServiceProvider.php'))) {
                continue;
            }
            $found = true;
            $this->assertNull($reflection->getClosureThis(), 'A global runtime hook must not retain a provider and its old application.');
            $currentApp = new Container;
            $auth = \Mockery::mock(AuthManager::class);
            $auth->shouldReceive('forgetGuards')->once();
            $auth->shouldReceive('shouldUse')->with('web')->once();
            $currentApp->instance('auth', $auth);
            $callback($currentApp);
        }
        $this->assertTrue($found, 'The native authentication reset hook must remain registered.');
    }
}
