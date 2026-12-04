<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Patient\Http\Requests\AccountDeletionActionRequest;
use Modules\Patient\Http\Resources\AccountDeletionRequestPayloadResource;
use Modules\Patient\Models\Patient;
use Modules\Patient\Services\AccountDeletionRequestService;
use Illuminate\Http\Request;

class AccountDeletionRequestController extends Controller
{
    public function __construct(protected AccountDeletionRequestService $requests) {}

    public function store(Request $request)
    {
        $patient = $request->user();
        // Sanctum resolves the canonical module model through the morph map, so accept the
        // base module class (App\Models\Patient extends it and is still accepted).
        abort_unless($patient instanceof Patient, 403);

        $deletionRequest = $this->requests->submit($patient);

        return response()->json((new AccountDeletionRequestPayloadResource(['success' => true, 'request_id' => $deletionRequest->id]))->resolve($request), 202);
    }

    public function index(Request $request)
    {
        $requests = $this->requests->paginate($request->filled('status') ? (string) $request->string('status') : null);

        return view('admin.account-deletion.index', compact('requests'));
    }

    /**
     * The record is resolved explicitly inside the clinic database named by the validated
     * clinic_id (and constrained by clinic_id), never by implicit route-model binding, so
     * the admin can only act on the exact clinic's record shown in the listing.
     */
    public function update(AccountDeletionActionRequest $request, int $id)
    {
        $data = $request->validated();

        $this->requests->reviewForClinic(
            (int) $data['clinic_id'],
            $id,
            $data['action'],
            $data['note'] ?? null,
            auth('web')->id()
        );

        return back()->with('success', __('admin.messages.account_deletion_updated'));
    }
}
