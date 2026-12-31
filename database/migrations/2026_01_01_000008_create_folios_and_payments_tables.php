<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Minimal Phase 2 folio/payment foundation; full billing engine lands in Phase 4.
        Schema::create('folios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('folio_number', 32);
            $table->string('status', 24)->default('open')->index();
            $table->decimal('balance_amount', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['property_id', 'folio_number'], 'uq_folio_property_number');
        });

        Schema::create('folio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folio_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 32)->default('room_charge');
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_amount', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('folio_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('payment_number', 32)->unique();
            $table->string('payment_method', 24)->default('cash');
            $table->decimal('amount', 12, 2);
            $table->string('reference')->nullable();
            $table->string('gateway_txn_id')->nullable()->unique();
            $table->string('status', 24)->default('success')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['property_id', 'created_at'], 'idx_pay_prop_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('folio_items');
        Schema::dropIfExists('folios');
    }
};
