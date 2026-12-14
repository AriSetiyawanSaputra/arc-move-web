<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureArcMoveUserAgent
{
    public const REQUIRED_USER_AGENT_PREFIX = 'ArcMoveAndroid/';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userAgent = (string) $request->header('User-Agent', '');

        if (! str_starts_with($userAgent, self::REQUIRED_USER_AGENT_PREFIX)) {
            return response()->json([
                'status' => 'error',
                'code' => 'INVALID_USER_AGENT',
                'message' => 'Header User-Agent tidak valid. Gunakan klien resmi ArcMove Android.',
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
}
