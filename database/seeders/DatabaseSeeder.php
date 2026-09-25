<?php

namespace Database\Seeders;

use App\Models\Landlord\Tenant;
use App\Services\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's landlord and default tenant databases.
     */
    public function run(): void
    {
        $this->command->info('Running Landlord Schema Migrations...');

        Artisan::call('migrate', [
            '--database' => 'landlord',
            '--force' => true,
        ]);

        $this->command->info('Landlord migrations completed.');

        $tenantManager = app(TenantManager::class);

        // 1. Provision Acme Corporation
        if (!Tenant::where('subdomain', 'acme')->exists()) {
            $this->command->info('Provisioning Acme Corporation Tenant...');
            $tenantManager->createTenant([
                'name' => 'Acme Corporation',
                'subdomain' => 'acme',
                'plan_tier' => 'professional',
                'seat_limit' => 20,
                'owner_name' => 'John Doe (Owner)',
                'owner_email' => 'owner@acme.com',
                'owner_password' => 'Password@123',
            ]);
            $this->command->info('Acme tenant provisioned with credentials: owner@acme.com / Password@123');
        }

        // 2. Provision Globex Industries (for cross-tenant security verification)
        if (!Tenant::where('subdomain', 'globex')->exists()) {
            $this->command->info('Provisioning Globex Industries Tenant...');
            $tenantManager->createTenant([
                'name' => 'Globex Industries',
                'subdomain' => 'globex',
                'plan_tier' => 'enterprise',
                'seat_limit' => 50,
                'owner_name' => 'Hank Scorpio',
                'owner_email' => 'scorpio@globex.com',
                'owner_password' => 'Password@123',
            ]);
            $this->command->info('Globex tenant provisioned with credentials: scorpio@globex.com / Password@123');
        }
    }
}
