<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\Admin\SuperAdminLoginService;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function __construct(private readonly SuperAdminLoginService $loginService) {}

    public function login()
    {
        return view('admin.auth.login');
    }

    public function postLogin(LoginRequest $request)
    {
        $result = $this->loginService->login(
            (string) $request->validated('login'),
            (string) $request->validated('password'),
            $request->boolean('remember'),
            $request->ip(),
            $request
        );

        if ($result['status'] === 'throttled') {
            $seconds = $result['seconds'];
            $message = __('admin.messages.login_throttled', ['seconds' => $seconds]);
            toastr()->error($message);

            return redirect()->back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => $message]);
        }

        if ($result['status'] === 'two_factor_required') {
            return redirect()->route('admin.two-factor.challenge');
        }

        if ($result['status'] === 'two_factor_recovery_required') {
            return redirect()->route('admin.login')->withErrors([
                'login' => __('admin.messages.two_factor_recovery_required'),
            ]);
        }

        if ($result['status'] === 'success') {
            toastr()->success(__('admin.messages.login_success'));
            return redirect()->route(\App\Support\AdminAccess::landingRoute(auth('web')->user()));
        }

        $message = __('admin.messages.login_failed');
        toastr()->error($message);

        return redirect()->back()
            ->withInput($request->only('login'))
            ->withErrors(['login' => $message]);
    }

    public function logout(Request $request)
    {
        $this->loginService->logout($request);
        toastr()->warning(__('admin.messages.logout_success'));
        return redirect()->route('admin.login');
    }

}
