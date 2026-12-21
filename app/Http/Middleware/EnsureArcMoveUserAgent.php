<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureArcMoveUserAgent
{
    public const REQUIRED_USER_AGENT_PREFIX = 'ArcMoveAndroid/';

    public const WINDOWS_USER_AGENT_PREFIX = 'ArcMove-Windows/';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userAgent = (string) $request->header('User-Agent', '');

        if (! $this->isAllowedUserAgent($userAgent)) {
            return response()->json([
                'status' => 'error',
                'code' => 'INVALID_USER_AGENT',
                'message' => 'Header User-Agent tidak valid. Gunakan klien resmi ArcMove Android atau ArcMove Windows.',
            ], Response::HTTP_FORBIDDEN);
        }

        $accept = strtolower((string) $request->header('Accept', ''));

        if (! str_contains($accept, 'application/json')) {
            return response()->json([
                'status' => 'error',
                'code' => 'INVALID_ACCEPT_HEADER',
                'message' => 'Header Accept wajib menyertakan application/json.',
            ], Response::HTTP_NOT_ACCEPTABLE);
        }

        return $next($request);
    }

    private function isAllowedUserAgent(string $userAgent): bool
    {
        if (str_starts_with($userAgent, self::REQUIRED_USER_AGENT_PREFIX)) {
            return true;
        }

        return preg_match('/^ArcMove-Windows\/[0-9A-Za-z._-]+/', $userAgent) === 1;
    }
}
