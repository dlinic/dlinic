<?php

declare(strict_types=1);

namespace Modules\Patient\Services;

use App\Models\Clinic;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;
use Modules\Patient\Models\QaQuestionLike;
use Illuminate\Pagination\LengthAwarePaginator;

class PatientQaService
{
    /**
     * Get Complete Doctor Q&A Screen Overview Data
     */
    public function getOverview(?int $patientId = null, ?string $deviceUuid = null): array
    {
        $clinic = function_exists('tenant') && tenant() ? tenant() : Clinic::first();
        $doctorName = $clinic?->doctor_name ?? 'د. أحمد خليل';
        $specialty = $clinic?->description ?? 'استشاري أمراض القلب والقسطرة التداخلية';
        $avatar = $clinic?->logo 
            ? asset('storage/' . $clinic->logo) 
            : 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=400&auto=format&fit=crop&q=80';

        $categories = $this->getCategoriesWithCounts();
        $totalPublishedCount = QaQuestion::published()->count();
        $totalLikes = (int) QaQuestion::published()->sum('likes_count');

        $faqs = $this->getFaqsList([], $patientId, $deviceUuid);

        return [
            'doctor_name' => $doctorName,
            'specialty'   => $specialty,
            'avatar'      => $avatar,
            'badge'       => 'موثق ومعتمد طبياً',
            'stats'       => [
                'total_answers'   => (string) $totalPublishedCount,
                'patients_helped' => number_format($totalLikes + 1250) . '+',
                'avg_response'    => 'أقل من ساعتين',
            ],
            'categories'  => $categories,
            'faqs'        => $faqs,
        ];
    }

    /**
     * Get Categories with Published Question Counts
     */
    public function getCategoriesWithCounts(): array
    {
        $dbCategories = QaCategory::active()
            ->withCount(['publishedQuestions'])
            ->get();

        $totalCount = QaQuestion::published()->count();

        $categories = [
            [
                'id'    => 'all',
                'slug'  => 'all',
                'name'  => 'الكل',
                'icon'  => 'apps',
                'count' => $totalCount,
            ]
        ];

        foreach ($dbCategories as $cat) {
            $categories[] = [
                'id'    => $cat->slug,
                'db_id' => $cat->id,
                'slug'  => $cat->slug,
                'name'  => $cat->name,
                'icon'  => $cat->icon ?: 'quiz',
                'count' => $cat->published_questions_count,
            ];
        }

        return $categories;
    }

    /**
     * Get List of Formatted FAQs with Filter & Search Support
     */
    public function getFaqsList(array $filters = [], ?int $patientId = null, ?string $deviceUuid = null): array
    {
        $query = QaQuestion::published()->with('category');

        if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $query->categoryFilter($filters['category_id']);
        }

        if (!empty($filters['search']) || !empty($filters['q'])) {
            $term = $filters['search'] ?? $filters['q'];
            $query->search($term);
        }

        $sort = $filters['sort'] ?? 'latest';
        match ($sort) {
            'popular' => $query->orderByDesc('views_count'),
            'likes'   => $query->orderByDesc('likes_count'),
            default   => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $questions = $query->get();
        $likedQuestionIds = $this->getLikedQuestionIds($questions->pluck('id')->toArray(), $patientId, $deviceUuid);

        return $questions->map(function (QaQuestion $q) use ($likedQuestionIds) {
            return $this->formatFaqItem($q, in_array($q->id, $likedQuestionIds, true));
        })->toArray();
    }

    /**
     * Get Paginated FAQs for Mobile API
     */
    public function getPaginatedFaqs(array $filters = [], int $perPage = 10, ?int $patientId = null, ?string $deviceUuid = null): LengthAwarePaginator
    {
        $query = QaQuestion::published()->with('category');

        if (!empty($filters['category_id']) && $filters['category_id'] !== 'all') {
            $query->categoryFilter($filters['category_id']);
        }

        if (!empty($filters['search']) || !empty($filters['q'])) {
            $term = $filters['search'] ?? $filters['q'];
            $query->search($term);
        }

        $sort = $filters['sort'] ?? 'latest';
        match ($sort) {
            'popular' => $query->orderByDesc('views_count'),
            'likes'   => $query->orderByDesc('likes_count'),
            default   => $query->orderByDesc('published_at')->orderByDesc('id'),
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
    public function submitPatientQuestion(array $data, ?int $patientId = null): QaQuestion
    {
        $clinic = function_exists('tenant') && tenant() ? tenant() : Clinic::first();

        $categoryId = null;
        if (!empty($data['category_id'])) {
            if (is_numeric($data['category_id'])) {
                $categoryId = (int) $data['category_id'];
            } else {
                $cat = QaCategory::where('slug', $data['category_id'])
                    ->orWhere('name', $data['category_id'])
                    ->first();
                $categoryId = $cat?->id;
            }
        }

        if (!$categoryId && !empty($data['ask_category'])) {
            $cat = QaCategory::where('name', 'LIKE', '%' . $data['ask_category'] . '%')->first();
            $categoryId = $cat?->id;
        }

        return QaQuestion::create([
            'clinic_id'    => $clinic?->id,
            'doctor_id'    => $clinic?->user_id,
            'patient_id'   => $patientId,
            'category_id'  => $categoryId,
            'question'     => $data['question'] ?? $data['title'],
            'details'      => $data['details'] ?? ($data['description'] ?? null),
            'status'       => 'pending',
            'is_published' => false,
            'is_anonymous' => $data['is_anonymous'] ?? true,
            'views_count'  => 0,
            'likes_count'  => 0,
            'shares_count' => 0,
        ]);
    }

    /**
     * Toggle Like on FAQ Item
     */
    public function toggleLike(int $questionId, ?int $patientId = null, ?string $deviceUuid = null): array
    {
        $question = QaQuestion::findOrFail($questionId);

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
                'patient_id'  => $patientId,
                'device_uuid' => $deviceUuid,
            ]);
            $question->increment('likes_count');
            $isLiked = true;
        }

        return [
            'question_id' => $questionId,
            'is_liked'    => $isLiked,
            'likes_count' => (int) $question->fresh()->likes_count,
        ];
    }

    /**
     * Increment View Count
     */
    public function incrementView(int $questionId): int
    {
        $question = QaQuestion::findOrFail($questionId);
        $question->increment('views_count');
        return (int) $question->views_count;
    }

    /**
     * Get Questions Submitted by Specific Patient
     */
    public function getPatientQuestions(int $patientId): array
    {
        return QaQuestion::where('patient_id', $patientId)
            ->with('category')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (QaQuestion $q) {
                return [
                    'id'           => $q->id,
                    'category'     => $q->category?->name ?? 'عام',
                    'question'     => $q->question,
                    'details'      => $q->details,
                    'answer'       => $q->answer,
                    'doctor_note'  => $q->doctor_note,
                    'status'       => $q->status,
                    'status_label' => match ($q->status) {
                        'answered' => 'تم الرد من الطبيب',
                        'rejected' => 'معتذر عن الإجابة',
                        default    => 'قيد المراجعة لدى الطبيب',
                    },
                    'created_at'   => $q->created_at?->diffForHumans() ?? '',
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

    /**
     * Format FAQ Item
     */
    public function formatFaqItem(QaQuestion $q, bool $isLiked = false): array
    {
        $viewsFormatted = $q->views_count >= 1000
            ? round($q->views_count / 1000, 1) . 'K'
            : (string) $q->views_count;

        return [
            'id'            => $q->id,
            'category_id'   => $q->category?->slug ?? 'all',
            'category_name' => $q->category?->name ?? 'عام',
            'q'             => $q->question,
            'preview'       => mb_substr(strip_tags((string) $q->answer), 0, 80) . '...',
            'a'             => $q->answer ?? '',
            'doctor_note'   => $q->doctor_note,
            'views'         => $viewsFormatted,
            'views_count'   => $q->views_count,
            'likes'         => $q->likes_count,
            'is_liked'      => $isLiked,
            'date'          => $q->published_at ? $q->published_at->diffForHumans() : $q->created_at->diffForHumans(),
            'tags'          => $q->tags ?: [],
        ];
    }
}
