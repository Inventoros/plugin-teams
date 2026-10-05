<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where messages go: a Teams Workflows webhook URL (encrypted; its signature
 * is the secret). Health and the per-channel rate limit live here. `kind`
 * leaves room for other delivery methods later (Microsoft Graph, a bot).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plg_teams_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('kind', 16)->default('workflow');
            $table->text('webhook_url');
            $table->unsignedSmallInteger('rate_per_minute')->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failure_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamps();

            $table->index('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plg_teams_channels');
    }
};
