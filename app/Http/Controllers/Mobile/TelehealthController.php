<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\TelehealthService;
use Illuminate\Contracts\View\View;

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
        return view('mobile.telehealth.video-call', compact('data'));
    }

    public function audioCall(): View
    {
        $data = $this->telehealthService->getAudioConsultationData();
        return view('mobile.telehealth.audio-call', compact('data'));
    }

    public function qa(): View
    {
        $data = $this->telehealthService->getDoctorQAData();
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
        $request->validate([
            'question' => 'required|string|min:5',
        ]);

        $clinic = $this->telehealthService->resolveClinic() ?? \App\Models\Clinic::first();
        $doctorName = $this->telehealthService->resolveDoctorName($clinic);

        $user = auth('patient')->user() ?? auth()->user();
        $patientId = $user instanceof \App\Models\Patient ? $user->id : (
            \Illuminate\Support\Facades\Schema::hasTable('patients')
                ? (\App\Models\Patient::where('clinic_id', $clinic?->id)->value('id') ?? \App\Models\Patient::value('id'))
                : null
        );

        $qaQuestion = null;
        if (class_exists(\Modules\Patient\Models\QaQuestion::class) && \Illuminate\Support\Facades\Schema::hasTable('qa_questions')) {
            try {
                $categoryId = null;
                if ($request->filled('category_id')) {
                    $catVal = $request->input('category_id');
                    if (is_numeric($catVal)) {
                        $categoryId = (int) $catVal;
                    } elseif (\Illuminate\Support\Facades\Schema::hasTable('qa_categories')) {
                        $categoryId = \Modules\Patient\Models\QaCategory::where('slug', $catVal)->orWhere('name', $catVal)->value('id');
                    }
                }
                $qaQuestion = \Modules\Patient\Models\QaQuestion::create([
                    'clinic_id' => $clinic?->id,
                    'doctor_id' => $clinic?->user_id,
                    'patient_id' => $patientId,
                    'category_id' => $categoryId,
                    'question' => $request->input('question'),
                    'details' => $request->input('details'),
                    'status' => 'pending',
                    'is_published' => false,
                    'is_anonymous' => $request->boolean('is_anonymous', false),
                    'views_count' => 0,
                    'likes_count' => 0,
                    'shares_count' => 0,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('QaQuestion DB save failed: ' . $e->getMessage());
            }
        }

        if (class_exists(\App\Services\Mobile\DoctorAdminHubService::class)) {
            try {
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $qaData = $hubService->getQAManagementData();
                $patientModel = $patientId ? \App\Models\Patient::find($patientId) : null;
                $patientName = $patientModel?->name ?? 'مريض العيادة';
                $newPending = [
                    'id' => $qaQuestion ? 'QA-' . $qaQuestion->id : 'QA-' . date('Y') . '-' . rand(100, 999),
                    'mother_name' => $patientName,
                    'patient_name' => $patientName,
                    'child_info' => 'ملف مسجل • متابعة دورية',
                    'patient_info' => 'ملف مسجل • متابعة دورية',
                    'category' => $request->input('category_name', 'استشارة عامة'),
                    'time' => 'الآن',
                    'question' => $request->input('question'),
                    'suggested_answer' => 'سؤال جديد بانتظار مراجعة واعتماد الطبيب المعالج.',
                ];
                array_unshift($qaData['pending_questions'], $newPending);
                $qaData['unanswered_count']++;
                $hubService->setClinicState('qa_data', $qaData);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Doctor hub QA sync failed: ' . $e->getMessage());
            }
        }

        $successMsg = 'تم إرسال استشارتك بنجاح وسيتولى ' . $doctorName . ' الرد عليها قريباً.';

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
        $request->validate([
            'message' => 'required|string',
        ]);

        $clinic = $this->telehealthService->resolveClinic() ?? \App\Models\Clinic::first();
        $doctorName = $this->telehealthService->resolveDoctorName($clinic);

        $message = $request->input('message');
        $timeStr = now()->translatedFormat('h:i A');

        $user = auth('patient')->user() ?? auth()->user();
        $patient = $user instanceof \App\Models\Patient ? $user : null;
        if (! $patient && class_exists(\App\Models\Patient::class) && \Illuminate\Support\Facades\Schema::hasTable('patients')) {
            $patient = \App\Models\Patient::where('clinic_id', $clinic?->id)->first() ?? \App\Models\Patient::first();
        }

        if ($clinic && $patient && class_exists(\Modules\Chat\Services\ChatService::class)) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('chat_conversations') && \Illuminate\Support\Facades\Schema::hasTable('chat_messages')) {
                    $chatService = app(\Modules\Chat\Services\ChatService::class);
                    $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);
                    $chatService->sendMessage($conversation, $patient, [
                        'message' => $message,
                        'type' => 'text',
                    ]);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Patient chat DB dispatch failed: ' . $e->getMessage());
            }
        }

        if (class_exists(\App\Services\Mobile\DoctorAdminHubService::class)) {
            try {
                $hubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
                $chatStateKey = 'chat_conversation_chat_1';
                $history = $hubService->getClinicState($chatStateKey, []);
                $history[] = [
                    'sender' => 'parent',
                    'time' => $timeStr,
                    'type' => 'text',
                    'text' => $message,
                    'created_at' => now()->toIso8601String(),
                ];
                $hubService->setClinicState($chatStateKey, $history);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Doctor hub chat sync failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => [
                'sender' => 'patient',
                'text' => $message,
                'time' => $timeStr,
            ],
            'auto_reply' => [
                'sender' => 'clinic',
                'text' => 'تم استلام استشارتكم الطبية، وسيقوم ' . $doctorName . ' بمراجعتها والرد فور انتهاء الكشف الحالي.',
                'time' => $timeStr,
            ],
        ]);
    }
}
