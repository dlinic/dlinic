<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Receives the browser's Content-Security-Policy violation reports, so anything the policy
 * blocks on a real screen shows up in the log. Each distinct violation is logged once an hour.
 */
class CspReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $payload = json_decode((string) $request->getContent(), true);
        $report = is_array($payload) ? ($payload['csp-report'] ?? $payload[0]['body'] ?? $payload) : [];
        if (! is_array($report)) {
            return response()->noContent();
        }

        $entry = [
            'page' => mb_substr((string) ($report['document-uri'] ?? $report['documentURL'] ?? ''), 0, 200),
            'directive' => mb_substr((string) ($report['effective-directive'] ?? $report['violated-directive'] ?? $report['effectiveDirective'] ?? ''), 0, 60),
            'blocked' => mb_substr((string) ($report['blocked-uri'] ?? $report['blockedURL'] ?? ''), 0, 200),
            'source' => mb_substr((string) ($report['source-file'] ?? $report['sourceFile'] ?? ''), 0, 200),
            'line' => (int) ($report['line-number'] ?? $report['lineNumber'] ?? 0),
            'sample' => mb_substr((string) ($report['script-sample'] ?? $report['sample'] ?? ''), 0, 120),
        ];
        // Query strings may carry tokens: keep only the path.
        foreach (['page', 'blocked', 'source'] as $field) {
            $entry[$field] = (string) strtok($entry[$field], '?');
        }

        if (Cache::add('csp-report:'.sha1(json_encode($entry)), 1, 3600)) {
            // Anyone can post here, so made-up reports could fill the log: at most 200 lines an hour.
            $hourKey = 'csp-report-count:'.now()->format('YmdH');
            Cache::add($hourKey, 0, 3700);
            if (Cache::increment($hourKey) <= 200) {
                Log::warning('[csp] blocked', $entry);
            }
        }

        return response()->noContent();
    }
}
