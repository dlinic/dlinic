<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalize NativePHP Android / WebView requests whose body arrives without a proper
 * Content-Type (raw JSON or url-encoded payload). Runs globally, before the route
 * middleware stacks (CSRF validation, validation, tenancy), so every layer sees the
 * parsed input.
 *
 * This logic previously lived at the top of IdentifyTenant; it was split out when
 * IdentifyTenant moved into the web/api groups (after the session is started).
 */
class NormalizeNativeRequestBody
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->server->has('CONTENT_TYPE') && $request->server->has('HTTP_CONTENT_TYPE')) {
            $request->server->set('CONTENT_TYPE', $request->server->get('HTTP_CONTENT_TYPE'));
        }

        if (in_array(strtoupper($request->getMethod()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $rawInput = $GLOBALS['__rawInput'] ?? null;
            if (empty($rawInput)) {
                $rawInput = $request->getContent();
            }

            if (! empty($rawInput)) {
                $trimmed = trim($rawInput);
                if (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
                    $json = json_decode($trimmed, true);
                    if (is_array($json)) {
                        $request->request->add($json);
                        $request->setJson(new \Symfony\Component\HttpFoundation\InputBag($json));
                        if (! $request->headers->has('CONTENT_TYPE')) {
                            $request->headers->set('CONTENT_TYPE', 'application/json');
                        }
                    }
                } elseif (str_contains($trimmed, '=') && empty($request->request->all())) {
                    parse_str($trimmed, $parsed);
                    if (is_array($parsed)) {
                        $request->request->add($parsed);
                    }
                }
            }
        }

        return $next($request);
    }
}
