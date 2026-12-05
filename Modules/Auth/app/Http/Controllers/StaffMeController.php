<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Auth\Http\Resources\AuthApiPayloadResource;

class StaffMeController extends Controller
{
    public function __invoke(Request $request): AuthApiPayloadResource
    {
        return AuthApiPayloadResource::make([
            'staff' => $request->user(),
        ]);
    }
}
