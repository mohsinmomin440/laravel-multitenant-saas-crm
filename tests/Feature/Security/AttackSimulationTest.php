<?php

namespace Tests\Feature\Security;

use App\Models\Landlord\Tenant;
use App\Models\Tenant\Lead;
use App\Models\Tenant\User;
use App\Services\TenantManager;
use App\Services\TwoFactorService;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttackSimulationTest extends TestCase
{
    protected Tenant $acmeTenant;
    protected Tenant $globexTenant;
    protected TenantManager $tenantManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);
        $this->acmeTenant = Tenant::where('subdomain', 'acme')->firstOrFail();
        $this->globexTenant = Tenant::where('subdomain', 'globex')->firstOrFail();
    }

    /**
     * 1. Auth Bypass Test:
     * Request protected routes without session. Expected: Redirect to login + OWASP security headers.
     */
    public function test_auth_bypass_is_blocked_and_security_headers_are_present(): void
    {
        $response = $this->withHeaders(['X-Tenant' => 'acme'])
            ->get('/dashboard');

        $response->assertRedirect('/login');

        // Verify OWASP Security Headers
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('default-src', $response->headers->get('Content-Security-Policy'));
    }

    /**
     * 2. Cross-Tenant Isolation Test:
     * Querying Tenant B's data from Tenant A's connection pool must fail with 404.
     */
    public function test_cross_tenant_isolation_prevents_leakage(): void
    {
        // 1. Switch to Globex and retrieve a Globex lead ID
        $this->tenantManager->setTenant($this->globexTenant);
        $globexLead = Lead::first();

        // 2. Switch back to Acme
        $this->tenantManager->setTenant($this->acmeTenant);
        $acmeOwner = User::where('role', 'owner')->firstOrFail();

        // 3. Attempt to fetch/update Globex Lead from Acme session
        $response = $this->actingAs($acmeOwner)
            ->withHeaders(['X-Tenant' => 'acme'])
            ->patch("/leads/{$globexLead->id}/stage", [
                'status' => 'won',
            ]);

        $response->assertNotFound();
    }

    /**
     * 3. SQL Injection Resistance Test:
     * High-entropy SQL injection vectors in search queries must be safely escaped by PDO.
     */
    public function test_sql_injection_resistance_in_pipeline_filters(): void
    {
        $this->tenantManager->setTenant($this->acmeTenant);
        $acmeOwner = User::where('role', 'owner')->firstOrFail();

        $sqliPayloads = [
            "' OR '1'='1",
            "1'; DROP TABLE crm_leads; --",
            "' UNION SELECT null, null, null, null, null--",
            "admin'--",
            "' OR 1=1 #",
        ];

        foreach ($sqliPayloads as $payload) {
            $response = $this->actingAs($acmeOwner)
                ->withHeaders(['X-Tenant' => 'acme'])
                ->get("/pipeline?search=" . urlencode($payload));

            $response->assertOk();
        }

        // Verify crm_leads table was not dropped
        $this->assertTrue(Lead::count() > 0);
    }

    /**
     * 4. MFA Enforcement Test:
     * Bypassing TOTP challenge to access internal routes must be blocked.
     */
    public function test_mfa_enforcement_blocks_direct_dashboard_access(): void
    {
        $this->tenantManager->setTenant($this->acmeTenant);
        $twoFactorService = app(TwoFactorService::class);
        $secret = $twoFactorService->generateSecret();

        // Configure user with 2FA enabled and ensure unlocked
        $user = User::firstOrFail();
        $user->update([
            'totp_secret' => $secret,
            'totp_enabled' => true,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        // Attempt login
        $loginResponse = $this->withHeaders(['X-Tenant' => 'acme'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ]);

        $loginResponse->assertRedirect(route('mfa.show'));
        $this->assertTrue(session('auth.mfa_pending'));

        // Attempt to bypass directly to dashboard while mfa_pending is true
        $bypassResponse = $this->withHeaders(['X-Tenant' => 'acme'])
            ->get('/dashboard');

        $bypassResponse->assertRedirect(route('mfa.show'));

        // Reset user 2FA
        $user->update(['totp_enabled' => false, 'totp_secret' => null]);
    }

    /**
     * 5. Brute Force Account Lockout Test:
     * 5 consecutive failed attempts trigger account lockout.
     */
    public function test_brute_force_triggers_account_lockout(): void
    {
        $this->tenantManager->setTenant($this->acmeTenant);
        $user = User::firstOrFail();
        $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);

        for ($i = 1; $i <= 5; $i++) {
            $this->withHeaders(['X-Tenant' => 'acme'])
                ->post('/login', [
                    'email' => $user->email,
                    'password' => 'WrongPassword999!',
                ]);
        }

        $freshUser = $user->fresh();
        $this->assertTrue($freshUser->isLocked());
        $this->assertNotNull($freshUser->locked_until);

        // 6th attempt must be rejected with lockout message
        $lockoutResponse = $this->withHeaders(['X-Tenant' => 'acme'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123', // even with correct password!
            ]);

        $lockoutResponse->assertSessionHasErrors('email');

        // Cleanup
        $user->resetFailedLogins();
    }
}
