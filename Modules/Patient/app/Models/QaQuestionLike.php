<?php

declare(strict_types=1);

namespace Modules\Patient\Models;

use Modules\Patient\Models\Patient;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaQuestionLike extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'qa_question_likes';

    protected $fillable = [
        'clinic_id',
        'question_id',
        'patient_id',
        'device_uuid',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(QaQuestion::class, 'question_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }
}
