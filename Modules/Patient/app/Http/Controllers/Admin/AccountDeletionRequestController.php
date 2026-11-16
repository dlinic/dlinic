<?php

namespace Modules\Patient\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Patient\Http\Requests\AccountDeletionActionRequest;
use Modules\Patient\Http\Resources\AccountDeletionRequestPayloadResource;
use Modules\Patient\Models\AccountDeletionRequest;
use Modules\Patient\Services\AccountDeletionRequestService;
use Illuminate\Http\Request;

class AccountDeletionRequestController extends Controller
{
    public function __construct(protected AccountDeletionRequestService $requests) {}

    public function store(Request $request)
    {
        $patient = $request->user();
        abort_unless($patient instanceof \Modules\Patient\Models\Patient, 403);

        $deletionRequest = $this->requests->submit($patient);

        return response()->json((new AccountDeletionRequestPayloadResource(['success' => true, 'request_id' => $deletionRequest->id]))->resolve($request), 202);
    }

    public function index(Request $request)
    {
        $requests = $this->requests->paginate($request->filled('status') ? (string) $request->string('status') : null);

        return view('admin.account-deletion.index', compact('requests'));
    }

    public function update(AccountDeletionActionRequest $request, AccountDeletionRequest $deletionRequest)
    {
        $data = $request->validated();
        $this->requests->review($deletionRequest, $data['action'], $data['note'] ?? null, auth('web')->id());

        return back()->with('success', 'تم تحديث طلب الحذف.');
    }
}
