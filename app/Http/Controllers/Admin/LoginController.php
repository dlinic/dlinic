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
            $message = "محاولات دخول كثيرة. حاول مرة أخرى بعد {$seconds} ثانية.";
            toastr()->error($message);

            return redirect()->back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => $message]);
        }

        if ($result['status'] === 'success') {
            toastr()->success('تم الدخول إلى لوحة التحكم بنجاح');
            return redirect()->route('admin.dashboard');
        }

        $message = 'بيانات الدخول غير صحيحة أو غير مصرح لك بالدخول.';
        toastr()->error($message);

        return redirect()->back()
            ->withInput($request->only('login'))
            ->withErrors(['login' => $message]);
    }

    public function logout(Request $request)
    {
        $this->loginService->logout($request);
        toastr()->warning('تم الخروج من لوحة التحكم بنجاح');
        return redirect()->route('admin.login');
    }

}
