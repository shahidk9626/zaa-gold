<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Allow payment_transactions to reference a direct sale order
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->foreignId('direct_sale_order_id')->nullable()->after('booking_id')
                ->constrained('direct_sale_orders')->nullOnDelete();
        });

        // Allow gst_invoices to support direct sale orders (make booking fields nullable)
        Schema::table('gst_invoices', function (Blueprint $table) {
            $table->foreignId('direct_sale_order_id')->nullable()->after('booking_id')
                ->constrained('direct_sale_orders')->nullOnDelete();
            $table->foreignId('direct_sale_payment_id')->nullable()->after('payment_id')
                ->constrained('direct_sale_payments')->nullOnDelete();
        });

        // Make booking_id and payment_id nullable on gst_invoices for direct sale invoices
        Schema::table('gst_invoices', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->change();
            $table->foreignId('payment_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('gst_invoices', function (Blueprint $table) {
            $table->dropForeign(['direct_sale_order_id']);
            $table->dropForeign(['direct_sale_payment_id']);
            $table->dropColumn(['direct_sale_order_id', 'direct_sale_payment_id']);
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropForeign(['direct_sale_order_id']);
            $table->dropColumn('direct_sale_order_id');
        });
    }
};
