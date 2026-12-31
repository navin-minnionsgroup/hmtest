<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_number', 40)->unique();
            $table->foreignId('folio_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('folio_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('refund_id')->nullable();
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('financial_transactions')->nullOnDelete();
            $table->string('transaction_type', 32)->index(); // charge|adjustment|payment|refund|reversal|invoice|credit_note|debit_note
            $table->decimal('amount', 14, 2); // signed: + charge, - payment
            $table->string('payment_method', 24)->nullable();
            $table->string('reference')->nullable();
            $table->timestamp('transaction_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'property_id', 'transaction_date'], 'idx_ledger_tenant_date');
            $table->index(['folio_id', 'transaction_date'], 'idx_ledger_folio');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folio_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('refund_number', 40)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('refund_method', 24)->default('cash');
            $table->string('reference')->nullable();
            $table->string('reason')->nullable();
            $table->string('status', 24)->default('completed')->index(); // pending|completed|failed
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['property_id', 'created_at'], 'idx_refunds_prop_date');
        });

        Schema::create('cashier_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('open')->index(); // open|closed
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->decimal('opening_cash', 12, 2)->default(0);
            $table->decimal('closing_cash_counted', 12, 2)->nullable();
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('cash_sales', 12, 2)->default(0);
            $table->decimal('cash_refunds', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['property_id', 'user_id', 'status'], 'idx_shifts_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cashier_shifts');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('financial_transactions');
    }
};
