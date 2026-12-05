<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type', 20)->default('emi')->after('id');

            // Charge configuration for ready_to_sell products (reuses same field names as emi_plans)
            $table->boolean('gst_on_gold_enabled')->default(false)->after('category');
            $table->decimal('gst_on_gold_percent', 5, 2)->default(3.00)->after('gst_on_gold_enabled');
            $table->boolean('making_charge_enabled')->default(false)->after('gst_on_gold_percent');
            $table->string('making_charge_type', 20)->default('percentage')->after('making_charge_enabled');
            $table->decimal('making_charge_value', 10, 2)->default(0.00)->after('making_charge_type');
            $table->boolean('storage_charge_enabled')->default(false)->after('making_charge_value');
            $table->string('storage_charge_type', 20)->default('percentage')->after('storage_charge_enabled');
            $table->decimal('storage_charge_value', 10, 2)->default(0.00)->after('storage_charge_type');
            $table->boolean('gst_on_charges_enabled')->default(false)->after('storage_charge_value');
            $table->decimal('gst_on_charges_percent', 5, 2)->default(18.00)->after('gst_on_charges_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'product_type',
                'gst_on_gold_enabled', 'gst_on_gold_percent',
                'making_charge_enabled', 'making_charge_type', 'making_charge_value',
                'storage_charge_enabled', 'storage_charge_type', 'storage_charge_value',
                'gst_on_charges_enabled', 'gst_on_charges_percent',
            ]);
        });
    }
};
