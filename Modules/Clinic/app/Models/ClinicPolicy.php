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
    public const TYPE_PRIVACY = 'privacy';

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
        'updated_by_staff_id',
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
     * Default title helper based on type.
     */
    public static function getDefaultTitle(string $type): string
    {
        return $type === self::TYPE_PRIVACY
            ? 'سياسة الخصوصية وحماية البيانات الطبية'
            : 'الشروط والأحكام والموافقة الطبية';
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
        return static::withoutGlobalScopes()->firstOrCreate(
            [
                'clinic_id' => $clinicId,
                'type'      => $type,
            ],
            [
                'title'     => static::getDefaultTitle($type),
                'content'   => static::getDefaultContent($type, $clinic),
            ]
        );
    }
}
