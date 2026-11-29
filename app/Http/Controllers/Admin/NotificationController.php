<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminNotificationService;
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
        $recentNotifications = $this->notificationService->getRecent($user, 7)->map(function ($n) use ($request) {
            return [
                'id'         => $n->id,
                'title'      => $n->data['title'] ?? 'إشعار إداري',
                'message'    => $n->data['message'] ?? '',
                'url'        => route('admin.notifications.mark-read', $n->id),
                'target_url' => $this->resolveSafeRedirectUrl($request, $n->data['url'] ?? null),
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
     * Mark a notification as read and redirect to a validated internal target URL.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth('web')->user();
        $notification = $this->notificationService->markAsRead($user, $id);
        $targetUrl = $this->resolveSafeRedirectUrl($request, $notification?->data['url'] ?? null);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => 'تم تحديد الإشعار كمقروء.',
                'redirect_url' => $targetUrl,
            ]);
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Resolve a safe internal redirect URL to prevent open redirect attacks.
     */
    protected function resolveSafeRedirectUrl(Request $request, mixed $targetUrl): string
    {
        $fallback = route('admin.notifications.index');

        if (!is_string($targetUrl)) {
            return $fallback;
        }

        $targetUrl = trim($targetUrl);

        // Reject empty values, control characters, and backslashes (e.g. /\evil.com)
        if ($targetUrl === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $targetUrl) === 1) {
            return $fallback;
        }

        // Allow local relative paths starting with a single '/' (reject protocol-relative '//')
        if (str_starts_with($targetUrl, '/')) {
            return str_starts_with($targetUrl, '//') ? $fallback : $targetUrl;
        }

        $parts = parse_url($targetUrl);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return $fallback;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return $fallback;
        }

        $targetPort = $parts['port'] ?? null;
        $requestHost = strtolower($request->getHost());
        $requestPort = $request->getPort();

        if ($host === $requestHost) {
            if ($targetPort !== null && $requestPort !== null && (int) $targetPort !== (int) $requestPort) {
                return $fallback;
            }

            return $targetUrl;
        }

        $appUrlParts = parse_url((string) config('app.url'));
        $appHost = is_array($appUrlParts) ? strtolower($appUrlParts['host'] ?? '') : '';
        $appPort = is_array($appUrlParts) ? ($appUrlParts['port'] ?? null) : null;

        if ($appHost !== '' && $host === $appHost) {
            if ($targetPort !== null && $appPort !== null && (int) $targetPort !== (int) $appPort) {
                return $fallback;
            }

            return $targetUrl;
        }

        return $fallback;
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
