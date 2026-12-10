<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePresensiService
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = trim((string) config('services.presensi_internal.token', ''));
        $providedToken = trim((string) $request->header('X-Presensi-Service-Token', ''));

        if ($configuredToken === '' || $providedToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
