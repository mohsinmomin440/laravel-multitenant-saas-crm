<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('tenant')->create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id')->nullable();
            $table->string('action_type', 100);
            $table->string('target_entity', 100);
            $table->uuid('target_id');
            $table->json('old_state')->nullable();
            $table->json('new_state')->nullable();
            $table->string('ip_address', 45);
            $table->string('user_agent', 255);
            $table->timestamp('recorded_at')->useCurrent();

            $table->index(['target_entity', 'target_id'], 'idx_entity');
            $table->index('user_id', 'idx_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('audit_logs');
    }
};
