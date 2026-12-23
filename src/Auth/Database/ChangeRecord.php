<?php

namespace SuperAdmin\Admin\Auth\Database;

use Illuminate\Database\Eloquent\Model;
use SuperAdmin\Admin\Traits\DefaultDatetimeFormat;

/**
 * One entry of the change history: the old and new values of a change.
 *
 * @property string $batch
 * @property string $action
 * @property string $subject_type
 * @property string|null $subject_id
 * @property string|null $relation
 * @property array|null $old_values
 * @property array|null $new_values
 */
class ChangeRecord extends Model
{
    use DefaultDatetimeFormat;

    public const CREATED = 'created';

    public const UPDATED = 'updated';

    public const DELETED = 'deleted';

    public const RELATION = 'relation';

    public const FILE = 'file';

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'rolled_back_at' => 'datetime',
    ];

    /**
     * Create a new Eloquent model instance.
     */
    public function __construct(array $attributes = [])
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $this->setConnection($connection);

        $this->setTable(config('admin.database.history_table', 'admin_change_history'));

        parent::__construct($attributes);
    }
}
