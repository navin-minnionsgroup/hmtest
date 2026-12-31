<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('code', 32);
            $table->string('meal_plan', 32)->default('room_only');
            $table->boolean('is_refundable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('cancellation_policy')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['property_id', 'code'], 'uq_rateplan_property_code');
        });

        Schema::create('rate_plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rate_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            $table->index(['property_id', 'room_type_id', 'valid_from'], 'idx_rpp_dates');
        });

        Schema::create('seasonal_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rate_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('adjustment_percent', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('rate_restrictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rate_plan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('applies_on');
            $table->boolean('stop_sell')->default(false);
            $table->unsignedSmallInteger('min_stay')->nullable();
            $table->unsignedSmallInteger('max_stay')->nullable();
            $table->boolean('closed_on_arrival')->default(false);
            $table->boolean('closed_on_departure')->default(false);
            $table->timestamps();
            $table->index(['property_id', 'applies_on'], 'idx_restrictions_date');
        });

        Schema::create('tax_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('tax_type', 16)->default('gst'); // gst | cgst_sgst handled at calc time
            $table->decimal('rate_percent', 8, 3)->default(0);
            $table->string('sac_code', 16)->nullable();
            $table->string('applies_to', 32)->default('room'); // room|restaurant|all
            $table->decimal('amount_from', 14, 2)->nullable();
            $table->decimal('amount_to', 14, 2)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['property_id', 'effective_from', 'is_active'], 'idx_tax_effective');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rules');
        Schema::dropIfExists('rate_restrictions');
        Schema::dropIfExists('seasonal_rates');
        Schema::dropIfExists('rate_plan_prices');
        Schema::dropIfExists('rate_plans');
    }
};
