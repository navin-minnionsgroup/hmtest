<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('folio_id')->constrained()->nullOnDelete();
            $table->foreignId('cashier_shift_id')->nullable()->after('invoice_id')->constrained()->nullOnDelete();
            $table->string('gateway', 32)->nullable()->after('payment_method');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->string('gstin', 20)->nullable()->after('corporate_affiliation');
        });

        Schema::table('folio_items', function (Blueprint $table) {
            $table->string('source_type', 32)->nullable()->after('item_type');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['invoice_id']);
            $table->dropForeign(['cashier_shift_id']);
            $table->dropColumn(['invoice_id', 'cashier_shift_id', 'gateway']);
        });
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn('gstin');
        });
        Schema::table('folio_items', function (Blueprint $table) {
            $table->dropColumn(['source_type', 'source_id', 'tax_amount']);
        });
    }
};
