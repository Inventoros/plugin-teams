<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The delivery log: one row per message to one channel (an event, a digest
 * of held events, or a test message), with its status, attempts and last
 * error. Events held for a digest or for quiet hours point at the digest
 * delivery that carried them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plg_teams_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('plg_teams_channels')->cascadeOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('plg_teams_rules')->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('plg_teams_events')->cascadeOnDelete();
            $table->unsignedBigInteger('digest_id')->nullable();
            $table->string('kind', 12);
            $table->string('status', 12);
            $table->string('summary', 255)->nullable();
            $table->timestamp('deliver_after')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->unsignedSmallInteger('last_status_code')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['rule_id', 'event_id'], 'plg_teams_deliv_rule_event_uq');
            $table->index(['organization_id', 'status'], 'plg_teams_deliv_org_status_idx');
            $table->index(['status', 'deliver_after'], 'plg_teams_deliv_status_due_idx');
            $table->index('digest_id', 'plg_teams_deliv_digest_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plg_teams_deliveries');
    }
};
