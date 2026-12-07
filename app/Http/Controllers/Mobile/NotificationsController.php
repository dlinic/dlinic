<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Concerns\SerializesMobileApiPayload;
use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Notification\Models\MobilePatientNotification;

class NotificationsController extends Controller
{
    use SerializesMobileApiPayload;

    /**
     * Display the mobile notifications center.
     */
    public function index(Request $request): \Illuminate\View\View|\Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        // Redirect staff/doctor to dedicated staff notifications center
        if (auth('staff')->check() || $request->user() instanceof \Modules\Clinic\Models\ClinicStaff) {
            return redirect()->route('mobile.doctor-admin.notifications');
        }

        /** @var Patient|null $patient */
        $patient = $this->currentPatient($request);

        if (! $patient) {
            if ($request->expectsJson() || $request->ajax()) {
                return $this->mobileApiResponse([
                    'success' => false,
                    'message' => __('mobile.backend.notifications.login_required'),
                ], 401);
            }

            return redirect()->route('mobile.login', [
                'return_to' => $request->fullUrl(),
            ])->with('warning', __('mobile.backend.notifications.login_required'));
        }

        $clinicId = (int) ($patient->clinic_id ?: session('active_clinic_id')); // 0 = no clinic: matches nothing (no silent fallback to clinic 1)
        $notifications = collect();

        if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
            $notifications = MobilePatientNotification::query()
                ->where('clinic_id', $clinicId)
                ->where('patient_id', $patient->id)
                ->latest()
                ->limit(100)
                ->get()
                ->map(fn (MobilePatientNotification $notification) => [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->localized('title'),
                    'body' => $notification->localized('message'),
                    'time' => $notification->created_at?->format('Y/m/d H:i') ?? '',
                    'unread' => $notification->read_at === null,
                    'icon' => $notification->icon,
                    'color' => $notification->color,
                    'action_url' => $notification->action_url ?: route('mobile.home'),
                    'action_label' => $notification->localized('action_label') ?: __('mobile.backend.notifications.open_action'),
                ]);
        }

        $unreadCount = $notifications->where('unread', true)->count();

        return view('mobile.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(Request $request, int $notificationId)
    {
        $notification = $this->ownedNotification($request, $notificationId);
        $notification->forceFill(['read_at' => now()])->save();

        return $this->mobileApiResponse(['success' => true]);
    }

    public function markAllRead(Request $request)
    {
        $patient = $this->currentPatient($request);
        if (! $patient) {
            return $this->mobileApiResponse(['success' => false], 401);
        }

        $clinicId = (int) ($patient->clinic_id ?: session('active_clinic_id')); // 0 = no clinic: matches nothing (no silent fallback to clinic 1)

        MobilePatientNotification::query()
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patient->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return $this->mobileApiResponse(['success' => true, 'message' => __('mobile.backend.notifications.all_marked_read')]);
    }

    public function destroy(Request $request, int $notificationId)
    {
        $this->ownedNotification($request, $notificationId)->delete();

        return $this->mobileApiResponse(['success' => true, 'message' => __('mobile.backend.notifications.deleted')]);
    }

    private function ownedNotification(Request $request, int $notificationId): MobilePatientNotification
    {
        $patient = $this->currentPatient($request);
        abort_unless($patient !== null, 401);

        $clinicId = (int) ($patient->clinic_id ?: session('active_clinic_id')); // 0 = no clinic: matches nothing (no silent fallback to clinic 1)

        return MobilePatientNotification::query()
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $patient->id)
            ->whereKey($notificationId)
            ->firstOrFail();
    }

    /**
     * The signed-in patient's clinic record. A workspace patient's token belongs to the
     * global profile (not a clinic Patient), and the token user may be the module class,
     * so only take a real Patient from the guards and otherwise ask the browser session,
     * which maps the profile to the active clinic's patient record.
     */
    private function currentPatient(Request $request): ?\Modules\Patient\Models\Patient
    {
        foreach ([auth('patient')->user(), $request->user()] as $candidate) {
            if ($candidate instanceof \Modules\Patient\Models\Patient) {
                return $candidate;
            }
        }

        $patient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient($request);

        return $patient instanceof \Modules\Patient\Models\Patient ? $patient : null;
    }
}
