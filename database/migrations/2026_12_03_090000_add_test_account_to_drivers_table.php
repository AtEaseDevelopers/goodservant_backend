<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test account flag on drivers: invoices made by a test driver are never sent
 * to AutoCount. Adds the column only; existing drivers stay off (0).
 */
class AddTestAccountToDriversTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('drivers', 'test_account')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->boolean('test_account')->default(false)->after('status');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('drivers', 'test_account')) {
            Schema::table('drivers', function (Blueprint $table) {
                $table->dropColumn('test_account');
            });
        }
    }
}
