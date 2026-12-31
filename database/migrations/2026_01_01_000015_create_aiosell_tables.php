<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aiosell_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('external_property_id')->nullable();
            $table->string('status', 24)->default('not_configured')->index(); // not_configured|pending|connected|error|suspended
            $table->text('credentials_encrypted')->nullable();
            $table->string('mapping_status', 24)->default('unmapped'); // unmapped|partial|complete
            $table->json('sync_settings')->nullable();
            $table->timestamp('last_inventory_sync_at')->nullable();
            $table->timestamp('last_rate_sync_at')->nullable();
            $table->timestamp('last_successful_sync_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('aiosell_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 24); // room_type|rate_plan
            $table->unsignedBigInteger('internal_id');
            $table->string('external_id')->nullable();
            $table->string('status', 24)->default('unmapped')->index(); // unmapped|mapped|error
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['property_id', 'entity_type', 'internal_id'], 'uq_aiosell_mapping_internal');
            $table->unique(['property_id', 'entity_type', 'external_id'], 'uq_aiosell_mapping_external');
        });

        Schema::create('aiosell_event_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('connection_id')->nullable()->constrained('aiosell_connections')->nullOnDelete();
            $table->string('direction', 16)->default('inbound'); // inbound|outbound
            $table->string('event_type', 32)->nullable();
            $table->string('external_event_id')->nullable();
            $table->string('external_booking_id')->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 24)->default('received')->index(); // received|processing|processed|failed|conflict|duplicate
            $table->text('error_message')->nullable();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['external_booking_id'], 'idx_aiosell_event_booking');
            $table->index(['property_id', 'status', 'created_at'], 'idx_aiosell_event_prop_status');
        });

        Schema::create('aiosell_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('connection_id')->constrained('aiosell_connections')->cascadeOnDelete();
            $table->string('sync_type', 32)->index(); // inventory|rates|reconciliation|test_connection
            $table->string('status', 24)->default('pending')->index(); // pending|success|failed
            $table->unsignedInteger('records_count')->default(0);
            $table->json('details')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('aiosell_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_log_id')->nullable()->constrained('aiosell_event_logs')->nullOnDelete();
            $table->foreignId('connection_id')->nullable()->constrained('aiosell_connections')->nullOnDelete();
            $table->string('conflict_type', 40)->index();
            $table->text('description')->nullable();
            $table->json('details')->nullable();
            $table->string('status', 24)->default('open')->index(); // open|resolved|ignored
            $table->text('resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32)->default('aiosell')->index();
            $table->string('provider_event_id')->nullable();
            $table->string('payload_hash', 64);
            $table->json('payload')->nullable();
            $table->string('status', 24)->default('received')->index();
            $table->timestamp('received_at');
            $table->timestamps();
            $table->unique(['source', 'provider_event_id'], 'uq_webhook_source_event');
            $table->index(['source', 'payload_hash'], 'idx_webhook_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('aiosell_conflicts');
        Schema::dropIfExists('aiosell_sync_logs');
        Schema::dropIfExists('aiosell_event_logs');
        Schema::dropIfExists('aiosell_mappings');
        Schema::dropIfExists('aiosell_connections');
    }
};
