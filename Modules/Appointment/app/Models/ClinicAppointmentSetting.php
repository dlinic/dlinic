<?php

declare(strict_types=1);

namespace Modules\Appointment\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Appointment\Enums\DepositType;

class ClinicAppointmentSetting extends Model
{
    use HasFactory, BelongsToTenant;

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
        'vacation_mode',
        'vacation_message',
    ];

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
        'vacation_mode'             => 'boolean',
    ];

    /**
     * الإرشادات الافتراضية للتحضير للكشف
     */
    public static function defaultPreparationInstructions(): array
    {
        return [
            'title' => 'إرشادات التحضير للكشف الطبي',
            'items' => [
                'يرجى الحضور قبل الموعد بـ 15 دقيقة لإنهاء إجراءات التسجيل وقياس المؤشرات الحيوية.',
                'إحضار بطاقة الهوية أو التأمين الطبي مع الفحوصات والتحاليل والأشعة السابقة والحديثة.',
                'تسجيل قائمة بجميع الأدوية والمكملات الغذائية الحالية مع الجرعات وأوقات تناولها.',
                'الصيام لمدة 6 إلى 8 ساعات في حال كان الكشف يتطلب تحاليل دم أو فحوصات خاصة بالجهاز الهضمي.',
                'ارتداء ملابس مريحة وفضفاضة لتسهيل إجراء الفحص السريري.',
                'إبلاغ الطبيب والتمريض فوراً بأي حساسية معروفة لأي دواء أو مادة طبية.'
            ],
            'notes' => 'في حال تعذر الحضور أو الرغبة في تأجيل الموعد، يرجى إعادة الجدولة أو إبلاغ العيادة قبل الموعد بوقت كافٍ.'
        ];
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
