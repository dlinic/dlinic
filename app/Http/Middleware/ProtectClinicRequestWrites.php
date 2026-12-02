<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Tenancy\ClinicOperationLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProtectClinicRequestWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        $locks = app(ClinicOperationLock::class);

        return $locks->runForRequest(function () use ($request, $next, $locks): Response {
            $response = $next($request);
            if ($response instanceof StreamedResponse && $response->getCallback()) {
                $stream = $response->getCallback();
                $response->setCallback(fn () => $locks->runForRequest($stream));
            }

            return $response;
        });
    }
}
