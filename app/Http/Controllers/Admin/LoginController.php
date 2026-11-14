<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function login()
    {

        return view('admin.auth.login');

    } // login form page

    public function postLogin(LoginRequest $request)
    {

        $login      = $request->input('login');
        $login_type = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $remember_me = $request->has('remember');

        $request->merge([
            $login_type => $login,
        ]);

        $key = 'admin-login:' . Str::lower($login);

        $user = User::where($login_type, $login)->first();

        if ($user && $user->suspended) {
            toastr()->error('تم إيقاف الحساب من قبل النظام بعد محاولات دخول فاشلة.');
            return redirect()->back();
        }

        if ($user && !$user->isSuperAdmin()) {
            toastr()->error('هذا الحساب غير مصرح له بالدخول كمسؤول للنظام.');
            return redirect()->back();
        }

        if (RateLimiter::tooManyAttempts($key, 5)) {

            if ($user) {
                $user->suspended = true;
                $user->save();
            }

            toastr()->error('تم إيقاف الحساب مؤقتًا بعد محاولات دخول فاشلة.');
            return redirect()->back();
        }

        if (auth()->guard('web')->attempt($request->only($login_type, 'password'), $remember_me)) {
            $authenticatedUser = auth()->guard('web')->user();
            if (!$authenticatedUser || !$authenticatedUser->isSuperAdmin()) {
                auth()->guard('web')->logout();
                toastr()->error('غير مصرح بالوصول إلى لوحة الإدارة المركزية.');
                return redirect()->route('admin.login');
            }

            if ($authenticatedUser->is_suspended) {
                auth()->guard('web')->logout();
                toastr()->error('تم إيقاف الحساب من قبل إدارة المنصة.');
                return redirect()->route('admin.login');
            }

            // ✅ Clear rate limiter on success
            RateLimiter::clear($key);

            toastr()->success('تم الدخول إلى لوحة التحكم بنجاح');
            return redirect()->route('admin.dashboard');
        }

                                     // ✅ Failed attempt → increment rate limit counter
        RateLimiter::hit($key, 120); // block duration = 2 minutes

        toastr()->error('هناك خطأ في البيانات، حاول مرة أخرى.');
        return redirect()->back();
    } //redirect after authentication or not

    public function logout()
    {

        auth()->guard('web')->logout();
        toastr()->warning('تم الخروج من لوحة التحكم بنجاح');
        return redirect()->route('admin.login');
    } //logout

}
