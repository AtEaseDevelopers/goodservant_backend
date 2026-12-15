<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hide a product from the Customer Ordering Page (portal): for every customer
 * (products.portal_hidden) or for chosen customers only (one row per product
 * and customer). Drivers still see and sell the product. Adds columns and a
 * table only; no existing row changes (every product stays shown).
 */
class AddPortalHidingToProducts extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('products', 'portal_hidden')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('portal_hidden')->default(false)->after('status');
            });
        }

        if (!Schema::hasTable('product_portal_hidden_customers')) {
            Schema::create('product_portal_hidden_customers', function (Blueprint $table) {
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('customer_id');
                $table->primary(['product_id', 'customer_id']);
                $table->index('customer_id');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('product_portal_hidden_customers');

        if (Schema::hasColumn('products', 'portal_hidden')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('portal_hidden');
            });
        }
    }
}
