<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Auth\Services\UnifiedAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientAuthController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected UnifiedAuthService $authService
    ) {}

    /**
     * Handle patient logout.
     *
     * POST /api/patient/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $result = $this->authService->logout($request->user());

        return $this->moduleApiResponse([
            'message' => $result['message'],
        ], 200);
    }
}
