<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Notification\Models\DeviceToken;
use Modules\Patient\Models\Patient;
use Modules\Notification\Models\PlatformBroadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Notification\Services\PushNotificationService;

class PlatformBroadcastController extends Controller
{
    public function __construct(
        protected PushNotificationService $pushService
    ) {}

    /**
     * Display a listing of platform push broadcasts and token stats.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['target_audience', 'platform', 'search']);

        $query = PlatformBroadcast::with(['admin', 'clinic'])->latest();

        if ($request->filled('target_audience')) {
            $query->where('target_audience', $request->input('target_audience'));
        }

        if ($request->filled('platform')) {
            $query->where('platform', $request->input('platform'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $broadcasts = $query->paginate(15)->withQueryString();

        // Calculate token and user statistics for dashboard overview
        $totalPatientTokens = DeviceToken::whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class])->count();
        $totalStaffTokens   = DeviceToken::whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])->count();
        $totalAllTokens     = DeviceToken::count();
        $totalBroadcasts    = PlatformBroadcast::count();

        $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('admin.broadcasts.index', compact(
            'broadcasts',
            'filters',
            'totalPatientTokens',
            'totalStaffTokens',
            'totalAllTokens',
            'totalBroadcasts',
            'clinics'
        ));
    }

    /**
     * Show form to compose and send a new platform broadcast.
     */
    public function create(): View
    {
        $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        $counts = [
            'all'      => DeviceToken::count(),
            'patients' => DeviceToken::whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class])->count(),
            'doctors'  => DeviceToken::whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])->count(),
        ];

        return view('admin.broadcasts.create', compact('clinics', 'counts'));
    }

    /**
     * Store and dispatch the push broadcast to targeted mobile devices.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'           => ['required', 'string', 'max:191'],
            'message'         => ['required', 'string', 'max:1000'],
            'target_audience' => ['required', 'in:all,patients,doctors,clinic'],
            'clinic_id'       => ['nullable', 'required_if:target_audience,clinic', 'exists:clinics,id'],
            'platform'        => ['required', 'in:all,android,ios'],
        ], [
            'title.required'           => 'عنوان الإشعار مطلوب.',
            'message.required'         => 'نص الإشعار مطلوب.',
            'target_audience.required' => 'يرجى تحديد الفئة المستهدفة.',
            'clinic_id.required_if'    => 'يرجى اختيار العيادة المستهدفة.',
            'platform.required'        => 'يرجى تحديد نظام التشغيل المستهدف.',
        ]);

        $targetAudience = $validated['target_audience'];
        $platform = $validated['platform'];
        $clinicId = !empty($validated['clinic_id']) ? (int) $validated['clinic_id'] : null;

        $tokensQuery = DeviceToken::query();

        if ($targetAudience === 'patients') {
            $tokensQuery->whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class]);
        } elseif ($targetAudience === 'doctors') {
            $tokensQuery->whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class]);
        } elseif ($targetAudience === 'clinic' && $clinicId) {
            $patientIds = Patient::where('clinic_id', $clinicId)->pluck('id');
            $staffIds   = ClinicStaff::where('clinic_id', $clinicId)->pluck('id');

            $tokensQuery->where(function ($q) use ($patientIds, $staffIds) {
                $q->where(function ($sub) use ($patientIds) {
                    $sub->whereIn('tokenable_type', [Patient::class, \Modules\Patient\Models\Patient::class])
                        ->whereIn('tokenable_id', $patientIds);
                })->orWhere(function ($sub) use ($staffIds) {
                    $sub->whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])
                        ->whereIn('tokenable_id', $staffIds);
                });
            });
        }

        if ($platform !== 'all') {
            $tokensQuery->where('platform', $platform);
        }

        $tokens = $tokensQuery->pluck('token')->filter()->unique()->values()->toArray();
        $tokensCount = count($tokens);

        // Dispatch push notifications via PushNotificationService
        if ($tokensCount > 0) {
            $this->pushService->send(
                $tokens,
                $validated['title'],
                $validated['message'],
                [
                    'type'            => 'platform_broadcast',
                    'target_audience' => $targetAudience,
                    'created_at'      => now()->toIso8601String(),
                ]
            );
        }

        // Record broadcast campaign in database
        $broadcast = PlatformBroadcast::create([
            'user_id'         => auth('web')->id(),
            'title'           => $validated['title'],
            'message'         => $validated['message'],
            'target_audience' => $targetAudience,
            'clinic_id'       => $clinicId,
            'platform'        => $platform,
            'tokens_count'    => $tokensCount,
            'status'          => 'completed',
            'metadata'        => [
                'sender_ip'   => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ],
        ]);

        toastr()->success("تم إرسال البث اللحظي بنجاح إلى {$tokensCount} جهاز.");

        return redirect()->route('admin.platform-broadcasts.index');
    }

    /**
     * Display details of a specific broadcast.
     */
    public function show(PlatformBroadcast $platformBroadcast): View
    {
        $platformBroadcast->load(['admin', 'clinic']);

        return view('admin.broadcasts.show', compact('platformBroadcast'));
    }
}
