<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\OtpSenderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientAuthController extends Controller
{
    protected $otpSender;

    public function __construct(OtpSenderService $otpSender)
    {
        $this->otpSender = $otpSender;
    }

    /**
     * Request a new OTP code.
     */
    public function requestOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|regex:/^01[0-2,5]\d{8}$/',
            'clinic_id' => 'required|integer|exists:clinics,id',
            'channel' => 'nullable|string|in:whatsapp,sms',
        ]);

        $code = strval(mt_rand(100000, 999999));
        $channel = $request->input('channel', 'whatsapp');

        // Store OTP in database
        DB::table('patient_otps')->insert([
            'phone' => $request->phone,
            'otp_code' => $code,
            'channel' => $channel,
            'expires_at' => Carbon::now()->addMinutes(10),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // Send OTP
        $this->otpSender->send($request->phone, $code, $channel);

        return response()->json([
            'message' => 'تم إرسال كود التحقق بنجاح.'
        ]);
    }

    /**
     * Verify OTP and log in / register patient.
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|regex:/^01[0-2,5]\d{8}$/',
            'otp_code' => 'required|string|size:6',
            'clinic_id' => 'required|integer|exists:clinics,id',
        ]);

        $otp = DB::table('patient_otps')
            ->where('phone', $request->phone)
            ->where('otp_code', $request->otp_code)
            ->where('expires_at', '>', Carbon::now())
            ->whereNull('verified_at')
            ->orderBy('id', 'desc')
            ->first();

        if (!$otp) {
            return response()->json([
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية.'
            ], 422);
        }

        // Mark OTP as verified
        DB::table('patient_otps')
            ->where('id', $otp->id)
            ->update(['verified_at' => Carbon::now()]);

        // Find or create patient
        $patient = Patient::where('clinic_id', $request->clinic_id)
            ->where('phone', $request->phone)
            ->first();

        $isNew = false;
        if (!$patient) {
            $isNew = true;
            $patient = Patient::create([
                'clinic_id' => $request->clinic_id,
                'name' => 'مريض جديد',
                'phone' => $request->phone,
                'phone_verified_at' => Carbon::now(),
            ]);
        }

        // Generate Sanctum Token
        $token = $patient->createToken('patient-token', ['patient-access'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'is_new_patient' => $isNew,
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'phone' => $patient->phone,
                'clinic_id' => $patient->clinic_id,
            ]
        ]);
    }

    /**
     * Log out patient.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح.'
        ]);
    }
}
