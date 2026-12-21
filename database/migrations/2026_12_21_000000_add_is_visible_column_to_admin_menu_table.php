<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsVisibleColumnToAdminMenuTable extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function getConnection()
    {
        return config('admin.database.connection') ?: config('database.default');
    }

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $schema = Schema::connection($this->getConnection());
        $table = config('admin.database.menu_table', 'admin_menu');

        if (! $schema->hasTable($table) || $schema->hasColumn($table, 'is_visible')) {
            return;
        }

        $schema->table($table, function (Blueprint $table) {
            $table->boolean('is_visible')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $schema = Schema::connection($this->getConnection());
        $table = config('admin.database.menu_table', 'admin_menu');

        if (! $schema->hasColumn($table, 'is_visible')) {
            return;
        }

        $schema->table($table, function (Blueprint $table) {
            $table->dropColumn('is_visible');
        });
    }
}
