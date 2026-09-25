<?php

namespace Tests;

use App\Models\Landlord\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::connection('landlord')->hasTable('tenants') || !Tenant::where('subdomain', 'acme')->exists()) {
            $this->seed(DatabaseSeeder::class);
        }
    }
}
