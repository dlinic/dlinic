<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Patient\Services\PatientQaService;

class PatientQaController extends Controller
{
    use ResolvesActingClinicContext;

    public function __construct(
        protected PatientQaService $qaService
    ) {}

    /**
     * 1. Q&A Overview
     * GET /api/v1/patient/qa/overview
     */
    public function overview(Request $request): JsonResponse
    {
        $patientId = $this->resolvePatientId($request);
        $deviceUuid = $request->header('X-Device-UUID', $request->query('device_uuid', session()->getId()));
        $clinicId = $this->resolveClinicId($request);

        $data = $this->qaService->getOverview($patientId, $deviceUuid, $clinicId);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * 2. Categories with Question Counts
     * GET /api/v1/patient/qa/categories
     */
    public function categories(Request $request): JsonResponse
    {
        $categories = $this->qaService->getCategoriesWithCounts($this->resolveClinicId($request));

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * 3. Filter & Search FAQs
     * GET /api/v1/patient/qa/faqs
     */
    public function faqs(Request $request): JsonResponse
    {
        $patientId = $this->resolvePatientId($request);
        $deviceUuid = $request->header('X-Device-UUID', $request->query('device_uuid', session()->getId()));
        $clinicId = $this->resolveClinicId($request);

        $filters = [
            'category_id' => $request->query('category_id', 'all'),
            'search' => $request->query('search', $request->query('q')),
            'sort' => $request->query('sort', 'latest'),
        ];

        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        if ($request->boolean('paginate', false)) {
            $paginated = $this->qaService->getPaginatedFaqs($filters, $perPage, $patientId, $deviceUuid, $clinicId);

            return response()->json([
                'success' => true,
                'data' => $paginated->items(),
                'meta' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page' => $paginated->lastPage(),
                    'total' => $paginated->total(),
                    'per_page' => $paginated->perPage(),
                ],
            ]);
        }

        $faqs = $this->qaService->getFaqsList($filters, $patientId, $deviceUuid, $clinicId);

        return response()->json([
            'success' => true,
            'data' => $faqs,
            'count' => count($faqs),
        ]);
    }

    /**
     * 4. Patient Submits Question to Doctor
     * POST /api/v1/patient/qa/questions
     */
    public function submitQuestion(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required_without:question|string|min:5|max:255',
            'question' => 'sometimes|required_without:title|string|min:5|max:255',
            'details' => 'nullable|string|max:3000',
            'category_id' => 'nullable',
            'ask_category' => 'nullable|string',
            'is_anonymous' => 'nullable|boolean',
        ], [
            'title.required_without' => 'يرجى كتابة عنوان السؤال أو الاستشارة.',
            'question.required_without' => 'يرجى كتابة عنوان السؤال أو الاستشارة.',
            'title.min' => 'عنوان السؤال يجب أن يحتوي على 5 أحرف على الأقل.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $patientId = $this->resolvePatientId($request);
        if (! $patientId) {
            return response()->json(['success' => false, 'message' => 'يجب تسجيل الدخول بحساب مريض.'], 401);
        }
        $clinicId = $this->resolveClinicId($request);
        if (! $clinicId) {
            return response()->json(['success' => false, 'message' => 'لا توجد عيادة نشطة مرتبطة بهذا الحساب.'], 422);
        }

        $question = $this->qaService->submitPatientQuestion($validator->validated(), $patientId, $clinicId);

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال سؤالك إلى العيادة للمراجعة.',
            'data' => [
                'id' => $question->id,
                'question' => $question->question,
                'status' => $question->status,
                'created' => $question->created_at?->diffForHumans(),
            ],
        ], 201);
    }

    /**
     * 5. Toggle Like on FAQ
     * POST /api/v1/patient/qa/faqs/{id}/like
     */
    public function toggleLike(Request $request, int $id): JsonResponse
    {
        $patientId = $this->resolvePatientId($request);
        if (! $patientId) {
            return response()->json(['success' => false, 'message' => 'يجب تسجيل الدخول بحساب مريض.'], 401);
        }
        $deviceUuid = $request->header('X-Device-UUID', $request->input('device_uuid', session()->getId()));
        $clinicId = $this->resolveClinicId($request);

        $result = $this->qaService->toggleLike($id, $patientId, $deviceUuid, $clinicId);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * 6. Increment FAQ Views
     * POST /api/v1/patient/qa/faqs/{id}/view
     */
    public function incrementView(Request $request, int $id): JsonResponse
    {
        $views = $this->qaService->incrementView($id, $this->resolveClinicId($request));

        return response()->json([
            'success' => true,
            'data' => [
                'question_id' => $id,
                'views_count' => $views,
            ],
        ]);
    }

    /**
     * 7. Get Questions Submitted by Current Patient
     * GET /api/v1/patient/qa/my-questions
     */
    public function myQuestions(Request $request): JsonResponse
    {
        $patientId = $this->resolvePatientId($request);

        if (! $patientId) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى تسجيل الدخول كمريض للاطلاع على سجل استشاراتك.',
            ], 401);
        }

        $questions = $this->qaService->getPatientQuestions($patientId, $this->resolveClinicId($request));

        return response()->json([
            'success' => true,
            'data' => $questions,
        ]);
    }

    /**
     * Helper to resolve Patient ID
     */
    protected function resolvePatientId(Request $request): ?int
    {
        $user = $this->currentPatient($request);

        return $user instanceof Patient ? (int) $user->id : null;
    }

    protected function resolveClinicId(Request $request): ?int
    {
        $user = auth()->guard('patient')->user() ?? $request->user();
        if ($user instanceof Patient) {
            $actingPatient = $this->resolveActingPatient($request, $user);
            auth()->guard('patient')->setUser($actingPatient);
            $request->setUserResolver(fn ($guard = null) => $actingPatient);
            $clinicId = $actingPatient->clinic_id ? (int) $actingPatient->clinic_id : null;
        } elseif (function_exists('tenant') && tenant()) {
            $clinicId = (int) tenant()->id;
        } else {
            $candidate = $request->header('X-Clinic-ID') ?? $request->query('clinic_id')
                ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id');
            $clinicId = is_scalar($candidate) && preg_match('/^[1-9][0-9]*$/', (string) $candidate)
                ? (int) $candidate
                : null;
        }

        return $clinicId && Clinic::whereKey($clinicId)->where('status', 'active')->exists()
            ? $clinicId
            : null;
    }

    protected function currentPatient(Request $request): ?Patient
    {
        $user = auth()->guard('patient')->user() ?? $request->user();
        if (! $user instanceof Patient) {
            return null;
        }

        $patient = $this->resolveActingPatient($request, $user);
        auth()->guard('patient')->setUser($patient);
        $request->setUserResolver(fn ($guard = null) => $patient);

        return $patient;
    }
}
