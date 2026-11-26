<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Notification\Services\AdminNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected AdminNotificationService $notificationService
    ) {}

    /**
     * Display full notifications management page with filters and stats.
     */
    public function index(Request $request): View
    {
        $user = auth('web')->user();
        $filters = $request->only(['status', 'type']);

        $notifications = $this->notificationService->getPaginated($user, $filters, 15);

        $baseStats = $user->notifications()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread')
            ->first();

        $stats = [
            'total'         => (int) ($baseStats->total ?? 0),
            'unread'        => (int) ($baseStats->unread ?? 0),
            'clinics'       => $user->notifications()->where('data->type', 'clinic_created')->count(),
            'apps'          => $user->notifications()->where('data->type', 'clinic_app_build')->count(),
            'subscriptions' => $user->notifications()->where('data->type', 'subscription_alert')->count(),
        ];

        return view('admin.notifications.index', compact('notifications', 'filters', 'stats'));
    }

    /**
     * AJAX endpoint: fetch unread count and recent notifications for navbar.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = auth('web')->user();

        if (!$user) {
            return response()->json(['unread_count' => 0, 'recent' => []]);
        }

        $unreadCount = $this->notificationService->getUnreadCount($user);
        $recentNotifications = $this->notificationService->getRecent($user, 7)->map(function ($n) {
            return [
                'id'         => $n->id,
                'title'      => $n->data['title'] ?? 'إشعار إداري',
                'message'    => $n->data['message'] ?? '',
                'url'        => route('admin.notifications.read', $n->id),
                'icon'       => $n->data['icon'] ?? 'notifications',
                'color'      => $n->data['color'] ?? 'primary',
                'type'       => $n->data['type'] ?? 'general',
                'is_read'    => !is_null($n->read_at),
                'time_ago'   => $n->created_at ? $n->created_at->diffForHumans() : '',
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'recent'       => $recentNotifications,
        ]);
    }

    /**
     * Mark a notification as read and redirect to target URL if requested.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth('web')->user();
        $notification = $this->notificationService->markAsRead($user, $id);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديد الإشعار كمقروء.',
            ]);
        }

        $targetUrl = $notification?->data['url'] ?? route('admin.notifications.index');
        return redirect()->to($targetUrl);
    }

    /**
     * Mark all notifications as read for current admin.
     */
    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth('web')->user();
        $count = $this->notificationService->markAllAsRead($user);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count'   => $count,
                'message' => 'تم تحديد جميع الإشعارات كمقروءة.',
            ]);
        }

        toastr()->success("تم تحديد {$count} إشعار كمقروء.");
        return redirect()->back();
    }

    /**
     * Delete a notification.
     */
    public function destroy(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth('web')->user();
        $deleted = $this->notificationService->delete($user, $id);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $deleted,
                'message' => 'تم حذف الإشعار بنجاح.',
            ]);
        }

        toastr()->success('تم حذف الإشعار بنجاح.');
        return redirect()->back();
    }

    /**
     * Clear all read notifications.
     */
    public function clearRead(Request $request): RedirectResponse
    {
        $user = auth('web')->user();
        $count = $this->notificationService->clearAllRead($user);

        toastr()->success("تم مسح {$count} إشعار مقروء بنجاح.");
        return redirect()->back();
    }
}
