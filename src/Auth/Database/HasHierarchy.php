<?php

namespace SuperAdmin\Admin\Auth\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SuperAdmin\Admin\Facades\Admin;

/**
 * The place of a user in the user tree.
 */
trait HasHierarchy
{
    /**
     * The user above this one.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(config('admin.database.users_model'), 'parent_id');
    }

    /**
     * The users directly below this one.
     */
    public function children(): HasMany
    {
        return $this->hasMany(config('admin.database.users_model'), 'parent_id');
    }

    /**
     * The user's own switches: "on", "off" or "default" (null).
     *
     * @param  mixed  $value
     */
    public function setInheritPermissionsAttribute($value): void
    {
        $this->attributes['inherit_permissions'] = $this->switchValue($value);
    }

    /**
     * @param  mixed  $value
     */
    public function setInheritRowsAttribute($value): void
    {
        $this->attributes['inherit_rows'] = $this->switchValue($value);
    }

    /**
     * @param  mixed  $value
     */
    public function setLimitUsersAttribute($value): void
    {
        $this->attributes['limit_users'] = $this->switchValue($value);
    }

    /**
     * @param  mixed  $value
     */
    protected function switchValue($value): ?bool
    {
        if ($value === null || $value === '' || $value === 'default') {
            return null;
        }

        return $value === 'off' ? false : (bool) $value;
    }

    /**
     * Ids of every user below this one, at any depth.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        return Admin::hierarchy()->descendantIds($this->getKey());
    }

    public function isAncestorOf(Model $user): bool
    {
        return in_array((int) $user->getKey(), $this->descendantIds(), true);
    }
}
