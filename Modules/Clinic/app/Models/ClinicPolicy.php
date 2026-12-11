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

    /** The old built-in text, kept only to recognise clinics that never changed it. */
    public const DEFAULT_WORKING_HOURS_AR = 'السبت إلى الخميس • 10:00 صباحاً - 10:00 مساءً';

    public const DEFAULT_WORKING_HOURS_EN = 'Saturday to Thursday • 10:00 AM - 10:00 PM';

    /** The hours the clinic itself wrote; the old built-in text counts as none. */
    public static function ownWorkingHours(?array $meta): string
    {
        $hours = trim((string) ($meta['working_hours'] ?? ''));

        return in_array($hours, [self::DEFAULT_WORKING_HOURS_AR, self::DEFAULT_WORKING_HOURS_EN], true) ? '' : $hours;
    }

    /**
     * Default title helper based on type.
     */
    public static function getDefaultTitle(string $type, string $locale = 'ar'): string
    {
        if ($locale === 'en') {
            return match ($type) {
                self::TYPE_PRIVACY => 'Privacy policy and medical data protection',
                self::TYPE_REFUND => 'Cancellation and refund policy',
                self::TYPE_CONTACT => 'Contact us',
                self::TYPE_ABOUT => 'About the clinic',
                default => 'Terms, conditions and medical consent',
            };
        }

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
            // No made-up hours: until the clinic writes its own, the page shows the branch schedules.
            'working_hours' => '',
            'google_maps_url' => $branch?->google_maps_url ?? '',
        ];
    }

    /**
     * Default content for a new clinic: the admin's text (admin → app content) when set,
     * otherwise the built-in text.
     */
    public static function getDefaultContent(string $type, ?Clinic $clinic = null, string $locale = 'ar'): string
    {
        // A clinic that wrote its own description keeps it as its About text.
        $hasOwnBio = $type === self::TYPE_ABOUT && trim((string) ($clinic?->description ?? '')) !== '';
        if (! $hasOwnBio) {
            $isEnglish = $locale === 'en' && $clinic && method_exists($clinic, 'localized');
            $custom = \App\Services\AppContentService::clinicText(
                "clinic_default_{$type}",
                $locale,
                ($isEnglish ? $clinic->localized('name') : null) ?: ($clinic?->name ?? ''),
                ($isEnglish ? $clinic->localized('doctor_name') : null) ?: ($clinic?->doctor_name ?? '')
            );
            if ($custom !== null) {
                return $custom;
            }
        }

        return static::builtInContent($type, $clinic, $locale);
    }

    /**
     * Built-in content template in professional Arabic (English via defaultContentEnglish).
     */
    public static function builtInContent(string $type, ?Clinic $clinic = null, string $locale = 'ar'): string
    {
        if ($locale === 'en') {
            return static::defaultContentEnglish($type, $clinic);
        }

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
     * The built-in texts in English, shown to English visitors while the clinic keeps the
     * built-in Arabic text and has not written its own English version.
     */
    protected static function defaultContentEnglish(string $type, ?Clinic $clinic): string
    {
        $clinicName = ($clinic && method_exists($clinic, 'localized') ? $clinic->localized('name') : null) ?: ($clinic?->name ?? 'the clinic');
        $doctorName = ($clinic && method_exists($clinic, 'localized') ? $clinic->localized('doctor_name') : null) ?: ($clinic?->doctor_name ?? 'the clinic doctor');

        if ($type === self::TYPE_PRIVACY) {
            return "Welcome to {$clinicName}, supervised by {$doctorName}.\n\n"
                . "1. Privacy and security of health data:\n"
                . "The clinic protects and encrypts your medical file, lab results, tests and prescriptions to high privacy and medical security standards. Your information is not shared with anyone outside without your explicit consent.\n\n"
                . "2. Collecting and using data:\n"
                . "We collect your contact details and medical history to organise your care and to remind you of appointments and medication doses.\n\n"
                . "3. Payment security:\n"
                . "All online payments go through encrypted, secure bank payment gateways. The clinic does not store any card details.\n\n"
                . "4. Patient rights:\n"
                . "You can view your medical record and update your personal details at any time from your clinic account.";
        }

        if ($type === self::TYPE_REFUND) {
            return "Cancellation and refund policy at {$clinicName}, supervised by {$doctorName}.\n\n"
                . "1. Cancelling before the appointment:\n"
                . "You can cancel or reschedule in the app within the notice period set by the clinic before your appointment to get a full refund.\n\n"
                . "2. Refunds for online payments:\n"
                . "When a refund is approved for a card or e-wallet payment (Paymob), the amount goes back to the same payment method within 5 to 14 business days, depending on your bank.\n\n"
                . "3. Cash payments at the clinic:\n"
                . "Cash payments are refunded directly at the clinic reception with the payment receipt or booking code.\n\n"
                . "4. Cancellation by the clinic:\n"
                . "If the doctor cancels or the clinic cancels for an emergency, you can get a full refund straight away or choose the nearest available time at no extra cost.";
        }

        if ($type === self::TYPE_CONTACT) {
            return "The team at {$clinicName}, supervised by {$doctorName}, is happy to receive your questions, feedback and bookings during working hours through the contact options below.";
        }

        if ($type === self::TYPE_ABOUT) {
            $bio = trim((string) (($clinic && method_exists($clinic, 'localized') ? $clinic->localized('description') : null) ?? ''));
            if ($bio !== '') {
                return $bio;
            }

            return "Welcome to {$clinicName}, supervised by {$doctorName}.\n\n"
                . "We offer complete medical care that combines clinical experience with modern digital tools, so you can follow your health easily and safely.\n\n"
                . "Our vision:\n"
                . "A comfortable, reliable care experience, from easy booking and live queue tracking to electronic prescriptions and remote follow-up.\n\n"
                . "Our values:\n"
                . "Medical safety, patient privacy, clear prices and times, and high quality standards.";
        }

        return "Welcome to {$clinicName}, supervised by {$doctorName}.\n\n"
            . "1. Privacy of medical data:\n"
            . "The clinic protects and encrypts your health file, lab results and prescriptions to medical security standards. Your records are only shared with your consent or with approved insurance companies serving you.\n\n"
            . "2. Booking and appointment policy:\n"
            . "Please arrive 15 minutes before your appointment for check-in and initial vital signs. If you want to reschedule or cancel, please do it early so the time can go to patients on the waiting list.\n\n"
            . "3. Video consultations (Telehealth):\n"
            . "Video consultations are for follow-ups and reviewing test results. They are not a replacement for going to the nearest emergency room or calling an ambulance in an emergency.\n\n"
            . "4. Electronic prescriptions:\n"
            . "Electronic prescriptions issued through the platform are verified with a QR code. You are responsible for following the prescribed doses and follow-up visits.";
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
