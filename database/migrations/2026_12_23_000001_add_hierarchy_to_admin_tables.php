<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddHierarchyToAdminTables extends Migration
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
        $users = config('admin.database.users_table');
        $roles = config('admin.database.roles_table');

        if ($schema->hasTable($roles) && ! $schema->hasColumn($roles, 'level')) {
            $schema->table($roles, function (Blueprint $table) {
                $table->unsignedInteger('level')->default(0);
            });
        }

        if (! $schema->hasTable($users)) {
            return;
        }

        foreach (['inherit_permissions', 'inherit_rows', 'limit_users'] as $column) {
            if (! $schema->hasColumn($users, $column)) {
                $schema->table($users, function (Blueprint $table) use ($column) {
                    $table->boolean($column)->nullable();
                });
            }
        }

        if (! $schema->hasColumn($users, 'parent_id')) {
            $schema->table($users, function (Blueprint $table) {
                $table->unsignedBigInteger('parent_id')->nullable()->index();
            });

            $this->placeUsersUnderRoot($users, $roles);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $schema = Schema::connection($this->getConnection());

        $schema->table(config('admin.database.users_table'), function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
        });
        $schema->table(config('admin.database.users_table'), function (Blueprint $table) {
            $table->dropColumn(['parent_id', 'inherit_permissions', 'inherit_rows', 'limit_users']);
        });
        $schema->table(config('admin.database.roles_table'), function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }

    /**
     * Every user becomes a child of user 1, or of the first administrator when
     * user 1 is not one.
     */
    protected function placeUsersUnderRoot(string $users, string $roles): void
    {
        $db = DB::connection($this->getConnection());
        $pivot = config('admin.database.role_users_table');

        $administrators = $db->table($pivot)
            ->join($roles, $roles.'.id', '=', $pivot.'.role_id')
            ->join($users, $users.'.id', '=', $pivot.'.user_id')
            ->where($roles.'.slug', 'administrator')
            ->orderBy($users.'.id')
            ->pluck($users.'.id');

        $preferred = config('admin.hierarchy.root', 1);
        $root = $administrators->contains($preferred) ? $preferred : $administrators->first();

        if ($root !== null) {
            $db->table($users)->where('id', '!=', $root)->update(['parent_id' => $root]);
        }
    }
}
