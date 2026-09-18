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
        $token  = $request->query('token');

        $data = $this->telehealthService->getVideoConsultationData($roomId, $token);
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
}
