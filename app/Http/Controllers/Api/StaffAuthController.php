<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClinicStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class StaffAuthController extends Controller
{
    /**
     * Handle staff authentication and issue Sanctum token.
     *
     * POST /api/staff/login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'البريد الإلكتروني يجب أن يكون صالحاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        // Find the staff user globally by email
        $staff = ClinicStaff::where('email', $request->email)->first();

        // Validate password and status
        if (!$staff || !Hash::check($request->password, $staff->password)) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة.'
            ], 401);
        }

        if (!$staff->is_active) {
            return response()->json([
                'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.'
            ], 403);
        }

        // Generate token with permissions list
        $tokenName = "staff_token_" . $staff->id;
        $abilities = is_array($staff->permissions) ? $staff->permissions : [];
        $token = $staff->createToken($tokenName, $abilities)->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'token' => $token,
            'staff' => [
                'id' => $staff->id,
                'clinic_id' => $staff->clinic_id,
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'role' => $staff->role,
                'specialization' => $staff->specialization,
                'profile_photo' => $staff->profile_photo,
                'permissions' => $abilities,
            ]
        ], 200);
    }

    /**
     * Handle staff logout.
     *
     * POST /api/staff/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح.'
        ], 200);
    }
}
