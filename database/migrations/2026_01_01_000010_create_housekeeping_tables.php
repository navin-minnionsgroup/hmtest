<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('housekeeping_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task_type', 24)->default('checkout_cleaning'); // checkout_cleaning|stayover|deep_clean|inspection
            $table->string('status', 24)->default('pending')->index(); // pending|assigned|cleaning|cleaned|inspected|ready|cancelled
            $table->string('priority', 16)->default('normal');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'property_id', 'status'], 'idx_hk_tenant_prop_status');
            $table->index(['assigned_to', 'status'], 'idx_hk_assignee_status');
        });

        Schema::create('housekeeping_task_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('housekeeping_task_id')->constrained()->cascadeOnDelete();
            $table->string('action', 32);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('housekeeping_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('housekeeping_task_id')->constrained()->cascadeOnDelete();
            $table->string('item');
            $table->boolean('is_checked')->default(false);
            $table->timestamps();
        });

        Schema::create('lost_and_found_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->text('description')->nullable();
            $table->string('found_location')->nullable();
            $table->timestamp('found_at');
            $table->string('found_by')->nullable();
            $table->string('status', 24)->default('stored')->index(); // stored|returned|disposed
            $table->string('handed_to')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('housekeeping_linen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('item_name');
            $table->string('location')->nullable();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('par_level')->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'property_id'], 'idx_linen_tenant_prop');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('housekeeping_linen');
        Schema::dropIfExists('lost_and_found_items');
        Schema::dropIfExists('housekeeping_checklist_items');
        Schema::dropIfExists('housekeeping_task_logs');
        Schema::dropIfExists('housekeeping_tasks');
    }
};
