<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;
use Modules\Patient\Models\QaQuestionLike;

class PatientQaService
{
    /**
     * Get Complete Doctor Q&A Screen Overview Data
     */
    public function getOverview(?int $patientId = null, ?string $deviceUuid = null, ?int $clinicId = null): array
    {
        $clinicId = $this->resolveClinicId($clinicId);
        $clinic = $clinicId ? Clinic::whereKey($clinicId)->where('status', 'active')->first() : null;
        $doctor = $clinic
            ? \Modules\Clinic\Models\ClinicStaff::where('clinic_id', $clinic->id)
                ->where('staff_type', 'doctor')
                ->where('is_active', true)
                ->first()
            : null;

        $totalAnswers = $clinic
            ? QaQuestion::published()->where('clinic_id', $clinic->id)->count()
            : 0;
        $patientsHelped = $clinic
            ? QaQuestion::published()->where('clinic_id', $clinic->id)->whereNotNull('patient_id')->distinct()->count('patient_id')
            : 0;

        $categories = $this->getCategoriesWithCounts($clinic?->id);
        $filters = [];
        if (request()->filled('question_id')) {
            $filters['question_id'] = (int) request()->query('question_id');
        }
        $faqs = $this->getFaqsList($filters, $patientId, $deviceUuid, $clinic?->id);

        return [
            'clinic_name' => $clinic && method_exists($clinic, 'localized') ? $clinic->localized('name') : $clinic?->name,
            'doctor_name' => $doctor && method_exists($doctor, 'localized') ? $doctor->localized('name') : $doctor?->name,
            'specialty' => $doctor && method_exists($doctor, 'localized') ? $doctor->localized('specialty') : $doctor?->specialty,
            'avatar' => $doctor?->avatar_url ?? ($clinic?->logo ? asset('storage/'.$clinic->logo) : asset('images/default-doctor.svg')),
            'badge' => null,
            'stats' => [
                'total_answers' => (string) $totalAnswers,
                'patients_helped' => (string) $patientsHelped,
            ],
            'categories' => $categories,
            'faqs' => $faqs,
        ];
    }

    /**
     * Get Categories with Published Question Counts
     */
    public function getCategoriesWithCounts(?int $clinicId = null): array
    {
        $clinicId = $this->resolveClinicId($clinicId);
        $dbCategories = QaCategory::active()
            ->where('clinic_id', $clinicId ?? 0)
            ->withCount(['publishedQuestions' => fn ($query) => $query->where('clinic_id', $clinicId ?? 0)])
            ->get();

        $totalCount = $clinicId
            ? QaQuestion::published()->where('clinic_id', $clinicId)->count()
            : 0;

        $categories = [
            [
                'id' => 'all',
                'slug' => 'all',
                'name' => __('mobile.backend.common.all'),
                'icon' => 'apps',
                'count' => $totalCount,
            ],
        ];

        foreach ($dbCategories as $cat) {
            $categories[] = [
                'id' => $cat->slug,
                'db_id' => $cat->id,
                'slug' => $cat->slug,
                'name' => method_exists($cat, 'localized') ? $cat->localized('name') : $cat->name,
                'name_en' => $cat->name_en ?? null,
                'icon' => $cat->icon ?: 'quiz',
                'count' => $cat->published_questions_count,
            ];
        }

        return $categories;
    }

    /**
     * Get List of Formatted FAQs with Filter & Search Support
     */
    public function getFaqsList(array $filters = [], ?int $patientId = null, ?string $deviceUuid = null, ?int $clinicId = null): array
    {
        $clinicId = $this->resolveClinicId($clinicId);
        $query = QaQuestion::published()->where('clinic_id', $clinicId ?? 0)->with('category');

        if (! empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $query->categoryFilter($filters['category_id']);
        }

        if (! empty($filters['search']) || ! empty($filters['q'])) {
            $term = $filters['search'] ?? $filters['q'];
            $query->search($term);
        }

        $sort = $filters['sort'] ?? 'latest';
        match ($sort) {
            'popular' => $query->orderByDesc('views_count'),
            'likes' => $query->orderByDesc('likes_count'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $questions = $query->get();

        if ($patientId) {
            // The patient's own questions missing from the public list: waiting, declined or answered privately.
            $myQuestions = QaQuestion::where('clinic_id', $clinicId ?? 0)
                ->where('patient_id', $patientId)
                ->where(fn ($own) => $own->where('status', '!=', 'answered')->orWhere('is_published', false))
                ->with('category')
                ->orderBy('created_at')
                ->get();
            foreach ($myQuestions as $myQ) {
                if (! $questions->contains('id', $myQ->id)) {
                    $questions->prepend($myQ);
                }
            }
        }
        if (! empty($filters['question_id'])) {
            // A direct link opens a published answer or the patient's own question, never another patient's.
            $specificQ = QaQuestion::where('id', (int) $filters['question_id'])
                ->where('clinic_id', $clinicId ?? 0)
                ->where(function ($visible) use ($patientId) {
                    $visible->where(fn ($published) => $published->where('is_published', true)->where('status', 'answered'));
                    if ($patientId) {
                        $visible->orWhere('patient_id', $patientId);
                    }
                })
                ->with('category')
                ->first();
            if ($specificQ) {
                $questions = $questions->reject(fn ($q) => $q->id === $specificQ->id)->prepend($specificQ)->values();
            }
        }

        $likedQuestionIds = $this->getLikedQuestionIds($questions->pluck('id')->toArray(), $patientId, $deviceUuid);

        return $questions->map(function (QaQuestion $q) use ($likedQuestionIds, $patientId) {
            return $this->formatFaqItem($q, in_array($q->id, $likedQuestionIds, true), $patientId);
        })->toArray();
    }

    /**
     * Get Paginated FAQs for Mobile API
     */
    public function getPaginatedFaqs(array $filters = [], int $perPage = 10, ?int $patientId = null, ?string $deviceUuid = null, ?int $clinicId = null): LengthAwarePaginator
    {
        $clinicId = $this->resolveClinicId($clinicId);
        $query = QaQuestion::published()->where('clinic_id', $clinicId ?? 0)->with('category');

        if (! empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $query->categoryFilter($filters['category_id']);
        }

        if (! empty($filters['search']) || ! empty($filters['q'])) {
            $term = $filters['search'] ?? $filters['q'];
            $query->search($term);
        }

        $sort = $filters['sort'] ?? 'latest';
        match ($sort) {
            'popular' => $query->orderByDesc('views_count'),
            'likes' => $query->orderByDesc('likes_count'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate($perPage);
        $likedQuestionIds = $this->getLikedQuestionIds($paginator->pluck('id')->toArray(), $patientId, $deviceUuid);

        $paginator->getCollection()->transform(function (QaQuestion $q) use ($likedQuestionIds) {
            return $this->formatFaqItem($q, in_array($q->id, $likedQuestionIds, true));
        });

        return $paginator;
    }

    /**
     * Patient Submits a Question to the Doctor
     */
    public function submitPatientQuestion(array $data, ?int $patientId = null, ?int $clinicId = null): QaQuestion
    {
        abort_unless($patientId, 401, __('يجب تسجيل الدخول بحساب مريض.'));
        $clinicId = $this->resolveClinicId($clinicId);
        $clinic = $clinicId ? Clinic::whereKey($clinicId)->where('status', 'active')->first() : null;
        abort_unless($clinic, 422, __('لا توجد عيادة نشطة مرتبطة بهذا الحساب.'));

        $categoryId = null;
        if (! empty($data['category_id'])) {
            if (is_numeric($data['category_id'])) {
                $categoryId = QaCategory::where('clinic_id', $clinic->id)
                    ->whereKey((int) $data['category_id'])
                    ->value('id');
            } else {
                $cat = QaCategory::where('clinic_id', $clinic->id)
                    ->where(fn ($query) => $query->where('slug', $data['category_id'])->orWhere('name', $data['category_id']))
                    ->first();
                $categoryId = $cat?->id;
            }
        }

        if (! $categoryId && ! empty($data['ask_category'])) {
            $cat = QaCategory::where('clinic_id', $clinic->id)
                ->where('name', 'LIKE', '%'.$data['ask_category'].'%')
                ->first();
            $categoryId = $cat?->id;
        }

        return QaQuestion::create([
            'clinic_id' => $clinic?->id,
            'doctor_id' => $clinic?->staff()->where('staff_type', 'doctor')->value('id'),
            'patient_id' => $patientId,
            'category_id' => $categoryId,
            'question' => $data['question'] ?? $data['title'],
            'details' => $data['details'] ?? ($data['description'] ?? null),
            'status' => 'pending',
            'is_published' => false,
            'is_anonymous' => $data['is_anonymous'] ?? true,
            'views_count' => 0,
            'likes_count' => 0,
            'shares_count' => 0,
        ]);
    }

    /**
     * Toggle Like on FAQ Item
     */
    public function toggleLike(int $questionId, ?int $patientId = null, ?string $deviceUuid = null, ?int $clinicId = null): array
    {
        $clinicId = $this->resolveClinicId($clinicId);
        $question = QaQuestion::where('clinic_id', $clinicId ?? 0)->findOrFail($questionId);

        $likeQuery = QaQuestionLike::where('question_id', $questionId);

        if ($patientId) {
            $likeQuery->where('patient_id', $patientId);
        } elseif ($deviceUuid) {
            $likeQuery->where('device_uuid', $deviceUuid);
        } else {
            $deviceUuid = session()->getId();
            $likeQuery->where('device_uuid', $deviceUuid);
        }

        $existing = $likeQuery->first();

        if ($existing) {
            $existing->delete();
            $question->decrement('likes_count');
            $isLiked = false;
        } else {
            QaQuestionLike::create([
                'question_id' => $questionId,
                'patient_id' => $patientId,
                'device_uuid' => $deviceUuid,
            ]);
            $question->increment('likes_count');
            $isLiked = true;
        }

        return [
            'question_id' => $questionId,
            'is_liked' => $isLiked,
            'likes_count' => (int) $question->fresh()->likes_count,
        ];
    }

    /**
     * Increment View Count
     */
    public function incrementView(int $questionId, ?int $clinicId = null): int
    {
        $clinicId = $this->resolveClinicId($clinicId);
        $question = QaQuestion::where('clinic_id', $clinicId ?? 0)->findOrFail($questionId);
        $question->increment('views_count');

        return (int) $question->views_count;
    }

    /**
     * Get Questions Submitted by Specific Patient
     */
    public function getPatientQuestions(int $patientId, ?int $clinicId = null): array
    {
        $clinicId = $this->resolveClinicId($clinicId);
        return QaQuestion::where('clinic_id', $clinicId ?? 0)
            ->where('patient_id', $patientId)
            ->with('category')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (QaQuestion $q) {
                return [
                    'id' => $q->id,
                    'category' => $q->category
                        ? (method_exists($q->category, 'localized') ? $q->category->localized('name') : $q->category->name)
                        : __('mobile.backend.common.not_specified'),
                    'question' => $q->localized('question'),
                    'details' => $q->localized('details'),
                    'answer' => $q->localized('answer'),
                    'doctor_note' => $q->localized('doctor_note'),
                    'status' => $q->status,
                    'status_label' => match ($q->status) {
                        'answered' => __('تم الرد من الطبيب'),
                        'rejected' => __('معتذر عن الإجابة'),
                        default => __('قيد المراجعة لدى الطبيب'),
                    },
                    'created_at' => $q->created_at?->diffForHumans() ?? '',
                    'published_at' => $q->published_at?->diffForHumans() ?? null,
                ];
            })
            ->toArray();
    }

    /**
     * Helper to retrieve liked question IDs
     */
    protected function getLikedQuestionIds(array $questionIds, ?int $patientId = null, ?string $deviceUuid = null): array
    {
        if (empty($questionIds)) {
            return [];
        }

        $query = QaQuestionLike::whereIn('question_id', $questionIds);

        if ($patientId) {
            $query->where('patient_id', $patientId);
        } elseif ($deviceUuid) {
            $query->where('device_uuid', $deviceUuid);
        } else {
            $deviceUuid = session()->getId();
            $query->where('device_uuid', $deviceUuid);
        }

        return $query->pluck('question_id')->toArray();
    }

    private function resolveClinicId(?int $clinicId = null): ?int
    {
        $user = auth('patient')->user() ?? request()->user();
        if ($user instanceof Patient) {
            $clinicId = $user->clinic_id ? (int) $user->clinic_id : null;
        } elseif (function_exists('tenant') && tenant()) {
            $clinicId = (int) tenant()->id;
        } elseif (! $clinicId) {
            $candidate = session('active_clinic_id') ?? request()->cookie('active_clinic_id') ?? request()->query('clinic_id');
            $clinicId = is_scalar($candidate) && preg_match('/^[1-9][0-9]*$/', (string) $candidate)
                ? (int) $candidate
                : null;
        }

        return $clinicId && Clinic::whereKey($clinicId)->where('status', 'active')->exists()
            ? (int) $clinicId
            : null;
    }

    /**
     * Format FAQ Item
     */
    public function formatFaqItem(QaQuestion $q, bool $isLiked = false, ?int $patientId = null): array
    {
        $viewsFormatted = $q->views_count >= 1000
            ? round($q->views_count / 1000, 1).'K'
            : (string) $q->views_count;

        return [
            'id' => $q->id,
            'category_id' => $q->category?->slug ?? 'all',
            'category_name' => $q->category
                ? (method_exists($q->category, 'localized') ? $q->category->localized('name') : $q->category->name)
                : __('mobile.backend.common.not_specified'),
            'q' => $q->localized('question'),
            'preview' => mb_substr(strip_tags((string) $q->localized('answer')), 0, 80).'...',
            'a' => $q->localized('answer') ?? '',
            'doctor_note' => $q->localized('doctor_note'),
            'views' => $viewsFormatted,
            'views_count' => $q->views_count,
            'likes' => $q->likes_count,
            'is_liked' => $isLiked,
            'date' => $q->published_at ? $q->published_at->diffForHumans() : $q->created_at->diffForHumans(),
            'tags' => $q->localized('tags') ?: [],
            // pending: the doctor has not replied yet; rejected: the doctor declined to answer.
            'status' => $q->status,
            'is_published' => (bool) $q->is_published,
            'is_mine' => $patientId !== null && (int) $q->patient_id === $patientId,
            'rejection_reason' => $q->status === 'rejected' ? $q->moderation_reason : null,
        ];
    }
}
