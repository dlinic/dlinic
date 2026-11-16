<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Patient\Models\QaCategory;
use Modules\Patient\Models\QaQuestion;

class StaffQaController extends Controller
{
    use ResolvesActingClinicContext;

    protected function getClinicId(Request $request): ?int
    {
        $user = $request->user();
        if ($user) {
            return $this->resolveActingClinicId($request, $user);
        }
        $header = $request->header('X-Clinic-ID') ?? $request->input('clinic_id');
        return $header ? (int) $header : tenant_id();
    }

    protected function authorizeStaff(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user instanceof \Modules\Clinic\Models\ClinicStaff) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء. هذا المسار مخصص للطاقم الطبي فقط.',
            ], 403);
        }
        $staff = $user;
        if (! $staff->is_active) {
            return response()->json(['success' => false, 'message' => 'حساب الطاقم غير نشط.'], 403);
        }
        if ($staff->staff_type !== 'doctor') {
            $hasPermission = $staff->role?->permissions()
                ->where('key', 'manage_chat')
                ->where('is_active', true)
                ->exists() ?? false;
            if (! $hasPermission) {
                return response()->json(['success' => false, 'message' => 'ليس لديك صلاحية إدارة الاستشارات والأسئلة الطبية.'], 403);
            }
        }
        return null;
    }

    /**
     * 1. List pending patient questions waiting for doctor reply
     * GET /api/v1/staff/qa/pending
     */
    public function pending(Request $request): JsonResponse
    {
        if ($authError = $this->authorizeStaff($request)) {
            return $authError;
        }

        $clinicId = $this->getClinicId($request);

        $query = QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->where('status', 'pending')
            ->with(['patient', 'category'])
            ->latest();

        $questions = $query->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $questions->items(),
            'meta' => [
                'current_page' => $questions->currentPage(),
                'last_page' => $questions->lastPage(),
                'total' => $questions->total(),
                'per_page' => $questions->perPage(),
            ],
        ]);
    }

    /**
     * 2. List published FAQs
     * GET /api/v1/staff/qa/faqs
     */
    public function faqs(Request $request): JsonResponse
    {
        if ($authError = $this->authorizeStaff($request)) {
            return $authError;
        }

        $clinicId = $this->getClinicId($request);

        $query = QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->where('status', 'answered')
            ->where('is_published', true)
            ->with('category')
            ->search($request->query('search'))
            ->categoryFilter($request->query('category_id'))
            ->latest('published_at');

        $faqs = $query->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $faqs->items(),
            'meta' => [
                'current_page' => $faqs->currentPage(),
                'last_page' => $faqs->lastPage(),
                'total' => $faqs->total(),
                'per_page' => $faqs->perPage(),
            ],
        ]);
    }

    /**
     * 3. Submit doctor answer & update status to 'answered'
     * POST /api/v1/staff/qa/{id}/reply
     */
    public function reply(Request $request, int $id): JsonResponse
    {
        if ($authError = $this->authorizeStaff($request)) {
            return $authError;
        }

        $clinicId = $this->getClinicId($request);

        $validator = Validator::make($request->all(), [
            'answer' => 'required|string|max:2000',
            'publish' => 'sometimes|boolean',
        ], [
            'answer.required' => 'يرجى كتابة نص الإجابة الطبية.',
            'answer.max' => 'يجب ألا تتجاوز الإجابة 2000 حرف.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $question = QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->whereKey($id)
            ->where('status', 'pending')
            ->first();

        if (! $question) {
            return response()->json([
                'success' => false,
                'message' => 'السؤال غير موجود أو تمت الإجابة عليه مسبقاً.',
            ], 404);
        }

        $publish = $request->boolean('publish', true);
        $staffUser = $request->user();

        $question->update([
            'answer' => $request->input('answer'),
            'status' => 'answered',
            'is_published' => $publish,
            'published_at' => $publish ? now() : null,
            'doctor_id' => $staffUser?->id ?? $question->doctor_id,
        ]);

        // Send patient notification
        if ($question->patient_id) {
            try {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $question->clinic_id,
                    'patient_id' => $question->patient_id,
                    'type' => 'qa_reply',
                    'reference_type' => 'qa_question',
                    'reference_id' => $question->id,
                    'title' => 'تم الرد على استشارتك الطبية',
                    'message' => 'قام الطبيب بالرد على سؤالك: ' . \Illuminate\Support\Str::limit($question->question, 60),
                    'action_url' => '/mobile/telehealth/qa',
                    'action_label' => 'عرض الإجابة',
                    'icon' => 'medical_services',
                    'color' => 'emerald',
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed to dispatch QA reply notification: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => $publish
                ? 'تم اعتماد الرد الطبي ونشره في بنك الأسئلة الشائعة بنجاح.'
                : 'تم اعتماد الرد الطبي وإرساله للمريض بنجاح.',
            'data' => $question->fresh(['patient', 'category']),
        ]);
    }

    /**
     * 4. Direct create a published FAQ from staff
     * POST /api/v1/staff/qa/faqs
     */
    public function storeFaq(Request $request): JsonResponse
    {
        if ($authError = $this->authorizeStaff($request)) {
            return $authError;
        }

        $clinicId = $this->getClinicId($request);

        $validator = Validator::make($request->all(), [
            'question' => 'required|string|max:500',
            'answer' => 'required|string|max:2000',
            'category_id' => 'nullable|integer',
        ], [
            'question.required' => 'صيغة السؤال الطبي مطلوبة.',
            'answer.required' => 'الإجابة والتوصية الطبية مطلوبة.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $staffUser = $request->user();

        $faq = QaQuestion::create([
            'clinic_id' => $clinicId,
            'doctor_id' => $staffUser?->id,
            'category_id' => $request->input('category_id'),
            'question' => $request->input('question'),
            'answer' => $request->input('answer'),
            'status' => 'answered',
            'is_published' => true,
            'is_anonymous' => true,
            'published_at' => now(),
            'views_count' => 0,
            'likes_count' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تمت إضافة السؤال الطبي ونشره بنجاح في بنك المعرفة.',
            'data' => $faq->fresh('category'),
        ], 201);
    }

    /**
     * 5. Toggle or update question publish status
     * PATCH /api/v1/staff/qa/{id}/publish
     */
    public function togglePublish(Request $request, int $id): JsonResponse
    {
        if ($authError = $this->authorizeStaff($request)) {
            return $authError;
        }

        $clinicId = $this->getClinicId($request);

        $question = QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->whereKey($id)
            ->first();

        if (! $question) {
            return response()->json([
                'success' => false,
                'message' => 'السؤال غير موجود.',
            ], 404);
        }

        $isPublished = $request->has('publish')
            ? $request->boolean('publish')
            : ! $question->is_published;

        $question->update([
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($question->published_at ?? now()) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => $isPublished
                ? 'تم نشر السؤال في بنك الأسئلة الشائعة.'
                : 'تم إخفاء السؤال من بنك الأسئلة الشائعة.',
            'data' => [
                'id' => $question->id,
                'is_published' => $question->is_published,
                'published_at' => $question->published_at,
            ],
        ]);
    }

    /**
     * 6. Update doctor answer on question
     * PATCH /api/v1/staff/qa/{id}/answer
     */
    public function updateAnswer(Request $request, int $id): JsonResponse
    {
        if ($authError = $this->authorizeStaff($request)) {
            return $authError;
        }

        $clinicId = $this->getClinicId($request);

        $validator = Validator::make($request->all(), [
            'answer' => 'required|string|max:2000',
        ], [
            'answer.required' => 'يرجى كتابة نص الإجابة الطبية.',
            'answer.max' => 'يجب ألا تتجاوز الإجابة 2000 حرف.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $question = QaQuestion::withoutGlobalScopes()
            ->when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
            ->whereKey($id)
            ->first();

        if (! $question) {
            return response()->json([
                'success' => false,
                'message' => 'السؤال غير موجود.',
            ], 404);
        }

        $question->update([
            'answer' => $request->input('answer'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تعديل الإجابة الطبية بنجاح.',
            'data' => $question->fresh(['patient', 'category']),
        ]);
    }
}
