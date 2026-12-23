<?php

namespace SuperAdmin\Admin\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SuperAdmin\Admin\Facades\Admin;

/**
 * Rows that belong to an admin user. In the panel a user reaches their own
 * rows and, when rows flow up, those of the users below them; administrators
 * reach every row. The scope covers lists, exports, forms, detail pages,
 * deletes and row actions, and does nothing outside the panel.
 *
 * The owner is kept in `admin_user_id`; set `protected $ownerColumn` on the
 * model for another column.
 */
trait OwnedByAdminUser
{
    public static function bootOwnedByAdminUser(): void
    {
        static::addGlobalScope('admin_user', function (Builder $query) {
            $ids = Admin::hierarchy()->visibleOwnerIds();

            if ($ids !== null) {
                $query->whereIntegerInRaw($query->getModel()->getQualifiedOwnerColumn(), $ids);
            }
        });

        static::creating(function ($model) {
            $user = Admin::history()->inPanel() ? Admin::user() : null;

            if ($user && $model->getAttribute($model->getOwnerColumn()) === null) {
                $model->setAttribute($model->getOwnerColumn(), $user->getAuthIdentifier());
            }
        });
    }

    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(config('admin.database.users_model'), $this->getOwnerColumn());
    }

    public function getOwnerColumn(): string
    {
        return property_exists($this, 'ownerColumn') ? $this->ownerColumn : 'admin_user_id';
    }

    public function getQualifiedOwnerColumn(): string
    {
        return $this->qualifyColumn($this->getOwnerColumn());
    }
}
