<?php

namespace SuperAdmin\Admin\Auth\Database;

use Illuminate\Support\Collection;
use SuperAdmin\Admin\Facades\Admin;

trait HasPermissions
{
    /**
     * Get all permissions of user.
     *
     * @return mixed
     */
    public function allPermissions(): Collection
    {
        return $this->roles()->with('permissions')->get()->pluck('permissions')->flatten()
            ->merge($this->permissions)
            ->merge(Admin::hierarchy()->inheritedPermissions($this)->pluck('permission'));
    }

    /**
     * Check if user has permission.
     *
     * @param  array  $arguments
     */
    public function can($ability, $arguments = []): bool
    {
        if (empty($ability)) {
            return true;
        }

        if ($this->isAdministrator()) {
            return true;
        }

        if ($this->permissions->pluck('slug')->contains($ability)) {
            return true;
        }

        if ($this->roles->pluck('permissions')->flatten()->pluck('slug')->contains($ability)) {
            return true;
        }

        return Admin::hierarchy()->inheritedPermissions($this)->pluck('permission.slug')->contains($ability);
    }

    /**
     * Check if user has no permission.
     */
    public function cannot(string $permission): bool
    {
        return ! $this->can($permission);
    }

    /**
     * Check if user is administrator.
     *
     * @return mixed
     */
    public function isAdministrator(): bool
    {
        return $this->isRole('administrator');
    }

    /**
     * Check if user is $role.
     *
     *
     * @return mixed
     */
    public function isRole(string $role): bool
    {
        return $this->roles->pluck('slug')->contains($role);
    }

    /**
     * Check if user in $roles.
     *
     *
     * @return mixed
     */
    public function inRoles(array $roles = []): bool
    {
        return $this->roles->pluck('slug')->intersect($roles)->isNotEmpty();
    }

    /**
     * Check if user is in $roles, or inherits one of them from a user below.
     */
    public function inRolesOrInherits(array $roles = []): bool
    {
        return $this->inRoles($roles) || Admin::hierarchy()->inheritedRoles($this)->intersect($roles)->isNotEmpty();
    }

    /**
     * If visible for roles.
     */
    public function visible(array $roles = []): bool
    {
        if (empty($roles)) {
            return true;
        }

        $roles = array_column($roles, 'slug');

        return $this->isAdministrator() || $this->inRolesOrInherits($roles);
    }

    /**
     * Keep the user tree whole, and detach models from the relationship.
     *
     * @return void
     */
    protected static function bootHasPermissions()
    {
        static::saving(function ($model) {
            Admin::hierarchy()->prepareUser($model);
        });

        static::saved(function () {
            Admin::hierarchy()->flush();
        });

        static::deleted(function () {
            Admin::hierarchy()->flush();
        });

        static::deleting(function ($model) {
            Admin::hierarchy()->prepareDelete($model);

            Admin::history()->syncRelation($model, 'roles', []);

            Admin::history()->syncRelation($model, 'permissions', []);
        });
    }
}
