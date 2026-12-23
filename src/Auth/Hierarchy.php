<?php

namespace SuperAdmin\Admin\Auth;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use SuperAdmin\Admin\Auth\Database\Setting;
use SuperAdmin\Admin\Facades\Admin;
use Throwable;

/**
 * The tree of admin users. Permissions and rows flow up from a user to the
 * users above, never down. The administrator role never flows up.
 *
 * The role level ranks users: nobody manages a user, or gives a role, above
 * their own level.
 */
class Hierarchy
{
    /**
     * The switches a user can have a value of their own for, with their column.
     */
    public const SWITCHES = [
        'permissions' => 'inherit_permissions',
        'rows' => 'inherit_rows',
        'users' => 'limit_users',
    ];

    protected const SETTING_PREFIX = 'hierarchy.';

    protected const CACHE = 'admin.hierarchy.';

    protected ?bool $canStore = null;

    /**
     * Whether the tables have the hierarchy columns (the migration ran).
     */
    public function canStore(): bool
    {
        if ($this->canStore) {
            return true;
        }

        try {
            $user = $this->newUser();
            $role = $this->newModel('roles_model');

            return $this->canStore = $user->getConnection()->getSchemaBuilder()->hasColumns($user->getTable(), array_merge(['parent_id'], array_values(self::SWITCHES)))
                && $role->getConnection()->getSchemaBuilder()->hasColumn($role->getTable(), 'level');
        } catch (Throwable $exception) {
            return false;
        }
    }

    public function enabled(): bool
    {
        return $this->settings()['enable'] && $this->canStore();
    }

    /**
     * The panel-wide switches: the values chosen on the Users list, or else
     * those in config/admin.php.
     *
     * @return array{enable: bool, permissions: bool, rows: bool, users: bool}
     */
    public function settings(): array
    {
        return $this->remember('settings', function () {
            try {
                $model = $this->settingModel();
                $stored = $model::query()->where('key', 'like', self::SETTING_PREFIX.'%')->pluck('value', 'key');
            } catch (Throwable $exception) {
                $stored = collect();
            }

            $settings = [];

            foreach (['enable' => false, 'permissions' => true, 'rows' => true, 'users' => true] as $name => $default) {
                $settings[$name] = $stored->has(self::SETTING_PREFIX.$name)
                    ? $stored[self::SETTING_PREFIX.$name] === '1'
                    : (bool) config('admin.hierarchy.'.$name, $default);
            }

            return $settings;
        });
    }

    /**
     * @param  array<string, bool>  $settings
     */
    public function saveSettings(array $settings): void
    {
        $model = $this->settingModel();

        foreach ($settings as $name => $value) {
            $model::query()->updateOrCreate(['key' => self::SETTING_PREFIX.$name], ['value' => $value ? '1' : '0']);
        }

        $this->flush();
    }

    /**
     * Whether a switch is on for a user: their own value, or the default.
     */
    public function allows(string $switch, Model $user): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $own = $user->getAttribute(self::SWITCHES[$switch]);

        return $own === null || $own === '' ? $this->settings()[$switch] : (bool) $own;
    }

    /**
     * Parent id of every user.
     *
     * @return array<int, int|null>
     */
    public function parents(): array
    {
        if (! $this->canStore()) {
            return [];
        }

        return $this->remember('parents', function () {
            return $this->newUser()->newQueryWithoutScopes()->toBase()->orderBy('id')->pluck('parent_id', 'id')
                ->map(fn ($parent) => $parent === null ? null : (int) $parent)
                ->all();
        });
    }

    /**
     * The user at the top: the configured one, or else the first user without a parent.
     */
    public function rootId(): ?int
    {
        $parents = $this->parents();
        $root = (int) config('admin.hierarchy.root', 1);

        if (array_key_exists($root, $parents) && $parents[$root] === null) {
            return $root;
        }

        $top = array_search(null, $parents, true);

        return $top === false ? null : (int) $top;
    }

    /**
     * Ids of every user below a user, at any depth.
     *
     * @param  int|string|null  $id
     * @return array<int, int>
     */
    public function descendantIds($id): array
    {
        $children = $this->remember('children', function () {
            $children = [];

            foreach ($this->parents() as $user => $parent) {
                if ($parent !== null) {
                    $children[$parent][] = (int) $user;
                }
            }

            return $children;
        });

        $found = [];
        $queue = $children[(int) $id] ?? [];

        while ($queue !== []) {
            $user = array_shift($queue);

            if (isset($found[$user]) || $user === (int) $id) {
                continue;
            }

            $found[$user] = true;
            array_push($queue, ...($children[$user] ?? []));
        }

        return array_keys($found);
    }

    /**
     * The permissions a user has through the users below, with the user each one comes from.
     *
     * @return Collection<int, array{permission: Model, user: Model}>
     */
    public function inheritedPermissions(Model $user): Collection
    {
        return $this->inherited($user)['permissions'];
    }

    /**
     * Slugs of the roles a user has through the users below. Never "administrator".
     *
     * @return Collection<int, string>
     */
    public function inheritedRoles(Model $user): Collection
    {
        return $this->inherited($user)['roles'];
    }

    /**
     * Owners whose rows the signed-in user reaches, or null for every row.
     *
     * @return array<int, int>|null
     */
    public function visibleOwnerIds(): ?array
    {
        if (! Admin::history()->inPanel() || ! $this->enabled()) {
            return null;
        }

        $user = Admin::user();

        if (! $user instanceof Model) {
            return [];
        }

        if ($this->isAdministrator($user)) {
            return null;
        }

        return array_merge([(int) $user->getKey()], $this->allows('rows', $user) ? $this->descendantIds($user->getKey()) : []);
    }

    /**
     * Ids of the users the signed-in user manages, or null for all of them.
     *
     * @return array<int, int>|null
     */
    public function manageableIds(): ?array
    {
        $user = Admin::user();

        if (! $user instanceof Model || ! $this->restricts($user) || ! $this->allows('users', $user)) {
            return null;
        }

        return array_merge([(int) $user->getKey()], $this->descendantIds($user->getKey()));
    }

    /**
     * Whether the signed-in user may change or delete a user.
     */
    public function canManage(Model $target): bool
    {
        $user = Admin::user();

        if (! $user instanceof Model || ! $this->restricts($user) || $user->is($target)) {
            return true;
        }

        if ($this->isAdministrator($target) || $this->level($target) > $this->level($user)) {
            return false;
        }

        $ids = $this->manageableIds();

        return $ids === null || in_array((int) $target->getKey(), $ids, true);
    }

    /**
     * The rank of a user: the highest level of their own roles.
     */
    public function level(Model $user): int
    {
        return $this->isAdministrator($user) ? PHP_INT_MAX : (int) $user->roles->max('level');
    }

    /**
     * Whether the signed-in user may change a role: it is below their level.
     */
    public function canManageRole(Model $role): bool
    {
        $user = Admin::user();

        return ! $user instanceof Model || ! $this->restricts($user)
            || ($role->slug !== 'administrator' && (int) $role->level < $this->level($user));
    }

    /**
     * Ids of the roles the signed-in user may give: those below their level
     * and those they have themselves. Null for all of them.
     *
     * @return array<int, int>|null
     */
    public function assignableRoleIds(): ?array
    {
        $user = Admin::user();

        if (! $user instanceof Model || ! $this->restricts($user)) {
            return null;
        }

        $own = $user->roles->pluck('id');

        return $this->newModel('roles_model')->newQuery()->get()
            ->filter(fn ($role) => $own->contains($role->id) || $this->canManageRole($role))
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Ids of the permissions the signed-in user may give: those they have. Null for all of them.
     *
     * @return array<int, int>|null
     */
    public function assignablePermissionIds(): ?array
    {
        $user = Admin::user();

        if (! $user instanceof Model || ! $this->restricts($user)) {
            return null;
        }

        return $user->allPermissions()->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Users that can be the parent of a user (null for a new one), by id.
     *
     * @return array<int, int>
     */
    public function possibleParentIds(?int $userId): array
    {
        $user = Admin::user();
        $ids = $user instanceof Model && $this->restricts($user)
            ? array_merge([(int) $user->getKey()], $this->descendantIds($user->getKey()))
            : array_keys($this->parents());

        return array_values(array_diff($ids, $userId === null ? [] : array_merge([$userId], $this->descendantIds($userId))));
    }

    /**
     * Whether the signed-in user may move a user to another parent. Users who
     * are not administrators move only the users below them, because a parent
     * gains the permissions of its children.
     */
    public function canMove(?int $userId): bool
    {
        if ($userId === null) {
            return true;
        }

        $user = Admin::user();

        return $userId !== $this->rootId()
            && (! $user instanceof Model || ! $this->restricts($user) || in_array($userId, $this->descendantIds($user->getKey()), true));
    }

    /**
     * Before a user is saved: refuse what the signed-in user may not do, give
     * the user a parent and refuse a loop.
     *
     * @throws AuthorizationException
     */
    public function prepareUser(Model $user): void
    {
        if (! $this->isPanelUser($user) || ! $this->canStore()) {
            return;
        }

        if (! $user->exists) {
            $this->flush();
        }

        $actor = $this->restrictedActor();

        if ($actor && $user->exists && ! $this->canManage($this->stored($user))) {
            throw new AuthorizationException(admin_text('hierarchy.denied_user'));
        }

        if ($actor && $user->isDirty(array_values(self::SWITCHES))) {
            throw new AuthorizationException(admin_text('hierarchy.denied_switches'));
        }

        if ($user->exists && ! $user->isDirty('parent_id')) {
            return;
        }

        $id = $user->exists ? (int) $user->getKey() : null;
        $root = $this->rootId();

        if ($id !== null && $id === $root) {
            $user->setAttribute('parent_id', null);

            return;
        }

        if (! $user->getAttribute('parent_id')) {
            $user->setAttribute('parent_id', $actor ? $actor->getKey() : $root);
        }

        $parent = $user->getAttribute('parent_id');

        if ($parent === null) {
            return;
        }

        if (! array_key_exists((int) $parent, $this->parents())
            || ($id !== null && ((int) $parent === $id || in_array((int) $parent, $this->descendantIds($id), true)))) {
            throw new AuthorizationException(admin_text('hierarchy.invalid_parent'));
        }

        if ($actor && (! $this->canMove($id) || ! in_array((int) $parent, $this->possibleParentIds($id), true))) {
            throw new AuthorizationException(admin_text('hierarchy.denied_parent'));
        }
    }

    /**
     * Before a user is deleted: refuse it for the top user and for users the
     * signed-in user may not manage, and move the children one level up.
     *
     * @throws AuthorizationException
     */
    public function prepareDelete(Model $user): void
    {
        if (! $this->isPanelUser($user) || ! $this->canStore()) {
            return;
        }

        if ($this->enabled() && (int) $user->getKey() === $this->rootId()) {
            throw new AuthorizationException(admin_text('hierarchy.delete_root'));
        }

        if ($this->restrictedActor() && ! $this->canManage($user)) {
            throw new AuthorizationException(admin_text('hierarchy.denied_user'));
        }

        $parent = $this->parents()[(int) $user->getKey()] ?? $this->rootId();

        $children = $this->newUser()->newQueryWithoutScopes()->where('parent_id', $user->getKey())->get();

        foreach ($children as $child) {
            // Not through prepareUser(): the move is part of a delete that is allowed.
            $child->newQueryWithoutScopes()->whereKey($child->getKey())->toBase()->update(['parent_id' => $parent]);
            Admin::history()->recordUpdated($child, ['parent_id' => $user->getKey()], ['parent_id' => $parent]);
        }

        $this->flush();
    }

    /**
     * Refuse saving or deleting a role at or above the level of the signed-in user.
     *
     * @throws AuthorizationException
     */
    public function guardRole(Model $role): void
    {
        if (! $this->canStore() || ! $this->restrictedActor()) {
            return;
        }

        if (! $this->canManageRole($role) || ($role->exists && ! $this->canManageRole($this->stored($role)))) {
            throw new AuthorizationException(admin_text('hierarchy.denied_role'));
        }
    }

    /**
     * Refuse changing a permission the signed-in user has, because that would
     * widen what they may do.
     *
     * @throws AuthorizationException
     */
    public function guardPermission(Model $permission): void
    {
        if (! $this->canStore() || ! $permission->exists || ! $this->restrictedActor()) {
            return;
        }

        if (in_array((int) $permission->getKey(), $this->assignablePermissionIds() ?? [], true)) {
            throw new AuthorizationException(admin_text('hierarchy.denied_permission'));
        }
    }

    /**
     * Keep only the links the signed-in user may give, and leave the ones they
     * may not take away.
     *
     * @param  array<int, mixed>  $submitted
     * @param  array<int, int>  $current
     * @param  array<int, int>|null  $assignable
     * @return array<int, int>|null null when a link may not be given
     */
    public function allowedLinks(array $submitted, array $current, ?array $assignable): ?array
    {
        $submitted = array_map('intval', array_filter($submitted));

        if ($assignable === null) {
            return array_values($submitted);
        }

        if (array_diff($submitted, $assignable, $current) !== []) {
            return null;
        }

        return array_values(array_unique(array_merge($submitted, array_diff($current, $assignable))));
    }

    /**
     * Forget what was read from the database during this request.
     */
    public function flush(): void
    {
        foreach (array_keys(request()->attributes->all()) as $key) {
            if (strpos((string) $key, self::CACHE) === 0) {
                request()->attributes->remove($key);
            }
        }
    }

    /**
     * @return array{permissions: Collection, roles: Collection}
     */
    protected function inherited(Model $user): array
    {
        $nothing = ['permissions' => collect(), 'roles' => collect()];

        if (! $user->exists || ! $this->enabled() || ! $this->allows('permissions', $user)) {
            return $nothing;
        }

        return $this->remember('inherited.'.$user->getKey(), function () use ($user, $nothing) {
            $ids = $this->descendantIds($user->getKey());

            if ($ids === []) {
                return $nothing;
            }

            $permissions = collect();
            $roles = collect();

            foreach (array_chunk($ids, 500) as $chunk) {
                foreach ($this->newUser()->newQueryWithoutScopes()->whereKey($chunk)->with(['roles.permissions', 'permissions'])->get() as $below) {
                    $flowing = $below->roles->where('slug', '!=', 'administrator');
                    $roles = $roles->merge($flowing->pluck('slug'));

                    foreach ($flowing->pluck('permissions')->flatten()->merge($below->permissions) as $permission) {
                        $permissions->push(['permission' => $permission, 'user' => $below]);
                    }
                }
            }

            return ['permissions' => $permissions, 'roles' => $roles->unique()->values()];
        });
    }

    /**
     * Whether the rank and the tree limit a user: everyone but administrators.
     */
    protected function restricts(Model $user): bool
    {
        return $this->enabled() && ! $this->isAdministrator($user);
    }

    /**
     * The signed-in user when they are limited, inside the panel.
     */
    protected function restrictedActor(): ?Model
    {
        $user = Admin::history()->inPanel() ? Admin::user() : null;

        return $user instanceof Model && $this->restricts($user) ? $user : null;
    }

    protected function isAdministrator(Model $user): bool
    {
        return method_exists($user, 'isAdministrator') && $user->isAdministrator();
    }

    /**
     * Other models may use the permissions trait too; only the panel's users are in the tree.
     */
    protected function isPanelUser(Model $user): bool
    {
        $class = config('admin.database.users_model');

        return $user instanceof $class;
    }

    /**
     * The record as it is in the database, without unsaved changes.
     */
    protected function stored(Model $model): Model
    {
        return $model->newQueryWithoutScopes()->find($model->getKey()) ?: $model;
    }

    /**
     * Keep a value for the rest of the request.
     *
     * @return mixed
     */
    protected function remember(string $key, callable $callback)
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::CACHE.$key)) {
            $attributes->set(self::CACHE.$key, $callback());
        }

        return $attributes->get(self::CACHE.$key);
    }

    protected function newUser(): Model
    {
        return $this->newModel('users_model');
    }

    protected function newModel(string $key): Model
    {
        $class = config('admin.database.'.$key);

        return new $class;
    }

    protected function settingModel(): string
    {
        return config('admin.database.settings_model') ?: Setting::class;
    }
}
