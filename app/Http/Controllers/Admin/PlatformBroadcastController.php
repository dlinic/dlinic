<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformBroadcast;
use App\Support\LocalizationSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Notification\Services\PushNotificationService;
use Modules\Notification\Http\Requests\StorePlatformBroadcastRequest;
use Modules\Notification\Services\PlatformBroadcastService;

class PlatformBroadcastController extends Controller
{
    public function __construct(
        protected PlatformBroadcastService $broadcastService
    ) {}

    /**
     * Display a listing of platform push broadcasts and token stats.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['target_audience', 'platform', 'search']);
        $data = $this->broadcastService->listingData($filters);
        $broadcasts = $data['broadcasts'];
        $totalPatientTokens = $data['totalPatientTokens'];
        $totalStaffTokens = $data['totalStaffTokens'];
        $totalAllTokens = $data['totalAllTokens'];
        $totalBroadcasts = $data['totalBroadcasts'];
        $clinics = $data['clinics'];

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
        ['clinics' => $clinics, 'counts' => $counts] = $this->broadcastService->createData();

        return view('admin.broadcasts.create', compact('clinics', 'counts'));
    }

    /**
     * Store and dispatch the push broadcast to targeted mobile devices.
     */
    public function store(StorePlatformBroadcastRequest $request): RedirectResponse
    {
        $validated = $this->localizedPayload($request->validated());

        $tokensCount = $this->broadcastService->store($validated, auth('web')->id(), $request->ip(), $request->userAgent());

        $message = $tokensCount > 0
            ? __('admin.messages.broadcast_scheduled_tokens', ['count' => $tokensCount])
            : __('admin.messages.broadcast_scheduled_bg');

        toastr()->success($message);

        return redirect()->route('admin.platform-broadcasts.index');
    }

    /**
     * Display details of a specific broadcast.
     */
    public function show(PlatformBroadcast $platformBroadcast): View
    {
        $platformBroadcast->load(['admin:id,name,email', 'clinic:id,name']);

        return view('admin.broadcasts.show', compact('platformBroadcast'));
    }

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['title_en', 'message_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
