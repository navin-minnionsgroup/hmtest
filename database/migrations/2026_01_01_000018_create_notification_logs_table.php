<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 16); // email|sms|whatsapp
            $table->string('template', 48);
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->string('status', 16)->default('sent'); // sent|failed|skipped
            $table->string('provider', 32)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'property_id', 'created_at'], 'idx_notif_tenant_prop');
            $table->index(['guest_id', 'template'], 'idx_notif_guest_template');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->boolean('marketing_consent')->default(false)->after('is_blacklisted');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn('marketing_consent');
        });
    }
};
