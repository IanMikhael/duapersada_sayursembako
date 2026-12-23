<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('cash')->after('total_profit'); // cash, transfer, credit, kasbon
            $table->string('payment_status', 20)->default('paid')->after('payment_method'); // paid, partial, unpaid
            $table->unsignedBigInteger('paid_amount')->default(0)->after('payment_status');
            $table->unsignedBigInteger('remaining_amount')->default(0)->after('paid_amount');
            $table->date('due_date')->nullable()->after('remaining_amount');
            $table->text('payment_notes')->nullable()->after('due_date');

            $table->index(['payment_status', 'payment_method'], 'idx_sales_pay_status_method');
            $table->index('due_date', 'idx_sales_due_date');
        });

        // Sinkronkan transaksi lama: anggap lunas (paid_amount = total)
        DB::statement('UPDATE sales SET paid_amount = total, remaining_amount = 0 WHERE paid_amount = 0 AND payment_status = "paid"');

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 20)->default('cash'); // cash, transfer
            $table->dateTime('paid_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['sale_id', 'paid_at'], 'idx_sale_payments_sale_date');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->boolean('is_custom')->default(false)->after('product_id');
            $table->string('item_name')->nullable()->after('is_custom');
            $table->string('item_unit', 30)->nullable()->after('item_name');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['is_custom', 'item_name', 'item_unit']);
        });

        Schema::dropIfExists('sale_payments');

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_pay_status_method');
            $table->dropIndex('idx_sales_due_date');
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'paid_amount',
                'remaining_amount',
                'due_date',
                'payment_notes',
            ]);
        });
    }
};
