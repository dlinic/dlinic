<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\Admin\SuperAdminLoginService;

class LoginController extends Controller
{
    public function __construct(private readonly SuperAdminLoginService $loginService) {}

    public function login()
    {

        return view('admin.auth.login');

    } // login form page

    public function postLogin(LoginRequest $request)
    {

        $result = $this->loginService->login(
            (string) $request->validated('login'),
            (string) $request->validated('password'),
            $request->has('remember')
        );

        if ($result['status'] === 'suspended') {
            toastr()->error('تم إيقاف الحساب من قبل النظام بعد محاولات دخول فاشلة.');
            return redirect()->back();
        }

        if ($result['status'] === 'unauthorized_account') {
            toastr()->error('هذا الحساب غير مصرح له بالدخول كمسؤول للنظام.');
            return redirect()->back();
        }

        if ($result['status'] === 'throttled') {
            $seconds = $result['seconds'];
            toastr()->error("محاولات دخول كثيرة. حاول مرة أخرى بعد {$seconds} ثانية.");
            return redirect()->back();
        }

        if ($result['status'] === 'success') {
            toastr()->success('تم الدخول إلى لوحة التحكم بنجاح');
            return redirect()->route('admin.dashboard');
        }

        if ($result['status'] === 'unauthorized_authenticated') {
            toastr()->error('غير مصرح بالوصول إلى لوحة الإدارة المركزية.');
            return redirect()->route('admin.login');
        }

        if ($result['status'] === 'suspended_authenticated') {
            toastr()->error('تم إيقاف الحساب من قبل إدارة المنصة.');
            return redirect()->route('admin.login');
        }

        toastr()->error('هناك خطأ في البيانات، حاول مرة أخرى.');
        return redirect()->back();
    } //redirect after authentication or not

    public function logout()
    {

        $this->loginService->logout();
        toastr()->warning('تم الخروج من لوحة التحكم بنجاح');
        return redirect()->route('admin.login');
    } //logout

}
