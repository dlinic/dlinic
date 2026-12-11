<?php

declare(strict_types=1);

namespace Modules\Appointment\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Appointment\Enums\DepositType;

class ClinicAppointmentSetting extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected static function booted(): void
    {
        // Switching to fixed slots is refused while a service is longer than a slot.
        static::saving(function (self $setting) {
            if ($setting->is_time_slot_enabled && $setting->isDirty('is_time_slot_enabled') && $setting->exists) {
                \App\Support\ServiceSlotFit::guardSwitchToSlots($setting);
            }
        });
    }

    protected $table = 'clinic_appointment_settings';

    protected $fillable = [
        'clinic_id',
        'is_time_slot_enabled',
        'booking_window_days',
        'requires_approval',
        'payment_timeout_hours',
        'followup_window_days',
        'followup_fee',
        'deposit_type',
        'deposit_amount',
        'cancellation_refund_days',
        'cancellation_refund_hours',
        'preparation_instructions',
        'preparation_instructions_en',
        'vacation_mode',
        'vacation_message',
        'vacation_message_en',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['vacation_message', 'preparation_instructions'];

    protected $casts = [
        'is_time_slot_enabled'      => 'boolean',
        'booking_window_days'       => 'integer',
        'requires_approval'         => 'boolean',
        'payment_timeout_hours'     => 'integer',
        'followup_window_days'      => 'integer',
        'followup_fee'              => 'decimal:2',
        'deposit_type'              => DepositType::class,
        'deposit_amount'            => 'decimal:2',
        'cancellation_refund_days'  => 'integer',
        'cancellation_refund_hours' => 'integer',
        'preparation_instructions'  => 'array',
        'preparation_instructions_en' => 'array',
        'vacation_mode'             => 'boolean',
    ];

    /**
     * Patient-facing refund rule, matching what AppointmentService::cancelAppointment
     * applies to patient cancellations (no window = refund any time before the visit).
     */
    public static function refundPolicyText(?self $setting): string
    {
        $days = (int) ($setting?->cancellation_refund_days ?? 0);
        $hours = (int) ($setting?->cancellation_refund_hours ?? 0);
        if ($days === 0 && $hours === 0) {
            return __('mobile.booking.guidelines_card.refund_any_time');
        }

        $parts = array_filter([
            $days > 0 ? trans_choice('mobile.booking.guidelines_card.days', $days, ['count' => $days]) : null,
            $hours > 0 ? trans_choice('mobile.booking.guidelines_card.hours', $hours, ['count' => $hours]) : null,
        ]);

        return __('mobile.booking.guidelines_card.refund_before', [
            'window' => implode(__('mobile.booking.guidelines_card.and'), $parts),
        ]);
    }

    /**
     * الإرشادات الافتراضية للتحضير للكشف
     */
    public static function defaultPreparationInstructions(bool $useAdminText = true): array
    {
        // The admin can replace the built-in list (admin → app content).
        if ($useAdminText && ($custom = \App\Services\AppContentService::preparationInstructions()) !== null) {
            return $custom;
        }

        return [
            'title' => __('إرشادات التحضير للكشف الطبي'),
            'items' => [
                __('يرجى الحضور قبل الموعد بـ 15 دقيقة لإنهاء إجراءات التسجيل وقياس المؤشرات الحيوية.'),
                __('إحضار بطاقة الهوية أو التأمين الطبي مع الفحوصات والتحاليل والأشعة السابقة والحديثة.'),
                __('تسجيل قائمة بجميع الأدوية والمكملات الغذائية الحالية مع الجرعات وأوقات تناولها.'),
                __('الصيام لمدة 6 إلى 8 ساعات في حال كان الكشف يتطلب تحاليل دم أو فحوصات خاصة بالجهاز الهضمي.'),
                __('ارتداء ملابس مريحة وفضفاضة لتسهيل إجراء الفحص السريري.'),
                __('إبلاغ الطبيب والتمريض فوراً بأي حساسية معروفة لأي دواء أو مادة طبية.')
            ],
            'notes' => __('في حال تعذر الحضور أو الرغبة في تأجيل الموعد، يرجى إعادة الجدولة أو إبلاغ العيادة قبل الموعد بوقت كافٍ.')
        ];
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
