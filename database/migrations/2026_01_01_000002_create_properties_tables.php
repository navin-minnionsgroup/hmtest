<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country', 64)->default('India');
            $table->string('pin_code', 16)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('gstin', 20)->nullable();
            $table->string('pan', 16)->nullable();
            $table->string('currency', 8)->default('INR');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->time('check_in_time')->default('14:00:00');
            $table->time('check_out_time')->default('11:00:00');
            $table->string('invoice_prefix', 16)->default('INV');
            $table->string('registration_details')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tenant_id', 'code'], 'uq_property_tenant_code');
            $table->index(['tenant_id', 'status'], 'idx_prop_tenant_status');
        });

        Schema::table('user_property_access', function (Blueprint $table) {
            $table->foreign('property_id', 'fk_upa_property')->references('id')->on('properties')->cascadeOnDelete();
        });

        Schema::create('property_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('early_checkin_charge', 12, 2)->default(0);
            $table->decimal('late_checkout_charge', 12, 2)->default(0);
            $table->decimal('extra_adult_charge_default', 12, 2)->default(0);
            $table->decimal('extra_child_charge_default', 12, 2)->default(0);
            $table->json('aiosell_settings')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('property_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 32)->default('other');
            $table->string('file_name');
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('property_settings');
        Schema::dropIfExists('properties');
    }
};
