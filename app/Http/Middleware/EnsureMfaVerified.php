<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaVerified
{
    /**
     * Prevent authenticated users with pending 2FA from accessing protected resources.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && $request->session()->get('auth.mfa_pending', false)) {
            $allowedRoutes = ['mfa.show', 'mfa.verify', 'logout'];

            if (!in_array($request->route()?->getName(), $allowedRoutes, true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'error' => 'MFA verification required',
                        'message' => 'Please complete two-factor authentication to continue.',
                        'mfa_pending' => true,
                    ], 403);
                }

                return redirect()->route('mfa.show');
            }
        }

        return $next($request);
    }
}
