<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Resources\Auth\ClinicStaffResource;
use Modules\Auth\Services\UnifiedAuthService;
use Modules\Auth\Http\Requests\LegacyStaffLoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffAuthController extends Controller
{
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
            return response()->json([
                'message' => $result['message'],
            ], $result['status_code']);
        }

        return response()->json([
            'message' => $result['message'],
            'token'   => $result['token'],
            'staff'   => new ClinicStaffResource($result['staff']),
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

        return response()->json([
            'message' => $result['message'],
        ], 200);
    }
}
