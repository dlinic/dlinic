<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Http\Requests\ReplyQaQuestionRequest;
use Modules\Patient\Http\Requests\StoreStaffFaqRequest;
use Modules\Patient\Http\Requests\UpdateQaAnswerRequest;
use Modules\Patient\Http\Resources\PatientQaPayloadResource;
use Modules\Patient\Http\Resources\QaQuestionResource;
use Modules\Patient\Services\StaffQaService;

class StaffQaController extends Controller
{
    use SerializesModuleApiPayload;

    use ResolvesActingClinicContext;

    public function __construct(protected StaffQaService $qaService) {}

    public function pending(Request $request): JsonResponse
    {
        if ($error = $this->authorizeStaff($request)) return $error;
        $questions = $this->qaService->pending($this->getClinicId($request), (int) $request->query('per_page', 20));
        return $this->respond($request, [
            'success' => true,
            'data' => QaQuestionResource::collection($questions->items()),
            'meta' => ['current_page' => $questions->currentPage(), 'last_page' => $questions->lastPage(), 'total' => $questions->total(), 'per_page' => $questions->perPage()],
        ]);
    }

    public function faqs(Request $request): JsonResponse
    {
        if ($error = $this->authorizeStaff($request)) return $error;
        $faqs = $this->qaService->faqs($this->getClinicId($request), $request->query('search'), $request->query('category_id'), (int) $request->query('per_page', 20));
        return $this->respond($request, [
            'success' => true,
            'data' => QaQuestionResource::collection($faqs->items()),
            'meta' => ['current_page' => $faqs->currentPage(), 'last_page' => $faqs->lastPage(), 'total' => $faqs->total(), 'per_page' => $faqs->perPage()],
        ]);
    }

    public function reply(ReplyQaQuestionRequest $request, int $id): JsonResponse
    {
        if ($error = $this->authorizeStaff($request)) return $error;
        $question = $this->qaService->findPending($id, $this->getClinicId($request));
        if (! $question) return $this->respond($request, ['success' => false, 'message' => __('السؤال غير موجود أو تمت الإجابة عليه مسبقاً.')], 404);

        $publish = $request->boolean('publish', true);
        $validated = $request->validated();
        $question = $this->qaService->reply(
            $question,
            $validated['answer'],
            $publish,
            $request->user()?->id,
            \Illuminate\Support\Arr::only($validated, ['answer_en', 'doctor_note_en', 'tags_en'])
        );

        return $this->respond($request, [
            'success' => true,
            'message' => $publish ? __('تم اعتماد الرد الطبي ونشره في بنك الأسئلة الشائعة بنجاح.') : __('تم اعتماد الرد الطبي وإرساله للمريض بنجاح.'),
            'data' => new QaQuestionResource($question),
        ]);
    }

    public function storeFaq(StoreStaffFaqRequest $request): JsonResponse
    {
        if ($error = $this->authorizeStaff($request)) return $error;
        $faq = $this->qaService->createFaq($this->getClinicId($request), $request->user()?->id, $request->validated());
        return $this->respond($request, [
            'success' => true,
            'message' => __('تمت إضافة السؤال الطبي ونشره بنجاح في بنك المعرفة.'),
            'data' => new QaQuestionResource($faq),
        ], 201);
    }

    public function togglePublish(Request $request, int $id): JsonResponse
    {
        if ($error = $this->authorizeStaff($request)) return $error;
        $question = $this->qaService->find($id, $this->getClinicId($request));
        if (! $question) return $this->respond($request, ['success' => false, 'message' => __('السؤال غير موجود.')], 404);

        $isPublished = $request->has('publish') ? $request->boolean('publish') : ! $question->is_published;
        $question = $this->qaService->togglePublish($question, $isPublished);
        return $this->respond($request, [
            'success' => true,
            'message' => $isPublished ? __('تم نشر السؤال في بنك الأسئلة الشائعة.') : __('تم إخفاء السؤال من بنك الأسئلة الشائعة.'),
            'data' => new QaQuestionResource($question),
        ]);
    }

    public function updateAnswer(UpdateQaAnswerRequest $request, int $id): JsonResponse
    {
        if ($error = $this->authorizeStaff($request)) return $error;
        $question = $this->qaService->find($id, $this->getClinicId($request));
        if (! $question) return $this->respond($request, ['success' => false, 'message' => __('السؤال غير موجود.')], 404);
        $validated = $request->validated();
        $question = $this->qaService->updateAnswer(
            $question,
            $validated['answer'],
            \Illuminate\Support\Arr::only($validated, ['answer_en', 'doctor_note_en', 'tags_en'])
        );
        return $this->respond($request, ['success' => true, 'message' => __('تم تعديل الإجابة الطبية بنجاح.'), 'data' => new QaQuestionResource($question)]);
    }

    private function getClinicId(Request $request): ?int
    {
        $user = $request->user();
        if ($user) return $this->resolveActingClinicId($request, $user);
        $header = $request->header('X-Clinic-ID') ?? $request->input('clinic_id');
        return $header ? (int) $header : tenant_id();
    }

    private function authorizeStaff(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof ClinicStaff) {
            return $this->respond($request, ['success' => false, 'message' => __('غير مصرح بهذا الإجراء. هذا المسار مخصص للطاقم الطبي فقط.')], 403);
        }
        if (! $user->is_active) return $this->respond($request, ['success' => false, 'message' => __('حساب الطاقم غير نشط.')], 403);
        if ($user->staff_type !== 'doctor') {
            $hasPermission = $user->role?->permissions()->where('key', 'manage_chat')->where('is_active', true)->exists() ?? false;
            if (! $hasPermission) return $this->respond($request, ['success' => false, 'message' => __('ليس لديك صلاحية إدارة الاستشارات والأسئلة الطبية.')], 403);
        }
        return null;
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new PatientQaPayloadResource($payload))->resolve($request), $status);
    }
}
