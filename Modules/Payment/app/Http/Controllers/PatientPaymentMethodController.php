<?php

declare(strict_types=1);

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\Appointment\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Payment\Services\PaymentManager;

class PatientPaymentMethodController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Get available payment methods for the acting clinic.
     *
     * Works for:
     * - Authenticated patient (GET /api/v1/patient/payment-methods)
     * - Clinic by identifier (GET /api/v1/clinics/{clinic}/payment-methods)
     * - Query param resolution (GET /api/v1/payment-methods?clinic_id=X or ?branch_id=Y)
     */
    public function index(Request $request, $clinicIdentifier = null): JsonResponse
    {
        $clinic = $this->resolveTargetClinic($request, $clinicIdentifier);

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة غير موجودة أو لم يتم تحديدها.',
            ], 404);
        }

        // 1. Available Payment Methods (Doctor-specific if doctor_id provided, fallback to clinic)
        $doctorId = $request->input('doctor_id') ?? $request->input('clinic_staff_id');
        $doctor = null;
        if ($doctorId !== null && $doctorId !== '') {
            if (! is_scalar($doctorId) || ! preg_match('/^[1-9][0-9]*$/', (string) $doctorId)) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'معرف الطبيب يجب أن يكون رقماً صحيحاً موجباً.',
                ]);
            }

            $doctor = ClinicStaff::whereKey((int) $doctorId)
                ->where('clinic_id', $clinic->id)
                ->where('staff_type', 'doctor')
                ->where('is_active', true)
                ->first();

            if (! $doctor) {
                throw ValidationException::withMessages([
                    'doctor_id' => 'الطبيب المحدد غير موجود أو لا يتبع للعيادة الحالية.',
                ]);
            }
        }

        $methods = $this->paymentManager->getAvailablePaymentMethods($clinic, $doctor);

        // Add user-friendly descriptions and guidance to methods
        $enrichedMethods = array_map(function (array $method) {
            return array_merge($method, [
                'description' => match ($method['id']) {
                    'cash'               => 'الدفع نقداً عند الحضور لشباك الاستقبال في مقر العيادة.',
                    'card'               => 'سداد فوري وآمن بالفيزا، الماستركارد، أو بطاقة ميزة.',
                    'wallet'             => 'سداد فوري عبر أي محفظة إلكترونية في مصر (فودافون كاش، أورنج، اتصالات، وي، إنستاباي).',
                    'moyasar_mada'       => 'سداد فوري ومباشر عبر بطاقات مدى البنكية السعودية (Mada).',
                    'moyasar_applepay'   => 'سداد بلمسة واحدة آمنة وسريعة عبر Apple Pay.',
                    'moyasar_creditcard' => 'سداد بالبطاقات الائتمانية الدولية مع حماية مصرفية مشفرة (3D Secure).',
                    'moyasar_stcpay'     => 'خصم فوري مباشر من محفظة STC Pay برقم الجوال.',
                    'moyasar_sadad'      => 'سداد مباشر عبر نظام سداد للمدفوعات الوطنية.',
                    default              => '',
                },
            ]);
        }, $methods);

        // 2. Clinic Appointment & Payment Policies
        /** @var ClinicAppointmentSetting|null $setting */
        $setting = ClinicAppointmentSetting::where('clinic_id', $clinic->id)->first();

        $depositType     = $setting ? ($setting->deposit_type instanceof \Modules\Appointment\Enums\DepositType ? $setting->deposit_type->value : (string) ($setting->deposit_type ?? 'none')) : 'none';
        $depositVal      = $setting ? (float) ($setting->deposit_amount ?? 0.0) : 0.0;
        $requiresDeposit = ($depositType !== 'none' && $depositVal > 0);

        $depositPolicy = [
            'required'    => $requiresDeposit,
            'type'        => $depositType,
            'amount'      => $depositVal,
            'description' => match ($depositType) {
                'fixed'      => "يتطلب الحجز سداد عربون مسبق بقيمة {$depositVal} ج.م لتأكيد الموعد.",
                'percentage' => "يتطلب الحجز سداد عربون مسبق بنسبة {$depositVal}% من قيمة الكشف لتأكيد الموعد.",
                default      => 'لا يتطلب الحجز سداد أي عربون مسبق.',
            },
        ];

        $followupWindow = $setting ? (int) ($setting->followup_window_days ?? 14) : 14;
        $followupFee    = $setting ? (float) ($setting->followup_fee ?? 0.00) : 0.00;
        $isFollowupFree = ($followupFee <= 0.00);

        $followupPolicy = [
            'window_days' => $followupWindow,
            'fee'         => $followupFee,
            'is_free'     => $isFollowupFree,
            'description' => $isFollowupFree
                ? "الاستشارة / إعادة الكشف مجانية خلال {$followupWindow} يوماً من تاريخ آخر كشف مكتمل."
                : "رسوم الاستشارة خلال {$followupWindow} يوماً هي {$followupFee} ج.م.",
        ];

        // 3. Dynamic Cost Estimation for the Patient (if service_id provided)
        $estimation = $this->calculateEstimation($request, $clinic, $setting);

        return response()->json([
            'success'          => true,
            'clinic'           => [
                'id'                      => $clinic->id,
                'name'                    => $clinic->name,
                'slug'                    => $clinic->slug,
                'online_payments_enabled' => $clinic->hasOnlinePaymentsEnabled(),
            ],
            'requires_approval' => (bool) ($setting?->requires_approval ?? false),
            'deposit_policy'    => $depositPolicy,
            'followup_policy'   => $followupPolicy,
            'data'              => $enrichedMethods,
            'estimation'        => $estimation,
        ]);
    }

    /**
     * Resolve target Clinic instance from various request contexts.
     */
    protected function resolveTargetClinic(Request $request, $clinicIdentifier = null): ?Clinic
    {
        // 1. Direct route param
        if ($clinicIdentifier !== null) {
            if (is_scalar($clinicIdentifier) && preg_match('/^[1-9][0-9]*$/', (string) $clinicIdentifier)) {
                return Clinic::whereKey((int) $clinicIdentifier)
                    ->where('status', 'active')
                    ->first();
            }

            if (is_string($clinicIdentifier) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{1,119}$/', $clinicIdentifier)) {
                return Clinic::where('slug', $clinicIdentifier)
                    ->where('status', 'active')
                    ->first();
            }

            throw ValidationException::withMessages([
                'clinic_id' => 'معرف العيادة غير صالح.',
            ]);
        }

        // 2. Authenticated user (Patient or Staff)
        $user = $request->user();
        if ($user) {
            if ($user instanceof Patient) {
                $user = $this->resolveActingPatient($request, $user);
            }
            $clinicId = $this->resolveActingClinicId($request, $user);
            if ($clinicId > 0) {
                return Clinic::whereKey($clinicId)->where('status', 'active')->first();
            }
        }

        // 3. Explicit clinic_id query/body param or header
        $targetClinicId = $request->input('clinic_id') ?? $request->header('X-Clinic-ID');
        if ($targetClinicId !== null && $targetClinicId !== '') {
            if (! is_scalar($targetClinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $targetClinicId)) {
                throw ValidationException::withMessages([
                    'clinic_id' => 'معرف العيادة يجب أن يكون رقماً صحيحاً موجباً.',
                ]);
            }

            return Clinic::whereKey((int) $targetClinicId)
                ->where('status', 'active')
                ->first();
        }

        // 4. Branch context (?branch_id=X)
        $branchId = $request->input('branch_id');
        if ($branchId !== null && $branchId !== '') {
            if (! is_scalar($branchId) || ! preg_match('/^[1-9][0-9]*$/', (string) $branchId)) {
                throw ValidationException::withMessages([
                    'branch_id' => 'معرف الفرع يجب أن يكون رقماً صحيحاً موجباً.',
                ]);
            }

            $branch = Branch::whereKey((int) $branchId)
                ->where('status', 'active')
                ->first();
            if ($branch && $branch->clinic_id) {
                return Clinic::whereKey($branch->clinic_id)
                    ->where('status', 'active')
                    ->first();
            }
        }

        return null;
    }

    /**
     * Calculate cost, followup eligibility, and required payment estimation if service_id is provided.
     */
    protected function calculateEstimation(Request $request, Clinic $clinic, ?ClinicAppointmentSetting $setting): ?array
    {
        $serviceId = $request->input('service_id');
        if (!$serviceId) {
            return null;
        }

        $service = Service::where('id', $serviceId)
            ->where(function ($q) use ($clinic) {
                $q->where('clinic_id', $clinic->id)->orWhereNull('clinic_id');
            })
            ->first();

        if (!$service) {
            return null;
        }

        $user = $request->user();
        $patient = ($user instanceof Patient) ? $this->resolveActingPatient($request, $user) : null;
        $clinicStaffId = $request->input('clinic_staff_id') ?: $request->input('doctor_id');
        $appointmentDate = $request->input('appointment_date') ?: Carbon::today()->format('Y-m-d');

        $followupWindow = $setting ? (int) ($setting->followup_window_days ?? 14) : 14;
        $followupFee    = $setting ? (float) ($setting->followup_fee ?? 0.00) : 0.00;

        $isFollowup = false;
        if ($patient && $followupWindow > 0) {
            $isFollowup = Appointment::withoutGlobalScopes()
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('status', 'completed')
                ->where('appointment_date', '>=', Carbon::parse($appointmentDate)->subDays($followupWindow)->format('Y-m-d'))
                ->exists();
        }

        $originalPrice = (float) ($service->price ?? 0.0);
        $totalPrice = $isFollowup ? $followupFee : $originalPrice;
        if (!$isFollowup && $totalPrice <= 0.0) {
            $totalPrice = 100.0;
        }

        $isFreeFollowup = ($isFollowup && $totalPrice <= 0.0);

        // Deposit calculations
        $depositType = $setting ? ($setting->deposit_type instanceof \Modules\Appointment\Enums\DepositType ? $setting->deposit_type->value : (string) ($setting->deposit_type ?? 'none')) : 'none';
        $depositVal  = $setting ? (float) ($setting->deposit_amount ?? 0.0) : 0.0;

        $depositAmount   = 0.0;
        $remainingAmount = $totalPrice;

        if (!$isFreeFollowup && $totalPrice > 0) {
            if ($depositType === 'fixed' && $depositVal > 0) {
                $depositAmount   = min($depositVal, $totalPrice);
                $remainingAmount = $totalPrice - $depositAmount;
            } elseif ($depositType === 'percentage' && $depositVal > 0) {
                $depositAmount   = round(($depositVal / 100) * $totalPrice, 2);
                $remainingAmount = $totalPrice - $depositAmount;
            } else {
                $depositAmount   = 0.0;
                $remainingAmount = $totalPrice;
            }
        }

        return [
            'service_id'           => $service->id,
            'service_name'         => $service->title,
            'original_price'       => $originalPrice,
            'is_followup'          => $isFollowup,
            'is_free_followup'     => $isFreeFollowup,
            'final_price'          => $totalPrice,
            'deposit_required'     => $depositAmount,
            'remaining_amount'     => $remainingAmount,
            'requires_payment_now' => !$isFreeFollowup && $depositAmount > 0,
            'summary'              => $isFreeFollowup
                ? 'أنت مؤهل لاستشارة مجانية بناءً على كشفك السابق، ولن يطلب منك أي دفع إلكتروني.'
                : ($isFollowup
                    ? "ينطبق عليك سعر الاستشارة بقيمة {$totalPrice} ج.م."
                    : "سعر الخدمة هو {$totalPrice} ج.م."),
        ];
    }
}
