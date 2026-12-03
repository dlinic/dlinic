<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicPolicy extends Model
{
    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    public const TYPE_TERMS = 'terms';
    public const TYPE_REFUND = 'refund';
    public const TYPE_PRIVACY = 'privacy';
    public const TYPE_CONTACT = 'contact';
    public const TYPE_ABOUT = 'about';

    /**
     * All supported single-record clinic policy and info page types.
     *
     * @var list<string>
     */
    public const ALL_TYPES = [
        self::TYPE_TERMS,
        self::TYPE_REFUND,
        self::TYPE_PRIVACY,
        self::TYPE_CONTACT,
        self::TYPE_ABOUT,
    ];

    protected $table = 'clinic_policies';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'clinic_id',
        'type',
        'title',
        'title_en',
        'content',
        'content_en',
        'meta',
        'updated_by_staff_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'meta' => 'array',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title', 'content'];

    /**
     * Relationship: Belongs to Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Staff member who last updated the policy.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(ClinicStaff::class, 'updated_by_staff_id');
    }

    /**
     * Scope: Terms and conditions.
     */
    public function scopeTerms(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_TERMS);
    }

    /**
     * Scope: Privacy policy.
     */
    public function scopePrivacy(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PRIVACY);
    }

    /**
     * Scope: Refund policy.
     */
    public function scopeRefund(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_REFUND);
    }

    /**
     * Scope: Contact Us information.
     */
    public function scopeContact(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_CONTACT);
    }

    /**
     * Scope: About Us information.
     */
    public function scopeAbout(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_ABOUT);
    }

    /**
     * Default title helper based on type.
     */
    public static function getDefaultTitle(string $type): string
    {
        return match ($type) {
            self::TYPE_PRIVACY => 'سياسة الخصوصية وحماية البيانات الطبية',
            self::TYPE_REFUND => 'سياسة الإلغاء واسترداد المدفوعات',
            self::TYPE_CONTACT => 'تواصل معنا وبيانات الاتصال',
            self::TYPE_ABOUT => 'من نحن ونبذة عن العيادة',
            default => 'الشروط والأحكام والموافقة الطبية',
        };
    }

    /**
     * Default structured metadata helper based on type.
     *
     * @return array<string, mixed>|null
     */
    public static function getDefaultMeta(string $type, ?Clinic $clinic = null): ?array
    {
        if ($type !== self::TYPE_CONTACT) {
            return null;
        }

        $branch = null;
        if ($clinic) {
            try {
                $branch = $clinic->branches()->orderBy('id')->first();
            } catch (\Throwable) {
                $branch = null;
            }
        }

        $phone = $clinic?->doctor_phone ?: ($branch?->phone ?? '');
        $email = $clinic?->doctor_email ?: '';
        $address = $branch?->address ?? '';

        return [
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'whatsapp' => $phone,
            'working_hours' => 'السبت إلى الخميس • 10:00 صباحاً - 10:00 مساءً',
            'google_maps_url' => $branch?->google_maps_url ?? '',
        ];
    }

    /**
     * Default content template in professional Arabic.
     */
    public static function getDefaultContent(string $type, ?Clinic $clinic = null): string
    {
        $clinicName = $clinic?->name ?? 'العيادة التخصصية';
        $doctorName = $clinic?->doctor_name ?? 'طبيب العيادة';

        if ($type === self::TYPE_PRIVACY) {
            return "مرحباً بكم في {$clinicName} بإشراف {$doctorName}.\n\n"
                . "1. سرية وأمان البيانات الصحية:\n"
                . "تلتزم العيادة بحماية وتشفير بيانات ملفك الطبي، والتحاليل، والفحوصات، والروشتات وفق أعلى معايير الخصوصية والأمان الطبي العالمية. لن يتم مشاركة معلوماتك مع أي طرف خارجي دون موافقتك الصريحة.\n\n"
                . "2. جمع البيانات واستخدامها:\n"
                . "نقوم بجمع بيانات التواصل والتاريخ الطبي لتنظيم وتسهيل الرعاية الصحية المقدمة لك، وتذكيرك بمواعيد الكشف وجرعات العلاج المقررة.\n\n"
                . "3. أمان المعاملات المالية:\n"
                . "كافة المدفوعات وعمليات السداد الإلكتروني تتم عبر بوابات دفع بنكية مشفرة وآمنة تماماً، ولا تقوم العيادة بتخزين أي بيانات سرية خاصة ببطاقاتك الائتمانية.\n\n"
                . "4. حقوق المريض:\n"
                . "يحق للمريض في أي وقت الاطلاع على سجله الطبي وتحديث بياناته الشخصية من خلال حسابه بالعيادة.";
        }

        if ($type === self::TYPE_REFUND) {
            return "سياسة الإلغاء واسترداد المدفوعات في {$clinicName} بإشراف {$doctorName}.\n\n"
                . "1. الإلغاء قبل الموعد:\n"
                . "يحق للمريض إلغاء الموعد أو إعادة جدولته عبر التطبيق وفق المهلة الزمنية المعتمدة في إعدادات العيادة قبل موعد الكشف المحدد لاستحقاق الاسترداد الكامل.\n\n"
                . "2. آلية الاسترداد للمدفوعات الإلكترونية:\n"
                . "في حال الموافقة على الاسترداد للمدفوعات التي تمت عبر البطاقات البنكية أو المحافظ الإلكترونية (Paymob)، يتم رد المبلغ إلى نفس وسيلة الدفع خلال مدة تتراوح بين 5 إلى 14 يوم عمل حسب سياسة البنك المصدر.\n\n"
                . "3. المدفوعات النقدية بالعيادة:\n"
                . "المبالغ المسددة نقداً يتم استردادها مباشرة من مكتب الاستقبال بالعيادة بموجب إيصال الدفع أو رقم الحجز.\n\n"
                . "4. إلغاء الموعد من طرف العيادة:\n"
                . "في حال اعتذار الطبيب أو إلغاء الموعد لظرف طارئ من قِبل العيادة، يحق للمريض استرداد كامل المبلغ فوراً أو اختيار أقرب موعد بديل دون أي رسوم إضافية.";
        }

        if ($type === self::TYPE_CONTACT) {
            return "يسعد فريق {$clinicName} بإشراف {$doctorName} باستقبال استفساراتكم وملاحظاتكم وحجوزاتكم خلال ساعات العمل الرسمية عبر قنوات التواصل المعتمدة أدناه.";
        }

        if ($type === self::TYPE_ABOUT) {
            $bio = trim((string) ($clinic?->description ?? ''));
            if ($bio !== '') {
                return $bio;
            }

            return "مرحباً بكم في {$clinicName} بإشراف {$doctorName}.\n\n"
                . "نحرص في عيادتنا على تقديم رعاية طبية متكاملة تجمع بين الخبرة الإكلينيكية الدقيقة وأحدث التقنيات الرقمية لمتابعة الحالة الصحية للمرضى بسهولة وأمان.\n\n"
                . "رؤيتنا:\n"
                . "توفير تجربة علاجية مريحة وموثوقة بدءاً من سهولة حجز المواعيد ومتابعة طابور الانتظار لحظياً، وصولاً إلى الروشتات الإلكترونية والمتابعة الدورية عن بُعد.\n\n"
                . "قيمنا:\n"
                . "الأمان الطبي، سرية بيانات المريض، الشفافية في الأسعار والمواعيد، والالتزام بأعلى معايير الجودة الصحية.";
        }

        return "أهلاً بكم في {$clinicName} بإشراف {$doctorName}.\n\n"
            . "1. سرية وخصوصية البيانات الطبية:\n"
            . "تلتزم العيادة بحماية وتشفير كافة بيانات ملفك الصحي، التحاليل المخبرية، والروشتات الطبية وفق معايير الأمان الطبي. لا يتم مشاركة سجلاتك إلا بموافقتك أو مع شركات التأمين المعتمدة لخدمتك.\n\n"
            . "2. سياسة الحجز ومواعيد الكشف:\n"
            . "يُرجى الحضور قبل موعد الكشف المحدد بـ 15 دقيقة لإتمام إجراءات الكشف والعلامات الحيوية الأولية. في حال الرغبة بإعادة الجدولة أو الإلغاء، يرجى تقديم الطلب مسبقاً لإتاحة الموعد للمرضى في قائمة الانتظار.\n\n"
            . "3. الاستشارات الطبية عن بُعد (Telehealth):\n"
            . "استشارات الفيديو مخصصة للمتابعات الدورية ومراجعة نتائج الفحوصات والتحاليل، وليست بديلاً عن التوجه لأقرب طوارئ أو الاتصال بالإسعاف في الحالات الحرجة الطارئة.\n\n"
            . "4. الروشتات الإلكترونية وصرف العلاج:\n"
            . "الروشتات الإلكترونية الصادرة عبر المنصة معتمدة وموثقة برمز QR. يتحمل المريض مسؤولية الالتزام بالجرعات المقررة ومواعيد المتابعة الدورية.";
    }

    /**
     * Retrieve or initialize default policy for a clinic.
     */
    public static function getOrCreatePolicy(int $clinicId, string $type, ?Clinic $clinic = null): self
    {
        $policy = static::withoutGlobalScopes()->firstOrCreate(
            [
                'clinic_id' => $clinicId,
                'type'      => $type,
            ],
            [
                'title'     => static::getDefaultTitle($type),
                'content'   => static::getDefaultContent($type, $clinic),
                'meta'      => static::getDefaultMeta($type, $clinic),
            ]
        );

        if ($type === self::TYPE_CONTACT && empty($policy->meta)) {
            $defaultMeta = static::getDefaultMeta($type, $clinic);
            if ($defaultMeta !== null) {
                $policy->meta = $defaultMeta;
                $policy->save();
            }
        }

        return $policy;
    }

    /**
     * Ensure all 5 policy/info records exist for a given clinic without overwriting edits.
     */
    public static function seedDefaultsForClinic(Clinic $clinic): void
    {
        foreach (self::ALL_TYPES as $type) {
            static::getOrCreatePolicy((int) $clinic->id, $type, $clinic);
        }
    }
}
