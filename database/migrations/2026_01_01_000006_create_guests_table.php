<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('mobile', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country', 64)->default('India');
            $table->string('nationality', 64)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('preferences')->nullable();
            $table->text('notes')->nullable();
            $table->string('corporate_affiliation')->nullable();
            $table->string('guest_type', 24)->default('individual'); // individual|corporate|agent
            $table->boolean('is_blacklisted')->default(false);
            $table->text('blacklist_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'mobile'], 'idx_guests_tenant_mobile');
            $table->index(['tenant_id', 'email'], 'idx_guests_tenant_email');
        });

        Schema::create('guest_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 32)->default('id_proof');
            $table->string('document_number_encrypted')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_documents');
        Schema::dropIfExists('guests');
    }
};
