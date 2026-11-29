<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Resources\Auth\ClinicStaffResource;
use Modules\Auth\Services\UnifiedAuthService;
use Modules\Auth\Http\Requests\LegacyStaffLoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffAuthController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected UnifiedAuthService $authService
    ) {}

    /**
     * Handle staff authentication and issue Sanctum token.
     *
     * POST /api/staff/login
     */
    public function login(LegacyStaffLoginRequest $request): JsonResponse
    {
        $result = $this->authService->legacyStaffLogin(
            $request->validated('email'),
            $request->validated('password')
        );

        if (!$result['success']) {
            return $this->moduleApiResponse([
                'message' => $result['message'],
            ], $result['status_code']);
        }

        return $this->moduleApiResponse([
            'message'              => $result['message'],
            'token'                => $result['token'],
            'must_change_password' => (bool) ($result['must_change_password'] ?? false),
            'staff'                => new ClinicStaffResource($result['staff']),
        ], 200);
    }

    /**
     * Handle staff logout.
     *
     * POST /api/staff/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $result = $this->authService->logout($request->user());

        return $this->moduleApiResponse([
            'message' => $result['message'],
        ], 200);
    }
}
