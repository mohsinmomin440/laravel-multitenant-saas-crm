<?php

namespace App\Http\Middleware;

use App\Models\Landlord\Tenant;
use App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function __construct(
        protected TenantManager $tenantManager
    ) {}

    /**
     * Handle an incoming request and switch to the matching tenant database.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $subdomain = $this->resolveSubdomain($request);

        if (!$subdomain) {
            // Default demo tenant for local development convenience if none specified
            $subdomain = 'acme';
        }

        $tenant = Tenant::with('subscription')->where('subdomain', $subdomain)->first();

        if (!$tenant) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Tenant not found',
                    'subdomain' => $subdomain,
                ], 404);
            }

            abort(404, "Tenant '{$subdomain}' does not exist on this platform.");
        }

        if ($tenant->isSuspended()) {
            abort(403, "Tenant '{$tenant->name}' has been suspended. Please contact platform support.");
        }

        // Connect to tenant database
        $this->tenantManager->setTenant($tenant);

        // Store tenant in session
        if ($request->hasSession()) {
            $request->session()->put('current_tenant_subdomain', $subdomain);
        }

        // Share tenant metadata with Inertia views
        Inertia::share([
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'subdomain' => $tenant->subdomain,
                'status' => $tenant->status,
                'subscription' => $tenant->subscription,
            ],
        ]);

        return $next($request);
    }

    /**
     * Determine subdomain from Header, Query parameter, Subdomain URL, or Session.
     */
    protected function resolveSubdomain(Request $request): ?string
    {
        // 1. API or custom header
        $header = $request->header('X-Tenant');
        if (is_string($header)) {
            return strtolower(trim($header));
        }

        // 2. Explicit query param (e.g. ?tenant=acme)
        $query = $request->query('tenant');
        if (is_string($query)) {
            return strtolower(trim($query));
        }

        // 3. Subdomain extraction from HTTP Host
        $host = $request->getHost();
        $parts = explode('.', $host);

        // e.g. "acme.crm.example.com" or "acme.localhost"
        if (count($parts) >= 2) {
            $candidate = strtolower($parts[0]);
            // Exclude non-tenant subdomains
            if (!in_array($candidate, ['www', 'app', 'api', 'admin', 'localhost', '127'], true)) {
                return $candidate;
            }
        }

        // 4. Session cache
        if ($request->hasSession() && $request->session()->has('current_tenant_subdomain')) {
            return $request->session()->get('current_tenant_subdomain');
        }

        return null;
    }
}
