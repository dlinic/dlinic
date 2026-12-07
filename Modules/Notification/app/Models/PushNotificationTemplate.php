<?php

declare(strict_types=1);

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;

class PushNotificationTemplate extends Model
{
    use BelongsToCentral, HasFactory, HasLocalizedAttributes;

    public const SEEDED_CACHE_KEY = 'push_templates_seeded_v2';

    protected $table = 'push_notification_templates';

    protected $fillable = [
        'trigger_key',
        'name',
        'name_en',
        'title_template',
        'title_template_en',
        'body_template',
        'body_template_en',
        'target_audience',
        'variables_hint',
        'is_active',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'title_template', 'body_template'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Render the template with the provided dynamic variables.
     *
     * @param array<string, mixed> $variables
     * @return array{title: string, body: string}
     */
    public function render(array $variables = []): array
    {
        $title = $this->title_template;
        $body = $this->body_template;

        foreach ($variables as $key => $val) {
            $placeholder = '{' . $key . '}';
            $title = str_replace($placeholder, (string) $val, $title);
            $body = str_replace($placeholder, (string) $val, $body);
        }

        return [
            'title' => self::collapseRepeatedTitles($title),
            'body' => self::collapseRepeatedTitles($body),
        ];
    }

    /**
     * Templates write "د. {doctor_name}" while stored names often already start with
     * "د." — collapse the doubled honorific ("د. د. هشام" → "د. هشام", "Dr. Dr." → "Dr.").
     */
    public static function collapseRepeatedTitles(string $text): string
    {
        $text = preg_replace('/(د\.\s*){2,}/u', 'د. ', $text) ?? $text;

        return preg_replace('/\b(Dr\.\s*){2,}/iu', 'Dr. ', $text) ?? $text;
    }

    /**
     * Seed default operational push templates if they do not exist.
     */
    public static function seedDefaultTemplates(bool $force = false): void
    {
        if (! $force && Cache::get(self::SEEDED_CACHE_KEY) === true) {
            return;
        }

        $defaults = [
            [
                'trigger_key'     => 'appointment_reminder_24h',
                'name'            => 'تذكير المريض بالموعد قبل 24 ساعة',
                'title_template'  => 'تذكير بموعد الكشف لدى {clinic_name}',
                'body_template'   => 'مرحباً {patient_name}، نود تذكيرك بموعد كشفك القادم غداً الساعة {time} مع {doctor_name}.',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {doctor_name}, {clinic_name}, {time}, {date}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'queue_turn_progress',
                'name'            => 'تحرك دور المريض في الطابور اللحظي',
                'title_template'  => 'اقترب دورك في العيادة!',
                'body_template'   => 'عزيزي {patient_name}، دورك الآن هو رقم #{queue_turn}. يرجى التواجد في صالة الانتظار.',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {queue_turn}, {doctor_name}, {clinic_name}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'doctor_new_booking',
                'name'            => 'تنبيه الطبيب بحجز موعد جديد',
                'title_template'  => 'حجز موعد كشف جديد',
                'body_template'   => 'د. {doctor_name}، قام المريض {patient_name} بحجز موعد جديد يوم {date} الساعة {time}.',
                'target_audience' => 'doctor',
                'variables_hint'  => '{doctor_name}, {patient_name}, {date}, {time}, {service_name}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'appointment_confirmed',
                'name'            => 'تأكيد حجز الموعد للمريض',
                'title_template'  => 'تأكيد الحجز - {clinic_name}',
                'body_template'   => 'تم تأكيد حجز موعدك بنجاح! التاريخ: {date} | الوقت: {time} | الفرع: {branch_name} {branch_address}. كود الحجز: {booking_code}',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {clinic_name}, {branch_name}, {branch_address}, {date}, {time}, {booking_code}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'appointment_rejected',
                'name'            => 'رفض طلب الحجز للمريض',
                'title_template'  => 'تحديث بشأن حجزك - {clinic_name}',
                'body_template'   => 'نعتذر، تم رفض طلب حجزك ليوم {date}. {reason}',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {clinic_name}, {date}, {reason}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'appointment_cancelled_patient',
                'name'            => 'إلغاء الموعد من العيادة (للمريض)',
                'title_template'  => 'إلغاء الموعد - {clinic_name}',
                'body_template'   => 'تم إلغاء موعدك ليوم {date} الساعة {time}. {reason}',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {clinic_name}, {date}, {time}, {reason}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'appointment_cancelled_staff',
                'name'            => 'إلغاء المريض لموعده (للعيادة)',
                'title_template'  => 'إلغاء موعد كشف',
                'body_template'   => 'قام {patient_name} بإلغاء موعده ليوم {date} الساعة {time}. {reason}',
                'target_audience' => 'doctor',
                'variables_hint'  => '{patient_name}, {date}, {time}, {reason}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'appointment_rescheduled_patient',
                'name'            => 'تعديل الموعد من العيادة (للمريض)',
                'title_template'  => 'تعديل موعد الحجز - {clinic_name}',
                'body_template'   => 'تم تعديل موعد كشفك ليصبح يوم {date} الساعة {time} في فرع {branch_name}.',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {clinic_name}, {branch_name}, {date}, {time}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'appointment_rescheduled_staff',
                'name'            => 'تعديل المريض لموعده (للعيادة)',
                'title_template'  => 'تعديل موعد كشف',
                'body_template'   => 'قام المريض {patient_name} بتعديل موعده ليصبح يوم {date} الساعة {time} في فرع {branch_name}.',
                'target_audience' => 'doctor',
                'variables_hint'  => '{patient_name}, {branch_name}, {date}, {time}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'doctor_patient_joined_video',
                'name'            => 'دخول مريض لغرفة الاستشارة المرئية',
                'title_template'  => 'المريض في انتظارك في غرفة الفيديو',
                'body_template'   => 'د. {doctor_name}، انضم المريض {patient_name} إلى جلسة الفيديو الاستشارية الآن.',
                'target_audience' => 'doctor',
                'variables_hint'  => '{doctor_name}, {patient_name}, {clinic_name}',
                'is_active'       => true,
            ],
        ];

        $keys = array_column($defaults, 'trigger_key');
        $existingKeys = self::whereIn('trigger_key', $keys)->pluck('trigger_key')->all();
        $missing = array_values(array_filter(
            $defaults,
            static fn (array $item): bool => ! in_array($item['trigger_key'], $existingKeys, true)
        ));

        foreach ($missing as $item) {
            self::firstOrCreate(['trigger_key' => $item['trigger_key']], $item);
        }

        Cache::put(self::SEEDED_CACHE_KEY, true, 3600);
    }
}
