<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Clinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    /**
     * List active branches for a specific clinic.
     * Resolved via X-Clinic-ID header, clinic_id query/body, or authenticated user.
     *
     * GET /api/v1/branches
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $clinicId = $request->route('clinic_id')
            ?? $request->header('X-Clinic-ID')
            ?? $request->input('clinic_id')
            ?? optional($user)->clinic_id;

        if (!$clinicId) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.',
            ], 400);
        }

        // إذا كان المستخدم مسجل دخول، التحقق الأمني من أن التوكن مصرح له بهذه العيادة
        if ($user) {
            $token = $user->currentAccessToken();
            if ($token) {
                $clinicAbilities = collect($token->abilities ?? [])
                    ->filter(fn($ability) => str_starts_with($ability, 'clinic:'));

                if ($clinicAbilities->isNotEmpty()) {
                    $allowedClinicIds = $clinicAbilities
                        ->map(fn($ability) => (int) str_replace('clinic:', '', $ability))
                        ->all();

                    if (!in_array((int) $clinicId, $allowedClinicIds, true)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (Workspace مختلف).',
                        ], 403);
                    }
                } else if ($user->clinic_id && (int) $user->clinic_id !== (int) $clinicId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'هذا التوكن غير مصرح له بالوصول إلى بيانات هذه العيادة (العيادة لا تتطابق مع حساب المستخدم).',
                    ], 403);
                }
            }
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $query = Branch::where('clinic_id', $clinic->id);

        // Allow filtering by status, default to active for general view
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'active');
        }

        $branches = $query->orderBy('id', 'asc')->get([
            'id',
            'clinic_id',
            'name',
            'phone',
            'address',
            'google_maps_url',
            'latitude',
            'longitude',
            'status',
            'created_at',
        ]);

        return response()->json([
            'success'   => true,
            'clinic_id' => (int) $clinic->id,
            'count'     => $branches->count(),
            'data'      => $branches,
        ]);
    }

    /**
     * Store a new branch.
     *
     * POST /api/v1/branches
     */
    public function store(\Modules\Clinic\Http\Requests\StoreBranchRequest $request): JsonResponse
    {
        $user = $request->user();

        $clinicId = $request->header('X-Clinic-ID')
            ?? $request->route('clinic_id')
            ?? $request->input('clinic_id')
            ?? optional($user)->clinic_id;

        if (!$clinicId) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى تحديد العيادة عبر Header X-Clinic-ID أو المعامل clinic_id.',
            ], 400);
        }

        $clinic = Clinic::where('id', $clinicId)->where('status', 'active')->first();

        if (!$clinic) {
            return response()->json([
                'success' => false,
                'message' => 'العيادة المطلوبة غير موجودة أو غير نشطة.',
            ], 404);
        }

        $validated = $request->validated();
        $branch = Branch::create([
            'clinic_id'       => $clinic->id,
            'name'            => $validated['name'],
            'phone'           => $validated['phone'] ?? null,
            'address'         => $validated['address'],
            'google_maps_url' => $validated['google_maps_url'] ?? null,
            'latitude'        => $validated['latitude'] ?? null,
            'longitude'       => $validated['longitude'] ?? null,
            'status'          => $validated['status'] ?? 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء وإضافة الفرع بنجاح.',
            'data'    => new \App\Http\Resources\Api\BranchResource($branch),
        ], 201);
    }
}