<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every Inventoros event the plugin routed, once: the unique
 * (organization_id, dedupe_key) index turns a hook that fires twice for the
 * same occurrence into one event.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plg_teams_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('type', 48);
            $table->string('dedupe_key', 191);
            $table->json('payload');
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->unique(['organization_id', 'dedupe_key'], 'plg_teams_events_org_dedupe_uq');
            $table->index(['organization_id', 'occurred_at'], 'plg_teams_events_org_time_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plg_teams_events');
    }
};
