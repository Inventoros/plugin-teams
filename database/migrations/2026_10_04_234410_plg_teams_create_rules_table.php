<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Routing rules: which event types go to which channel, with filters, quiet
 * hours and digest mode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plg_teams_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('plg_teams_channels')->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('events');
            $table->json('filters')->nullable();
            $table->string('quiet_start', 5)->nullable();
            $table->string('quiet_end', 5)->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->string('digest', 8)->default('off');
            $table->unsignedTinyInteger('digest_hour')->default(8);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plg_teams_rules');
    }
};
