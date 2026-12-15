<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Patient\MedicalAccessLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('medical.access:download,prescription')
 * Logs after a successful response only (a refused request opened nothing).
 * The subject id is the route's messageId, link or id parameter, in that order.
 */
class LogMedicalAccess
{
    public function __construct(private readonly MedicalAccessLogger $logger) {}

    public function handle(Request $request, Closure $next, string $action = 'view', string $subject = 'emr'): Response
    {
        $response = $next($request);

        if ($response->isSuccessful() && in_array($subject, MedicalAccessLogger::SUBJECTS, true)) {
            $route = $request->route();
            $id = $route?->parameter('messageId') ?? $route?->parameter('link') ?? $route?->parameter('id');
            $this->logger->record($request, $action, $subject, is_numeric($id) ? (int) $id : null);
        }

        return $response;
    }
}
