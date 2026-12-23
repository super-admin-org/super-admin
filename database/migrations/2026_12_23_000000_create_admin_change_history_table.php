<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminChangeHistoryTable extends Migration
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
        $table = config('admin.database.history_table', 'admin_change_history');

        if ($schema->hasTable($table)) {
            return;
        }

        $schema->create($table, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('batch', 36)->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('path')->nullable();
            $table->string('action', 20);
            $table->string('subject_type', 190);
            $table->string('subject_id', 190)->nullable();
            $table->string('relation', 100)->nullable();
            $table->longText('old_values')->nullable();
            $table->longText('new_values')->nullable();
            $table->unsignedBigInteger('rollback_of')->nullable();
            $table->timestamp('rolled_back_at')->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['subject_type', 'subject_id'], 'admin_change_history_subject_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection($this->getConnection())->dropIfExists(config('admin.database.history_table', 'admin_change_history'));
    }
}
