<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use App\Support\RequestPath;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectWritesDuringMigration
{
    /**
     * Block mutating HTTP requests when the platform migration write-lock is active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        // Locale-aware: admin pages are also served under /ar/admin and /en/admin.
        if (RequestPath::is($request, 'admin/maintenance*', 'admin/logout', 'logout', 'up')) {
            return $next($request);
        }

        if (! PlatformSetting::isWriteLocked()) {
            return $next($request);
        }

        $reason = PlatformSetting::getWriteLockReason();
        $message = __('النظام في وضع قفل الكتابة مؤقتاً أثناء أعمال الترحيل. يرجى المحاولة بعد قليل.');

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'code' => 'PLATFORM_WRITE_LOCKED',
                'reason' => $reason,
                'message' => $message,
            ], 503);
        }

        return response()->view('mobile.maintenance', [
            'maintenanceMessage' => $message,
            'endTime' => PlatformSetting::get('mobile_maintenance_end_time'),
        ], 503);
    }
}
