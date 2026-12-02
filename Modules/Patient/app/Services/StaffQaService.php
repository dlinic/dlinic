<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Patient\Models\QaQuestion;

class StaffQaService
{
    public function pending(?int $clinicId, int $perPage): LengthAwarePaginator
    {
        return QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->where('status', 'pending')
            ->with(['patient', 'category'])
            ->latest()
            ->paginate($perPage);
    }

    public function faqs(?int $clinicId, ?string $search, ?string $categoryId, int $perPage): LengthAwarePaginator
    {
        return QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->where('status', 'answered')
            ->where('is_published', true)
            ->with('category')
            ->search($search)
            ->categoryFilter($categoryId)
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function findPending(int $id, ?int $clinicId): ?QaQuestion
    {
        return QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->whereKey($id)
            ->where('status', 'pending')
            ->first();
    }

    public function reply(QaQuestion $question, string $answer, bool $publish, ?int $staffId, array $extra = []): QaQuestion
    {
        $updates = [
            'answer' => $answer,
            'status' => 'answered',
            'is_published' => $publish,
            'published_at' => $publish ? now() : null,
            'doctor_id' => $staffId ?? $question->doctor_id,
        ];
        $updates += $this->localizedUpdatePayload($extra);

        $question->update($updates);
        $question->refresh();

        if ($question->patient_id) {
            try {
                MobilePatientNotification::create([
                    'clinic_id' => $question->clinic_id,
                    'patient_id' => $question->patient_id,
                    'type' => 'qa_reply',
                    'reference_type' => 'qa_question',
                    'reference_id' => $question->id,
                    'title' => 'تم الرد على استشارتك الطبية',
                    'message' => 'قام الطبيب بالرد على سؤالك: '.Str::limit($question->question, 60),
                    'action_url' => '/mobile/telehealth/qa',
                    'action_label' => 'عرض الإجابة',
                    'icon' => 'medical_services',
                    'color' => 'emerald',
                ]);
            } catch (\Throwable $e) {
                Log::warning('Failed to dispatch QA reply notification: '.$e->getMessage());
            }
        }

        return $question->load(['patient', 'category']);
    }

    public function createFaq(?int $clinicId, ?int $staffId, array $data): QaQuestion
    {
        $faq = QaQuestion::create([
            'clinic_id' => $clinicId,
            'doctor_id' => $staffId,
            'category_id' => $data['category_id'] ?? null,
            'question' => $data['question'],
            'question_en' => \App\Support\LocalizationSanitizer::nullableString($data['question_en'] ?? null),
            'details_en' => \App\Support\LocalizationSanitizer::nullableString($data['details_en'] ?? null),
            'answer' => $data['answer'],
            'answer_en' => \App\Support\LocalizationSanitizer::nullableString($data['answer_en'] ?? null),
            'doctor_note_en' => \App\Support\LocalizationSanitizer::nullableString($data['doctor_note_en'] ?? null),
            'tags_en' => $this->normalizeLocalizedList($data['tags_en'] ?? null),
            'status' => 'answered',
            'is_published' => true,
            'is_anonymous' => true,
            'published_at' => now(),
            'views_count' => 0,
            'likes_count' => 0,
        ]);

        return $faq->load('category');
    }

    public function find(int $id, ?int $clinicId): ?QaQuestion
    {
        return QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->whereKey($id)
            ->first();
    }

    public function togglePublish(QaQuestion $question, bool $isPublished): QaQuestion
    {
        $question->update([
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($question->published_at ?? now()) : null,
        ]);

        return $question->fresh();
    }

    public function updateAnswer(QaQuestion $question, string $answer, array $extra = []): QaQuestion
    {
        $updates = ['answer' => $answer] + $this->localizedUpdatePayload($extra);
        $question->update($updates);

        return $question->fresh(['patient', 'category']);
    }

    /**
     * Build a non-destructive update payload for optional localized QA fields.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function localizedUpdatePayload(array $extra): array
    {
        $payload = [];

        foreach (['answer_en', 'doctor_note_en'] as $key) {
            if (array_key_exists($key, $extra)) {
                $payload[$key] = \App\Support\LocalizationSanitizer::nullableString(
                    is_scalar($extra[$key]) ? (string) $extra[$key] : null
                );
            }
        }

        if (array_key_exists('tags_en', $extra)) {
            $payload['tags_en'] = $this->normalizeLocalizedList($extra['tags_en']);
        }

        return $payload;
    }

    /**
     * Normalize an optional localized list from an array or newline-separated string.
     *
     * @return array<int|string, mixed>|null
     */
    private function normalizeLocalizedList(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = preg_split('/\R+/u', $value) ?: [];
        }

        return is_array($value) ? \App\Support\LocalizationSanitizer::nullableArray($value) : null;
    }
}
