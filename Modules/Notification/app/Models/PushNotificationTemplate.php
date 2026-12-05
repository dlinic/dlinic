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

    public const SEEDED_CACHE_KEY = 'push_templates_seeded_v1';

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
            'title' => $title,
            'body' => $body,
        ];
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
