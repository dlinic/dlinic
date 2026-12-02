<?php

namespace Tests\Support;

use App\Models\User;
use App\Support\UserSessionSecurity;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

/** Establish a valid web session while keeping session and permission middleware enabled. */
trait AuthenticatesWebSessions
{
    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if ($user instanceof User && ($guard === null || $guard === 'web')) {
            $this->startSession();
            $request = Request::create('/');
            $request->setLaravelSession(app('session.store'));
            UserSessionSecurity::bind($user->fresh(), $request);
        }

        return $this;
    }
}
