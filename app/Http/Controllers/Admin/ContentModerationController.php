<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\ClinicVideo\Http\Requests\ModerateContentRequest;
use Modules\ClinicVideo\Services\ContentModerationService;

class ContentModerationController extends Controller
{
    public function __construct(protected ContentModerationService $moderation) {}

    /**
     * Display the medical content moderation queue.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'in:videos,stories,qa'],
            'status' => ['nullable', 'string', 'max:50'],
            'clinic_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $filters = [
            'tab' => $validated['tab'] ?? 'videos',
            'status' => $validated['status'] ?? 'all',
            'clinic_id' => isset($validated['clinic_id']) ? (string) $validated['clinic_id'] : null,
            'search' => $validated['search'] ?? null,
        ];

        return view('admin.moderation.index', $this->moderation->listing(
            $filters['tab'], $filters['status'], $filters['clinic_id'], $filters['search']
        ));
    }

    /**
     * Moderate content status (approve, ban, or delete).
     */
    public function updateStatus(ModerateContentRequest $request, string $type, int $id): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $clinicId = isset($data['clinic_id']) && $data['clinic_id'] !== null ? (int) $data['clinic_id'] : null;
        $message = $this->moderation->moderate($type, $id, $data['action'], $data['reason'] ?? null, $clinicId, $data['moderation_source'] ?? null);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        toastr()->success($message);
        return back();
    }

}
