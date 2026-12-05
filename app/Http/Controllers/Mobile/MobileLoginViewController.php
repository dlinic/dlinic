<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MobileLoginViewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $role = in_array($request->query('role'), ['patient', 'doctor'], true)
            ? $request->query('role')
            : 'patient';

        return view('mobile.auth.login', ['role' => $role]);
    }
}
