<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\TelehealthService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TelehealthController extends Controller
{
    public function __construct(
        protected TelehealthService $telehealthService
    ) {}

    public function chat(): View
    {
        $data = $this->telehealthService->getChatData();
        return view('mobile.telehealth.chat', compact('data'));
    }

    public function videoCall(\Illuminate\Http\Request $request, ?string $roomId = null): View
    {
        $roomId = $roomId ?: $request->query('room_id');


        $data = $this->telehealthService->getVideoConsultationData($roomId);
        $isDoctor = auth('staff')->check();
        $data['back_url'] = $isDoctor ? route('mobile.doctor-admin.video-calls') : route('mobile.telehealth.chat');
        $data['exit_url'] = $data['back_url'];
        return view('mobile.telehealth.video-call', compact('data'));
    }

    public function audioCall(): View
    {
        $data = $this->telehealthService->getAudioConsultationData();
        $isDoctor = auth('staff')->check();
        $data['back_url'] = $isDoctor ? route('mobile.doctor-admin.video-calls') : route('mobile.telehealth.chat');
        $data['exit_url'] = $data['back_url'];
        return view('mobile.telehealth.audio-call', compact('data'));
    }

    public function qa(): View|RedirectResponse
    {
        $data = $this->telehealthService->getDoctorQAData();
        if (empty($data['clinic_name'])) {
            return redirect()->route('mobile.workspaces');
        }

        return view('mobile.telehealth.qa', compact('data'));
    }

    public function preCallCheck(): View
    {
        $data = $this->telehealthService->getPreCallCheckData();
        return view('mobile.telehealth.pre-call-check', compact('data'));
    }

    /**
     * Submit question in Q&A section.
     */
    public function submitQuestion(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|min:5',
            'details' => 'nullable|string|max:5000',
            'category_id' => 'nullable',
            'is_anonymous' => 'sometimes|boolean',
        ]);

        $patient = auth('patient')->user() ?? $request->user();
        abort_unless($patient instanceof \App\Models\Patient, 401, 'يجب تسجيل الدخول بحساب مريض.');
        $clinic = $this->telehealthService->resolveClinic();
        abort_unless($clinic, 422, 'اختر العيادة المرتبطة بحسابك.');
        abort_unless(
            class_exists(\Modules\Patient\Models\QaQuestion::class)
                && \Illuminate\Support\Facades\Schema::hasTable('qa_questions'),
            503,
            'خدمة الاستشارات غير متاحة حالياً.'
        );

        try {
            $categoryId = null;
            if (! empty($validated['category_id'])) {
                $catVal = $validated['category_id'];
                if (\Illuminate\Support\Facades\Schema::hasTable('qa_categories')) {
                    $categoryQuery = \Modules\Patient\Models\QaCategory::where('clinic_id', $clinic->id);
                    $categoryId = is_numeric($catVal)
                        ? $categoryQuery->whereKey((int) $catVal)->value('id')
                        : $categoryQuery->where(fn ($query) => $query->where('slug', $catVal)->orWhere('name', $catVal))->value('id');
                }
            }
            $qaQuestion = \Modules\Patient\Models\QaQuestion::create([
                'clinic_id' => $clinic->id,
                'doctor_id' => $clinic->staff()->where('staff_type', 'doctor')->value('id'),
                'patient_id' => $patient->id,
                'category_id' => $categoryId,
                'question' => $validated['question'],
                'details' => $validated['details'] ?? null,
                'status' => 'pending',
                'is_published' => false,
                'is_anonymous' => $request->boolean('is_anonymous', false),
                'views_count' => 0,
                'likes_count' => 0,
                'shares_count' => 0,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('QaQuestion DB save failed: '.$e->getMessage());
            return response()->json(['success' => false, 'message' => 'تعذر حفظ السؤال الآن. حاول مرة أخرى.'], 503);
        }

        $successMsg = 'تم إرسال سؤالك إلى العيادة للمراجعة.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'data' => $qaQuestion,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Send chat message in live consultation.
     */
    public function sendMessage(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'message' => 'nullable|string|max:5000|required_without:attachment',
            'attachment' => 'nullable|file|max:25600|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,mp3,m4a,mp4,wav,ogg,aac,webm,weba|required_without:message',
            'type' => 'nullable|string|in:text,voice,attachment',
            'duration' => 'nullable|integer|min:1|max:7200',
        ]);

        $patient = auth('patient')->user() ?? $request->user();
        if (! $patient instanceof \App\Models\Patient) {
            return response()->json(['success' => false, 'message' => 'يجب تسجيل الدخول بحساب مريض.'], 401);
        }
        $clinic = $this->telehealthService->resolveClinic();
        if (! $clinic) {
            return response()->json(['success' => false, 'message' => 'لا توجد عيادة مرتبطة بهذا الحساب.'], 422);
        }
        if (! class_exists(\Modules\Chat\Services\ChatService::class)
            || ! \Illuminate\Support\Facades\Schema::hasTable('chat_conversations')
            || ! \Illuminate\Support\Facades\Schema::hasTable('chat_messages')) {
            return response()->json(['success' => false, 'message' => 'المحادثة غير متاحة حالياً.'], 503);
        }

        $message = $validated['message'] ?? null;
        try {
            $chatService = app(\Modules\Chat\Services\ChatService::class);
            $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);
            $type = $validated['type'] ?? 'text';
            if (! empty($validated['attachment']) && $type === 'text') {
                $type = str_starts_with((string) $request->file('attachment')->getMimeType(), 'audio/') ? 'voice' : 'attachment';
            }
            $result = $chatService->sendMessage($conversation, $patient, [
                'message' => $message,
                'type' => $type,
                'attachment' => $request->file('attachment'),
                'duration' => $validated['duration'] ?? null,
            ]);
            $saved = $result['data'];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Patient chat DB dispatch failed: '.$e->getMessage());
            return response()->json(['success' => false, 'message' => 'تعذر إرسال الرسالة الآن. حاول مرة أخرى.'], 503);
        }

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $saved->id,
                'sender' => 'patient',
                'text' => $message,
                'type' => $saved->type,
                'filename' => $saved->file_name,
                'filesize' => $saved->file_size,
                'duration' => $saved->duration,
                'attachment_url' => $saved->attachment_path
                    ? route('mobile.telehealth.chat.attachment', $saved->id)
                    : null,
                'time' => $saved->created_at?->translatedFormat('h:i A'),
            ],
            'delivery_status' => 'تم حفظ الرسالة وإرسالها إلى العيادة.',
        ]);
    }

    /**
     * Fetch latest messages for real-time polling.
     */
    public function fetchMessages(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        if (! $patient instanceof \App\Models\Patient) {
            return response()->json(['success' => false, 'message' => 'يجب تسجيل الدخول بحساب مريض.'], 401);
        }
        $clinic = $this->telehealthService->resolveClinic();
        if (! $clinic) {
            return response()->json(['success' => false, 'message' => 'لا توجد عيادة مرتبطة بهذا الحساب.'], 422);
        }

        $afterId = (int) $request->query('after_id', 0);
        $conversationId = (int) $request->query('conversation_id', 0);

        $conversation = null;
        if ($conversationId > 0) {
            $conversation = \App\Models\ChatConversation::where('id', $conversationId)
                ->where('patient_id', $patient->id)
                ->where('clinic_id', $clinic->id)
                ->first();
        }

        if (! $conversation) {
            if (class_exists(\Modules\Chat\Services\ChatService::class)) {
                $chatService = app(\Modules\Chat\Services\ChatService::class);
                $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);
            } else {
                $conversation = \App\Models\ChatConversation::where('clinic_id', $clinic->id)
                    ->where('patient_id', $patient->id)
                    ->first();
            }
        }

        if (! $conversation) {
            return response()->json([
                'success' => true,
                'conversation_id' => null,
                'messages' => [],
            ]);
        }

        $messages = \App\Models\ChatMessage::where('chat_conversation_id', $conversation->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id', 'asc')
            ->get();

        $formatted = $messages->map(fn ($msg) => [
            'id' => (int) $msg->id,
            'sender' => $msg->sender_type === 'patient' ? 'patient' : 'clinic',
            'text' => $msg->message,
            'type' => $msg->type ?? 'text',
            'filename' => $msg->file_name,
            'filesize' => $msg->file_size,
            'duration' => $msg->duration,
            'attachment_url' => $msg->attachment_path
                ? route('mobile.telehealth.chat.attachment', $msg->id)
                : null,
            'time' => $msg->created_at ? $msg->created_at->translatedFormat('h:i A') : now()->translatedFormat('h:i A'),
        ])->values()->all();

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'messages' => $formatted,
        ]);
    }

    public function downloadChatAttachment(int $messageId): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $patient = auth('patient')->user() ?? request()->user();
        abort_unless($patient instanceof \App\Models\Patient, 401);
        $clinic = $this->telehealthService->resolveClinic();
        abort_unless($clinic, 404);

        $message = \App\Models\ChatMessage::query()
            ->where('id', $messageId)
            ->whereIn('type', ['voice', 'attachment'])
            ->whereNotNull('attachment_path')
            ->whereHas('conversation', fn ($query) => $query
                ->where('clinic_id', $clinic->id)
                ->where('patient_id', $patient->id))
            ->firstOrFail();

        abort_unless(\Illuminate\Support\Facades\Storage::disk('local')->exists($message->attachment_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response(
            $message->attachment_path,
            null,
            ['Content-Type' => \Illuminate\Support\Facades\Storage::disk('local')->mimeType($message->attachment_path) ?: 'application/octet-stream']
        );
    }

    /**
     * Toggle Like on FAQ (Patient Screen)
     */
    public function toggleLikeFaq(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $patient = auth('patient')->user() ?? $request->user();
        $patientId = $patient instanceof \App\Models\Patient ? (int) $patient->id : null;
        $deviceUuid = $request->header('X-Device-UUID') ?? $request->input('device_uuid') ?? session()->getId();
        $clinic = $this->telehealthService->resolveClinic();

        $result = app(\Modules\Patient\Services\PatientQaService::class)->toggleLike(
            $id,
            $patientId,
            $deviceUuid,
            $clinic?->id
        );

        return response()->json([
            'success' => true,
            'message' => $result['is_liked'] ? 'تم تسجيل إعجابك بالسؤال' : 'تم إلغاء الإعجاب',
            'data' => $result,
        ]);
    }

    /**
     * Increment FAQ Views
     */
    public function incrementFaqView(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $clinic = $this->telehealthService->resolveClinic();
        $viewsCount = app(\Modules\Patient\Services\PatientQaService::class)->incrementView(
            $id,
            $clinic?->id
        );

        return response()->json([
            'success' => true,
            'views_count' => $viewsCount,
        ]);
    }
}
