<?php

namespace Tests\Feature;

use App\Models\Landlord\Tenant;
use App\Models\Tenant\AuditLog;
use App\Models\Tenant\Lead;
use App\Models\Tenant\User;
use App\Services\TenantManager;
use Illuminate\Support\Str;
use Tests\TestCase;

class PipelineAndAuditTest extends TestCase
{
    protected Tenant $tenant;
    protected TenantManager $tenantManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);
        $this->tenant = Tenant::where('subdomain', 'acme')->firstOrFail();
        $this->tenantManager->setTenant($this->tenant);
    }

    /**
     * Test Lead Creation and automatic immutable AuditLog entry.
     */
    public function test_lead_creation_records_audit_trail(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();

        $response = $this->actingAs($owner)
            ->withHeaders(['X-Tenant' => 'acme'])
            ->post('/leads', [
                'first_name' => 'Alexander',
                'last_name' => 'Hamilton',
                'company_name' => 'Treasury Global',
                'email' => 'hamilton@treasury.gov',
                'phone' => '+1 (555) 332-1100',
                'status' => 'new',
                'estimated_deal_value' => 95000.00,
                'notes' => 'Priority federal procurement opportunity.',
            ]);

        $response->assertSessionHas('message');

        $lead = Lead::where('email', 'hamilton@treasury.gov')->firstOrFail();
        $this->assertEquals(95000.00, $lead->estimated_deal_value);

        // Verify audit log
        $audit = AuditLog::where('target_entity', 'Lead')
            ->where('target_id', $lead->id)
            ->where('action_type', 'lead.created')
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals($owner->id, $audit->user_id);
    }

    /**
     * Test Kanban Stage Transition and State Diff tracking in AuditLog.
     */
    public function test_kanban_stage_transition_records_pre_and_post_state_diff(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $lead = Lead::create([
            'first_name' => 'Demo',
            'last_name' => 'Transition',
            'company_name' => 'StageCorp',
            'email' => 'stage@transition.com',
            'status' => 'new',
            'estimated_deal_value' => 50000.00,
        ]);
        $initialStage = 'new';
        $newStage = 'won';

        $response = $this->actingAs($owner)
            ->withHeaders(['X-Tenant' => 'acme'])
            ->patchJson("/leads/{$lead->id}/stage", [
                'status' => $newStage,
            ]);

        $response->assertOk();
        $this->assertEquals($newStage, $lead->fresh()->status);

        // Verify state diff
        $audit = AuditLog::where('target_entity', 'Lead')
            ->where('target_id', $lead->id)
            ->where('action_type', 'lead.stage_transition')
            ->latest('recorded_at')
            ->firstOrFail();

        $this->assertEquals($initialStage, $audit->old_state['status']);
        $this->assertEquals($newStage, $audit->new_state['status']);
    }

    /**
     * Test Mobile Bearer API authentication and lead query via Sanctum.
     */
    public function test_mobile_api_token_issue_and_lead_endpoint_access(): void
    {
        $owner = User::where('role', 'owner')->firstOrFail();
        $owner->update(['totp_enabled' => false, 'failed_login_attempts' => 0, 'locked_until' => null]);

        // 1. Issue token
        $tokenResponse = $this->withHeaders(['X-Tenant' => 'acme'])
            ->postJson('/api/v1/auth/token', [
                'email' => $owner->email,
                'password' => 'Password@123',
                'device_name' => 'iOS iPad Pro',
            ]);

        $tokenResponse->assertOk();
        $token = $tokenResponse->json('token');
        $this->assertNotEmpty($token);

        // 2. Consume /api/v1/leads with Bearer token
        $apiResponse = $this->withHeaders([
            'X-Tenant' => 'acme',
            'Authorization' => "Bearer {$token}",
        ])->getJson('/api/v1/leads');

        $apiResponse->assertOk();
        $apiResponse->assertJsonStructure([
            'status',
            'data' => [
                'data',
                'current_page',
            ],
        ]);
    }
}
