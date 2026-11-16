<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MobileSessionController extends Controller
{
    /**
     * Display a listing of active mobile tokens, sessions and authenticated devices.
     */
    public function index(Request $request): View
    {
        $query = DB::table('personal_access_tokens')->latest('last_used_at');

        if ($request->filled('token_name')) {
            $query->where('name', $request->input('token_name'));
        }

        if ($request->filled('tokenable_type')) {
            $type = $request->input('tokenable_type');
            if ($type === 'patient') {
                $query->where('tokenable_type', 'like', '%Patient%');
            } elseif ($type === 'staff') {
                $query->where('tokenable_type', 'like', '%Staff%');
            }
        }

        $tokens = $query->paginate(20)->withQueryString();

        // Hydrate tokenable users
        $patientIds = [];
        $staffIds = [];
        foreach ($tokens as $t) {
            if (str_contains($t->tokenable_type, 'Patient')) {
                $patientIds[] = $t->tokenable_id;
            } elseif (str_contains($t->tokenable_type, 'Staff')) {
                $staffIds[] = $t->tokenable_id;
            }
        }

        $patients = ! empty($patientIds) ? Patient::with('clinic')->whereIn('id', array_unique($patientIds))->get()->keyBy('id') : collect();
        $staffs = ! empty($staffIds) ? ClinicStaff::with('clinic')->whereIn('id', array_unique($staffIds))->get()->keyBy('id') : collect();

        foreach ($tokens as $token) {
            if (str_contains($token->tokenable_type, 'Patient')) {
                $token->user = $patients->get($token->tokenable_id);
                $token->role_label = 'مريض (Patient)';
            } elseif (str_contains($token->tokenable_type, 'Staff')) {
                $token->user = $staffs->get($token->tokenable_id);
                $token->role_label = 'طاقم / طبيب (Staff)';
            } else {
                $token->user = null;
                $token->role_label = 'مستخدم نظام';
            }
        }

        $totalTokens = DB::table('personal_access_tokens')->count();
        $patientTokensCount = DB::table('personal_access_tokens')->where('tokenable_type', 'like', '%Patient%')->count();
        $staffTokensCount = DB::table('personal_access_tokens')->where('tokenable_type', 'like', '%Staff%')->count();

        return view('admin.mobile_sessions.index', compact(
            'tokens',
            'totalTokens',
            'patientTokensCount',
            'staffTokensCount'
        ));
    }

    /**
     * Revoke an active session token (Force Remote Logout).
     */
    public function revoke(int $id): RedirectResponse
    {
        DB::table('personal_access_tokens')->where('id', $id)->delete();

        return redirect()->route('admin.mobile-sessions.index')
            ->with('success', 'تم إبطال جلسة الجهاز فوراً (Remote Logout) بنجاح ومنع وصوله للمنصة.');
    }

    /**
     * Revoke all session tokens for a specific user.
     */
    public function revokeAllForUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tokenable_type' => ['required', 'string'],
            'tokenable_id'   => ['required', 'integer'],
        ]);

        DB::table('personal_access_tokens')
            ->where('tokenable_type', $validated['tokenable_type'])
            ->where('tokenable_id', $validated['tokenable_id'])
            ->delete();

        return redirect()->route('admin.mobile-sessions.index')
            ->with('success', 'تم تسجيل الخروج الإجباري وإبطال كافة الأجهزة والجلسات المرتبطة بهذا المستخدم.');
    }
}
