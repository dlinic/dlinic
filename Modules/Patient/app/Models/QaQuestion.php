<?php

declare(strict_types=1);

namespace Modules\Patient\Models;

use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaQuestion extends Model
{
    use BelongsToTenant, HasFactory, HasLocalizedAttributes;

    protected $table = 'qa_questions';

    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'patient_id',
        'category_id',
        'question',
        'question_en',
        'details',
        'details_en',
        'answer',
        'answer_en',
        'doctor_note',
        'doctor_note_en',
        'tags',
        'tags_en',
        'status',
        'is_published',
        'is_anonymous',
        'moderation_reason',
        'views_count',
        'likes_count',
        'shares_count',
        'published_at',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['question', 'details', 'answer', 'doctor_note', 'tags'];

    protected $casts = [
        'tags' => 'array',
        'tags_en' => 'array',
        'is_published' => 'boolean',
        'is_anonymous' => 'boolean',
        'views_count' => 'integer',
        'likes_count' => 'integer',
        'shares_count' => 'integer',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \Modules\ClinicVideo\Services\ContentModerationService::forgetStatsCache();
        });

        static::deleted(static function (): void {
            \Modules\ClinicVideo\Services\ContentModerationService::forgetStatsCache();
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(QaCategory::class, 'category_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(QaQuestionLike::class, 'question_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('status', 'answered');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function ($q) use ($term) {
            $q->where('question', 'LIKE', "%{$term}%")
                ->orWhere('question_en', 'LIKE', "%{$term}%")
                ->orWhere('details', 'LIKE', "%{$term}%")
                ->orWhere('details_en', 'LIKE', "%{$term}%")
                ->orWhere('answer', 'LIKE', "%{$term}%")
                ->orWhere('answer_en', 'LIKE', "%{$term}%")
                ->orWhere('doctor_note', 'LIKE', "%{$term}%")
                ->orWhere('doctor_note_en', 'LIKE', "%{$term}%")
                ->orWhere('tags', 'LIKE', "%{$term}%")
                ->orWhere('tags_en', 'LIKE', "%{$term}%");
        });
    }

    public function scopeCategoryFilter(Builder $query, ?string $category): Builder
    {
        if (empty($category) || $category === 'all') {
            return $query;
        }

        if (is_numeric($category)) {
            return $query->where('category_id', (int) $category);
        }

        return $query->whereHas('category', function ($q) use ($category) {
            $q->where('slug', $category)->orWhere('name', $category);
        });
    }
}
