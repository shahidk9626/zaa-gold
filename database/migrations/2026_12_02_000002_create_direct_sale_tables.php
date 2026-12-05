<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('direct_sale_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('gold_price_id')->nullable()->constrained('gold_prices')->nullOnDelete();

            $table->decimal('gold_weight', 8, 2);
            $table->decimal('gold_purity', 5, 2);
            $table->string('gold_type', 10)->default('24K');
            $table->decimal('locked_price_per_gram', 15, 2);
            $table->decimal('locked_gold_value', 15, 2);

            $table->decimal('gst_on_gold_percent', 5, 2)->default(0.00);
            $table->decimal('gst_on_gold_amount', 15, 2)->default(0.00);
            $table->decimal('making_charge_percent', 5, 2)->default(0.00);
            $table->decimal('making_charge_amount', 15, 2)->default(0.00);
            $table->decimal('storage_charge_percent', 5, 2)->default(0.00);
            $table->decimal('storage_charge_amount', 15, 2)->default(0.00);
            $table->decimal('gst_on_charges_percent', 5, 2)->default(0.00);
            $table->decimal('gst_on_charges_amount', 15, 2)->default(0.00);
            $table->decimal('grand_total', 15, 2);

            $table->string('order_status', 30)->default('Pending');
            $table->string('payment_status', 30)->default('Pending');
            $table->dateTime('order_date')->nullable();
            $table->text('remarks')->nullable();

            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('direct_sale_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number')->unique();
            $table->foreignId('direct_sale_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount_paid', 15, 2);
            $table->string('payment_mode', 50)->default('Online Gateway');
            $table->string('transaction_reference')->nullable();
            $table->string('status', 30)->default('Paid');
            $table->dateTime('payment_date');
            $table->text('remarks')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_sale_payments');
        Schema::dropIfExists('direct_sale_orders');
    }
};
