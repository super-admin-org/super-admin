<?php

namespace SuperAdmin\Admin\History;

use DateTimeInterface;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SuperAdmin\Admin\Auth\Database\ChangeRecord;
use SuperAdmin\Admin\Auth\Database\OperationLog;
use SuperAdmin\Admin\Auth\SensitiveData;
use SuperAdmin\Admin\Facades\Admin;
use Throwable;

/**
 * Keeps the old and new values of every record changed in the panel, and
 * rolls a change back. Passwords and other secrets are never kept.
 */
class ChangeHistory
{
    /**
     * Panel requests being handled; changes are only recorded inside one.
     */
    protected int $depth = 0;

    /**
     * Shared by the changes of one request, so they can be rolled back together.
     */
    protected string $batch = '';

    protected ?int $rollbackOf = null;

    protected ?bool $canStore = null;

    /**
     * Record the changes from now on, until stop().
     */
    public function start(): void
    {
        if ($this->depth++ === 0) {
            $this->batch = (string) Str::uuid();
        }
    }

    public function stop(): void
    {
        $this->depth = max(0, $this->depth - 1);
    }

    /**
     * Whether a panel request is being handled.
     */
    public function inPanel(): bool
    {
        return $this->depth > 0;
    }

    public function recording(): bool
    {
        return $this->depth > 0 && config('admin.history.enable', true) && $this->canStore();
    }

    /**
     * Whether the history table exists (the migration ran).
     */
    public function canStore(): bool
    {
        if ($this->canStore) {
            return true;
        }

        try {
            $record = new ChangeRecord;

            return $this->canStore = $record->getConnection()->getSchemaBuilder()->hasTable($record->getTable());
        } catch (Throwable $exception) {
            return false;
        }
    }

    /**
     * Record a created, updated or deleted event of a model.
     */
    public function recordEvent(string $event, Model $model): void
    {
        if (! $this->records($model)) {
            return;
        }

        if ($event === ChangeRecord::CREATED) {
            $this->store($event, $model, null, $this->safe($model, $model->getAttributes()));

            return;
        }

        if ($event === ChangeRecord::DELETED) {
            if ($this->softDeletes($model) && ! $model->isForceDeleting()) {
                $column = $model->getDeletedAtColumn();

                $this->store(ChangeRecord::UPDATED, $model, [$column => null], [$column => $model->getAttributes()[$column] ?? null]);

                return;
            }

            $this->store($event, $model, $this->safe($model, $this->originalOf($model)), null);

            return;
        }

        $new = Arr::except($model->getChanges(), array_filter([$model->getUpdatedAtColumn(), 'remember_token']));

        if ($new === []) {
            return;
        }

        $old = [];
        foreach (array_keys($new) as $column) {
            $old[$column] = $model->getRawOriginal($column);
        }

        $this->store($event, $model, $this->safe($model, $old), $this->safe($model, $new));
    }

    /**
     * Record an update made without model events.
     */
    public function recordUpdated(Model $model, array $old, array $new): void
    {
        if ($this->records($model)) {
            $this->store(ChangeRecord::UPDATED, $model, $this->safe($model, $old), $this->safe($model, $new));
        }
    }

    /**
     * Record records about to be removed by a bulk delete, which fires no model events.
     *
     * @param  Builder  $query
     */
    public function recordDeleted($query): void
    {
        if (! $this->recording()) {
            return;
        }

        foreach ($query->get() as $model) {
            if ($this->records($model)) {
                $this->store(ChangeRecord::DELETED, $model, $this->safe($model, $this->originalOf($model)), null);
            }
        }
    }

    /**
     * Sync a many-to-many relation and record what it was linked to before.
     *
     * @param  array<int|string, mixed>  $values
     */
    public function syncRelation(Model $model, string $name, $values): void
    {
        $record = $this->records($model);
        $old = $record ? $this->links($model, $name) : [];

        if ($values === []) {
            $model->$name()->detach();
        } else {
            $model->$name()->sync($values);
        }

        Admin::hierarchy()->flush();

        if (! $record) {
            return;
        }

        $new = $this->links($model, $name);

        if ($old != $new) {
            $this->store(ChangeRecord::RELATION, $model, $old, $new, $name);
        }
    }

    /**
     * Delete an uploaded file. While recording, it moves to the private trash
     * so that a rollback can restore it.
     *
     * @param  Filesystem  $storage
     */
    public function deleteFile($storage, ?string $disk, string $path): void
    {
        $trash = config('admin.history.trash_disk', 'local');

        if (! $trash || ! $disk || ! $this->recording()) {
            $storage->delete($path);

            return;
        }

        $target = trim((string) config('admin.history.trash_directory', 'admin-trash'), '/').'/'.Str::uuid().'/'.basename($path);

        try {
            $this->copyFile($storage, $path, Storage::disk($trash), $target);
        } catch (Throwable $exception) {
            // Without a copy the file could not be restored, so it stays where it is.
            report($exception);

            return;
        }

        $this->write([
            'action' => ChangeRecord::FILE,
            'subject_type' => $disk,
            'subject_id' => Str::limit($path, 187),
            'old_values' => ['path' => $path, 'trash_disk' => $trash, 'trash_path' => $target],
        ]);

        $storage->delete($path);
    }

    /**
     * The entries of the same request as this one, oldest first.
     *
     * @return Collection<int, ChangeRecord>
     */
    public function batchOf(ChangeRecord $record): Collection
    {
        return ChangeRecord::query()->where('batch', $record->batch)->orderBy('id')->get()->toBase();
    }

    /**
     * What changed again after these entries, so a rollback would overwrite it.
     *
     * @param  Collection<int, ChangeRecord>  $records
     * @return array<int, string>
     */
    public function conflicts(Collection $records): array
    {
        $conflicts = [];
        $seen = [];

        foreach ($records->sortByDesc('id') as $record) {
            if ($record->action === ChangeRecord::FILE) {
                continue;
            }

            $subject = $record->subject_type.'#'.$record->subject_id;
            $label = $this->label($record);

            if ($record->action === ChangeRecord::DELETED) {
                $seen[$subject]['*'] = true;

                continue;
            }

            // A later entry of the same rollback restores the record or the value first.
            if (isset($seen[$subject]['*'])) {
                continue;
            }

            $model = $this->find($record);

            if (! $model) {
                $conflicts[] = admin_text('history.conflict_missing', ['record' => $label]);
                $seen[$subject]['*'] = true;

                continue;
            }

            if ($record->action === ChangeRecord::RELATION) {
                $key = 'relation:'.$record->relation;

                if (! isset($seen[$subject][$key]) && $this->links($model, $record->relation) != ($record->new_values ?? [])) {
                    $conflicts[] = admin_text('history.conflict_changed', ['record' => $label, 'field' => $record->relation]);
                }

                $seen[$subject][$key] = true;

                continue;
            }

            foreach (Arr::except($record->new_values ?? [], [$model->getUpdatedAtColumn(), 'remember_token']) as $column => $value) {
                if (! isset($seen[$subject][$column])
                    && ! SensitiveData::isMasked($value)
                    && ! $this->same($model->getAttributes()[$column] ?? null, $value)) {
                    $conflicts[] = admin_text('history.conflict_changed', ['record' => $label, 'field' => $column]);
                }

                $seen[$subject][$column] = true;
            }
        }

        return $conflicts;
    }

    /**
     * Put the old values of these entries back, newest change first. All of
     * them are rolled back, or none.
     *
     * @param  Collection<int, ChangeRecord>  $records
     * @return array<int, string> what could not be restored, such as a password
     *
     * @throws RollbackException
     */
    public function rollback(Collection $records): array
    {
        $notes = [];
        $restoredFiles = [];

        if ($records->isEmpty() || $records->contains(fn ($record) => $record->rolled_back_at !== null)) {
            throw new RollbackException(admin_text('history.already_rolled_back'));
        }

        $this->start();

        try {
            $this->transaction($records, function () use ($records, &$notes, &$restoredFiles) {
                foreach ($records->sortByDesc('id') as $record) {
                    $this->rollbackOf = (int) $record->getKey();

                    $notes = array_merge($notes, $this->rollbackOne($record, $restoredFiles));

                    ChangeRecord::query()->whereKey($record->getKey())->toBase()->update(['rolled_back_at' => $record->freshTimestampString()]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($restoredFiles as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        } finally {
            $this->rollbackOf = null;
            $this->stop();
        }

        return array_values(array_unique($notes));
    }

    /**
     * Run a callback in a transaction on the history's connection and on every
     * connection the records use.
     *
     * @param  Collection<int, ChangeRecord>  $records
     */
    protected function transaction(Collection $records, callable $callback): void
    {
        $connections = $records
            ->where('action', '!=', ChangeRecord::FILE)
            ->map(fn ($record) => $this->newSubject($record)->getConnection()->getName())
            ->push((new ChangeRecord)->getConnection()->getName())
            ->unique();

        foreach ($connections as $connection) {
            $callback = function () use ($connection, $callback) {
                DB::connection($connection)->transaction($callback);
            };
        }

        $callback();
    }

    /**
     * Delete the entries older than a date, with their files in the trash.
     */
    public function prune(DateTimeInterface $before): int
    {
        $deleted = 0;

        ChangeRecord::query()->where('created_at', '<', $before)->chunkById(500, function ($records) use (&$deleted) {
            foreach ($records->where('action', ChangeRecord::FILE) as $record) {
                $file = $record->old_values;

                Storage::disk($file['trash_disk'])->deleteDirectory(dirname($file['trash_path']));
            }

            $deleted += ChangeRecord::query()->whereKey($records->modelKeys())->toBase()->delete();
        });

        return $deleted;
    }

    /**
     * Name of the changed record, such as "Role #3".
     */
    public function label(ChangeRecord $record): string
    {
        return $record->action === ChangeRecord::FILE
            ? (string) ($record->old_values['path'] ?? $record->subject_id)
            : class_basename($record->subject_type).' #'.$record->subject_id;
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $restoredFiles
     * @return array<int, string>
     */
    protected function rollbackOne(ChangeRecord $record, array &$restoredFiles): array
    {
        $label = $this->label($record);

        if ($record->action === ChangeRecord::FILE) {
            $this->restoreFile($record);
            $restoredFiles[] = [$record->subject_type, $record->old_values['path']];

            return [];
        }

        if ($record->action === ChangeRecord::DELETED) {
            return $this->restoreDeleted($record);
        }

        $model = $this->find($record);

        if (! $model) {
            throw new RollbackException(admin_text('history.conflict_missing', ['record' => $label]));
        }

        if ($record->action === ChangeRecord::RELATION) {
            $this->syncRelation($model, $record->relation, $record->old_values ?? []);

            return [];
        }

        if ($record->action === ChangeRecord::CREATED) {
            $user = Admin::user();

            if ($user instanceof Model && $user->is($model)) {
                throw new RollbackException(admin_text('history.own_account'));
            }

            $model->delete();

            return [];
        }

        $notes = [];
        $attributes = $model->getAttributes();

        foreach ($record->old_values ?? [] as $column => $value) {
            if (SensitiveData::isMasked($value) || SensitiveData::isMasked($record->new_values[$column] ?? null)) {
                $notes[] = admin_text('history.secret_kept', ['record' => $label, 'field' => $column]);

                continue;
            }

            $attributes[$column] = $value;
        }

        // Raw values, so casts are not applied a second time.
        $model->setRawAttributes($attributes);
        $model->save();

        return $notes;
    }

    /**
     * @return array<int, string>
     */
    protected function restoreDeleted(ChangeRecord $record): array
    {
        $label = $this->label($record);

        if ($this->find($record)) {
            throw new RollbackException(admin_text('history.exists_again', ['record' => $label]));
        }

        $notes = [];
        $attributes = $record->old_values ?? [];

        foreach ($attributes as $column => $value) {
            if (! SensitiveData::isMasked($value)) {
                continue;
            }

            if ($column === 'password') {
                // Nobody knows this password: a new one has to be set.
                $attributes[$column] = Hash::make(Str::random(40));
                $notes[] = admin_text('history.password_needed', ['record' => $label]);
            } else {
                unset($attributes[$column]);
                $notes[] = admin_text('history.secret_lost', ['record' => $label, 'field' => $column]);
            }
        }

        $model = $this->newSubject($record);
        $model->setIncrementing(false);
        $model->setRawAttributes($attributes);
        $model->save();

        return $notes;
    }

    protected function restoreFile(ChangeRecord $record): void
    {
        $file = $record->old_values;
        $storage = Storage::disk($record->subject_type);
        $trash = Storage::disk($file['trash_disk']);

        if ($storage->exists($file['path'])) {
            throw new RollbackException(admin_text('history.file_exists', ['file' => $file['path']]));
        }

        if (! $trash->exists($file['trash_path'])) {
            throw new RollbackException(admin_text('history.file_lost', ['file' => $file['path']]));
        }

        $this->copyFile($trash, $file['trash_path'], $storage, $file['path']);
    }

    /**
     * @param  Filesystem  $from
     * @param  Filesystem  $to
     */
    protected function copyFile($from, string $source, $to, string $target): void
    {
        $stream = $from->readStream($source);

        if (! is_resource($stream)) {
            throw new RollbackException("The file [{$source}] cannot be read.");
        }

        try {
            if ($to->writeStream($target, $stream) === false) {
                throw new RollbackException("The file [{$target}] cannot be written.");
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * The changed record as it is now, in the trash of soft deletes too.
     */
    protected function find(ChangeRecord $record): ?Model
    {
        $model = $this->newSubject($record);

        return $model->newQueryWithoutScopes()->whereKey($record->subject_id)->first();
    }

    protected function newSubject(ChangeRecord $record): Model
    {
        $class = $record->subject_type;

        if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            throw new RollbackException(admin_text('history.unknown_model', ['model' => $class]));
        }

        return new $class;
    }

    protected function records(Model $model): bool
    {
        if (! $this->recording() || $model instanceof ChangeRecord || $model instanceof OperationLog) {
            return false;
        }

        foreach ((array) config('admin.history.except', []) as $class) {
            if ($model instanceof $class) {
                return false;
            }
        }

        return true;
    }

    /**
     * The linked ids of a many-to-many relation, with their extra pivot values.
     *
     * @return array<int|string, array<string, mixed>>
     */
    protected function links(Model $model, string $name): array
    {
        $relation = $model->$name();
        $related = $relation->getRelatedPivotKeyName();
        $skip = [$related, $relation->getForeignPivotKeyName(), $relation->createdAt(), $relation->updatedAt(), 'created_at', 'updated_at', 'id'];

        if (method_exists($relation, 'getMorphType')) {
            $skip[] = $relation->getMorphType();
        }

        return $relation->newPivotQuery()->get()
            ->mapWithKeys(fn ($row) => [$row->$related => SensitiveData::redact(Arr::except((array) $row, $skip))])
            ->sortKeys()
            ->all();
    }

    /**
     * Attributes with every secret masked: by name, by an encrypted or hashed
     * cast, or because the model hides them.
     */
    protected function safe(Model $model, array $attributes): array
    {
        $casts = $model->getCasts();

        foreach ($attributes as $column => $value) {
            $secret = in_array($column, $model->getHidden(), true)
                || (is_string($casts[$column] ?? null) && Str::startsWith($casts[$column], ['encrypted', 'hashed', 'Illuminate\\Database\\Eloquent\\Casts\\AsEncrypted']));

            if ($secret && $value !== null && $value !== '') {
                $attributes[$column] = SensitiveData::MASK;
            }
        }

        return SensitiveData::redact($attributes);
    }

    protected function originalOf(Model $model): array
    {
        return $model->getRawOriginal() ?: $model->getAttributes();
    }

    protected function softDeletes(Model $model): bool
    {
        return in_array(SoftDeletes::class, class_uses_deep($model), true);
    }

    /**
     * Compare database values: "1" and 1, or true and 1, are the same.
     *
     * @param  mixed  $current
     * @param  mixed  $recorded
     */
    protected function same($current, $recorded): bool
    {
        if ($current === null || $recorded === null) {
            return $current === $recorded;
        }

        if (is_scalar($current) && is_scalar($recorded)) {
            return (string) (is_bool($current) ? (int) $current : $current) === (string) (is_bool($recorded) ? (int) $recorded : $recorded)
                || (is_numeric($current) && is_numeric($recorded) && $current == $recorded);
        }

        return $current == $recorded;
    }

    protected function store(string $action, Model $model, ?array $old, ?array $new, ?string $relation = null): void
    {
        $this->write([
            'action' => $action,
            'subject_type' => get_class($model),
            'subject_id' => (string) $model->getKey(),
            'relation' => $relation,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }

    protected function write(array $values): void
    {
        $user = Admin::user();
        $request = request();

        try {
            ChangeRecord::query()->create($values + [
                'batch' => $this->batch,
                'user_id' => $user ? $user->getAuthIdentifier() : null,
                'user_name' => $user ? ($user->name ?? $user->username ?? null) : null,
                'ip' => $request->ip(),
                'path' => Str::limit($request->method().' '.$request->path(), 250),
                'rollback_of' => $this->rollbackOf,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
