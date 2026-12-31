<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_amenities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 32);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('max_occupancy')->default(2);
            $table->unsignedSmallInteger('adult_capacity')->default(2);
            $table->unsignedSmallInteger('child_capacity')->default(0);
            $table->unsignedSmallInteger('base_occupancy')->default(2);
            $table->string('bed_configuration')->nullable();
            $table->decimal('base_rate', 12, 2)->default(0);
            $table->decimal('extra_adult_charge', 12, 2)->default(0);
            $table->decimal('extra_child_charge', 12, 2)->default(0);
            $table->json('images')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['property_id', 'code'], 'uq_roomtype_property_code');
            $table->index(['tenant_id', 'property_id', 'is_active'], 'idx_rt_tenant_prop');
        });

        Schema::create('room_type_amenities', function (Blueprint $table) {
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_amenity_id')->constrained()->cascadeOnDelete();
            $table->primary(['room_type_id', 'room_amenity_id']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('room_number', 32);
            $table->string('floor')->nullable();
            $table->string('building')->nullable();
            $table->string('occupancy_status', 24)->default('available')->index();
            $table->string('housekeeping_status', 24)->default('inspected')->index();
            $table->string('maintenance_status', 24)->default('ok')->index();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['property_id', 'room_number'], 'uq_room_property_number');
            $table->index(['tenant_id', 'property_id', 'occupancy_status'], 'idx_rooms_tenant_prop_status');
            $table->index(['tenant_id', 'property_id', 'housekeeping_status'], 'idx_rooms_hk');
        });

        Schema::create('room_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['property_id', 'starts_on', 'ends_on'], 'idx_blocks_dates');
        });

        Schema::create('room_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('field', 32)->default('occupancy_status');
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_status_histories');
        Schema::dropIfExists('room_blocks');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('room_type_amenities');
        Schema::dropIfExists('room_types');
        Schema::dropIfExists('room_amenities');
    }
};
