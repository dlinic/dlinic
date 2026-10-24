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

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إرسال استشارتك بنجاح وستتولى الدكتورة سارة الرد عليها قريباً.',
            ]);
        }

        return back()->with('success', 'تم إرسال استشارتك بنجاح وستتولى الدكتورة سارة الرد عليها قريباً.');
    }

    /**
     * Send chat message in live consultation.
     */
    public function sendMessage(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        $message = $request->input('message');
        $timeStr = now()->translatedFormat('h:i A');

        return response()->json([
            'success' => true,
            'message' => [
                'sender' => 'patient',
                'text' => $message,
                'time' => $timeStr,
            ],
            'auto_reply' => [
                'sender' => 'clinic',
                'text' => 'تم استلام استشارتكم الطبية، وستقوم الدكتورة سارة بمراجعتها والرد فور انتهاء الكشف الحالي.',
                'time' => $timeStr,
            ],
        ]);
    }
}
