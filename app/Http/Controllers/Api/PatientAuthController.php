<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\PatientOtp;
use App\Services\OtpSenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PatientAuthController extends Controller
{
    protected $otpSenderService;

    public function __construct(OtpSenderService $otpSenderService)
    {
        $this->otpSenderService = $otpSenderService;
    }

    /**
     * Request an OTP code sent via WhatsApp or SMS.
     *
     * POST /api/patient/otp/request
     */
    public function requestOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'channel' => 'nullable|in:whatsapp,sms',
        ], [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'channel.in' => 'قناة الاتصال غير صالحة.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $phone = $request->phone;
        $channel = $request->input('channel', 'whatsapp');

        // Generate a 6-digit random code
        $otpCode = (string) rand(100000, 999999);

        // Save OTP code in database with 10 minutes expiry
        PatientOtp::create([
            'phone' => $phone,
            'otp_code' => $otpCode,
            'channel' => $channel,
            'expires_at' => now()->addMinutes(10),
        ]);

        // Send OTP code via the sender service
        $sent = $this->otpSenderService->send($phone, $otpCode, $channel);

        if (!$sent) {
            return response()->json([
                'message' => 'عذراً، فشل إرسال كود التحقق. يرجى المحاولة مرة أخرى.'
            ], 500);
        }

        return response()->json([
            'message' => 'تم إرسال كود التحقق بنجاح.'
        ], 200);
    }

    /**
     * Verify OTP code, register new patients automatically, or login existing patients.
     *
     * POST /api/patient/otp/verify
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string',
            'otp_code' => 'required|string|size:6',
            'clinic_id' => 'required|integer',
        ], [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'otp_code.required' => 'كود التحقق مطلوب.',
            'otp_code.size' => 'كود التحقق يجب أن يتكون من 6 أرقام.',
            'clinic_id.required' => 'رقم العيادة مطلوب.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        // Find the latest matching unverified OTP code
        $otpRecord = PatientOtp::where('phone', $request->phone)
            ->where('otp_code', $request->otp_code)
            ->where('expires_at', '>', now())
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية.'
            ], 400);
        }

        // Mark OTP code as verified
        $otpRecord->update([
            'verified_at' => now()
        ]);

        // Check if patient exists for this specific clinic
        $patient = Patient::where('clinic_id', $request->clinic_id)
            ->where('phone', $request->phone)
            ->first();

        $isNewRegister = false;

        if (!$patient) {
            // Register new patient automatically (Register/Login combo)
            $patient = Patient::create([
                'clinic_id' => $request->clinic_id,
                'phone' => $request->phone,
                'name' => 'مريض جديد', // default placeholder name
                'phone_verified_at' => now(),
            ]);
            $isNewRegister = true;
        } else {
            // Ensure verified datetime is set if not already
            if (!$patient->phone_verified_at) {
                $patient->update([
                    'phone_verified_at' => now()
                ]);
            }
        }

        // Generate Sanctum access token
        $tokenName = "patient_token_" . $patient->id;
        $token = $patient->createToken($tokenName)->plainTextToken;

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح.',
            'is_new_register' => $isNewRegister,
            'token' => $token,
            'patient' => [
                'id' => $patient->id,
                'clinic_id' => $patient->clinic_id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'phone_verified_at' => $patient->phone_verified_at,
                'date_of_birth' => $patient->date_of_birth,
                'gender' => $patient->gender,
                'address' => $patient->address,
            ]
        ], 200);
    }

    /**
     * Handle patient logout.
     *
     * POST /api/patient/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح.'
        ], 200);
    }
}
