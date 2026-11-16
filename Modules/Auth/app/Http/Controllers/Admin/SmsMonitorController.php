<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Auth\Http\Requests\BlockPhoneRequest;
use Modules\Auth\Services\Admin\SmsMonitorService;

class SmsMonitorController extends Controller
{
    public function __construct(private readonly SmsMonitorService $smsMonitorService) {}
    /**
     * Display SMS gateway metrics, OTP consumption and anti-spam monitoring.
     */
    public function index(Request $request): View
    {
        $metrics = $this->smsMonitorService->metrics();
        $gatewayStatus = $this->smsMonitorService->gatewayStatus();
        $blockedPhones = $this->smsMonitorService->blockedPhones();

        return view('admin.sms_monitor.index', array_merge($metrics, $gatewayStatus, [
            'blockedPhones' => $blockedPhones,
        ]));
    }

    /**
     * Add a phone number to blacklist.
     */
    public function blockPhone(BlockPhoneRequest $request): RedirectResponse
    {
        $phone = $this->smsMonitorService->blockPhone($request->validated(), auth('web')->id());

        return redirect()->route('admin.sms-monitor.index')
            ->with('success', "تم حظر الرقم ({$phone}) ومنعه من تسجيل الدخول واستخدام الجلسات النشطة.");
    }

    /**
     * Remove a phone number from blacklist.
     */
    public function unblockPhone(int $id): RedirectResponse
    {
        $phone = $this->smsMonitorService->unblockPhone($id);

        return redirect()->route('admin.sms-monitor.index')
            ->with('success', "تم فك الحظر عن الرقم ({$phone}) بنجاح.");
    }

}
