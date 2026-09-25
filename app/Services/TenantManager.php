<?php

namespace App\Services;

use App\Models\Landlord\Subscription;
use App\Models\Landlord\Tenant;
use App\Models\Tenant\Lead;
use App\Models\Tenant\User;
use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantManager
{
    protected ?Tenant $currentTenant = null;

    /**
     * Get the current active tenant.
     */
    public function getTenant(): ?Tenant
    {
        return $this->currentTenant;
    }

    /**
     * Set the current active tenant and dynamically switch database connection.
     */
    public function setTenant(Tenant $tenant): void
    {
        $this->currentTenant = $tenant;

        // Configure the dynamic tenant connection
        config(['database.connections.tenant.database' => $tenant->database_name]);

        // Disconnect and purge existing tenant connection to prevent leakages
        DB::purge('tenant');
        DB::reconnect('tenant');

        // Bind into application container
        app()->instance('currentTenant', $tenant);
    }

    /**
     * Provision a new tenant with isolated physical database, subscription, and migrations.
     */
    public function createTenant(array $attributes): Tenant
    {
        $subdomain = Str::slug($attributes['subdomain']);
        $databaseName = 'tenant_' . str_replace('-', '_', $subdomain);

        // 1. Create physical database on MySQL server
        DB::connection('landlord')->statement("CREATE DATABASE IF NOT EXISTS `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

        // 2. Create landlord Tenant record
        $tenant = Tenant::create([
            'id' => (string) Str::uuid(),
            'name' => $attributes['name'],
            'subdomain' => $subdomain,
            'database_name' => $databaseName,
            'status' => 'active',
            'trial_ends_at' => now()->addDays(14),
        ]);

        // 3. Create default subscription
        Subscription::create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'plan_tier' => $attributes['plan_tier'] ?? 'professional',
            'seat_limit' => $attributes['seat_limit'] ?? 20,
            'status' => 'active',
            'renews_at' => now()->addMonth(),
        ]);

        // 4. Run tenant schema migrations
        $this->migrateTenant($tenant);

        // 5. Seed owner and sample data if requested
        if (!empty($attributes['owner_email'])) {
            $this->seedTenant($tenant, [
                'name' => $attributes['owner_name'] ?? 'Admin User',
                'email' => $attributes['owner_email'],
                'password' => $attributes['owner_password'] ?? 'Password@123',
            ]);
        }

        return $tenant;
    }

    /**
     * Run migrations strictly inside the tenant's isolated database.
     */
    public function migrateTenant(Tenant $tenant): void
    {
        $this->setTenant($tenant);

        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);
    }

    /**
     * Seed initial tenant owner and sample enterprise CRM leads.
     */
    public function seedTenant(Tenant $tenant, array $ownerData): User
    {
        $this->setTenant($tenant);

        // Create tenant owner
        $owner = User::firstOrCreate(
            ['email' => $ownerData['email']],
            [
                'id' => (string) Str::uuid(),
                'name' => $ownerData['name'],
                'password' => Hash::make($ownerData['password']),
                'role' => 'owner',
                'totp_enabled' => false,
                'failed_login_attempts' => 0,
            ]
        );

        // Create secondary manager user
        $manager = User::firstOrCreate(
            ['email' => 'sarah@' . $tenant->subdomain . '.com'],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Sarah Connor (Sales VP)',
                'password' => Hash::make('Password@123'),
                'role' => 'manager',
                'totp_enabled' => false,
                'failed_login_attempts' => 0,
            ]
        );

        // Seed sample CRM Leads
        $sampleLeads = [
            [
                'first_name' => 'Alex',
                'last_name' => 'Mercer',
                'company_name' => 'Cyberdyne Systems',
                'email' => 'alex.mercer@cyberdyne.io',
                'phone' => '+1 (555) 019-2834',
                'status' => 'proposal',
                'estimated_deal_value' => 75000.00,
                'assigned_user_id' => $owner->id,
                'notes' => 'Enterprise SLA contract discussion underway.',
            ],
            [
                'first_name' => 'Elena',
                'last_name' => 'Rostova',
                'company_name' => 'AeroDynamics Global',
                'email' => 'elena@aerodynamics.com',
                'phone' => '+1 (555) 438-9102',
                'status' => 'qualified',
                'estimated_deal_value' => 120000.00,
                'assigned_user_id' => $manager->id,
                'notes' => 'Technical evaluation passed. Scheduling security audit review.',
            ],
            [
                'first_name' => 'Marcus',
                'last_name' => 'Vance',
                'company_name' => 'Quantum Health',
                'email' => 'mvance@quantumhealth.org',
                'phone' => '+1 (555) 781-4921',
                'status' => 'negotiation',
                'estimated_deal_value' => 89500.00,
                'assigned_user_id' => $owner->id,
                'notes' => 'Pricing discount requested for 3-year commitment.',
            ],
            [
                'first_name' => 'Chloe',
                'last_name' => 'Bennett',
                'company_name' => 'OmniCorp Logistics',
                'email' => 'chloe@omnicorp.com',
                'phone' => '+1 (555) 234-8890',
                'status' => 'new',
                'estimated_deal_value' => 45000.00,
                'assigned_user_id' => $manager->id,
                'notes' => 'Inbound demo request from marketing campaign.',
            ],
            [
                'first_name' => 'David',
                'last_name' => 'Kim',
                'company_name' => 'Nexus FinTech',
                'email' => 'dkim@nexusfintech.io',
                'phone' => '+1 (555) 887-1234',
                'status' => 'won',
                'estimated_deal_value' => 150000.00,
                'assigned_user_id' => $owner->id,
                'notes' => 'Master Services Agreement executed and signed.',
            ],
            [
                'first_name' => 'Sophia',
                'last_name' => 'Martinez',
                'company_name' => 'Solaris Energy',
                'email' => 'smartinez@solarisenergy.net',
                'phone' => '+1 (555) 901-4456',
                'status' => 'contacted',
                'estimated_deal_value' => 38000.00,
                'assigned_user_id' => $manager->id,
                'notes' => 'Discovery call completed. Sending product whitepaper.',
            ],
        ];

        foreach ($sampleLeads as $lead) {
            Lead::firstOrCreate(['email' => $lead['email']], $lead);
        }

        return $owner;
    }
}
