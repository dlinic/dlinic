<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClinicStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffAuthController extends Controller
{
    /**
     * Log in clinic staff member.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'clinic_id' => 'required|integer|exists:clinics,id',
        ]);

        $staff = ClinicStaff::where('clinic_id', $request->clinic_id)
            ->where('email', $request->email)
            ->first();

        if (!$staff || !Hash::check($request->password, $staff->password)) {
            return response()->json([
                'message' => 'بيانات الدخول غير صحيحة.'
            ], 401);
        }

        if (!$staff->is_active) {
            return response()->json([
                'message' => 'هذا الحساب معطل حالياً.'
            ], 403);
        }

        // Generate Sanctum token
        $token = $staff->createToken('staff-token', ['staff-access'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'staff' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'role' => $staff->role,
                'specialization' => $staff->specialization,
                'clinic_id' => $staff->clinic_id,
            ]
        ]);
    }

    /**
     * Log out clinic staff member.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح.'
        ]);
    }
}
