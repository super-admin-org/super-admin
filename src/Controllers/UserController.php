<?php

namespace SuperAdmin\Admin\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SuperAdmin\Admin\Auth\Hierarchy;
use SuperAdmin\Admin\Auth\Permission;
use SuperAdmin\Admin\Auth\TwoFactor\ResetTwoFactor;
use SuperAdmin\Admin\Facades\Admin;
use SuperAdmin\Admin\Form;
use SuperAdmin\Admin\Grid;
use SuperAdmin\Admin\Layout\Content;
use SuperAdmin\Admin\Show;

class UserController extends AdminController
{
    use Concerns\ChecksHierarchy;

    /**
     * {@inheritdoc}
     */
    protected function title()
    {
        return trans('admin.administrator');
    }

    /**
     * The list of users, with the hierarchy settings above it for administrators.
     */
    public function index(Content $content)
    {
        $hierarchy = Admin::hierarchy();

        if (Permission::isAdministrator() && $hierarchy->canStore()) {
            $content->row(view('admin::hierarchy', [
                'settings' => $hierarchy->settings(),
                'switches' => array_keys(Hierarchy::SWITCHES),
                'tree' => $this->tree(),
            ]));
        }

        return parent::index($content);
    }

    /**
     * Save the panel-wide hierarchy switches.
     */
    public function updateHierarchy(Request $request): RedirectResponse
    {
        if (! Permission::isAdministrator()) {
            Permission::error();
        }

        $names = array_merge(['enable'], array_keys(Hierarchy::SWITCHES));
        $validated = $request->validate(array_fill_keys($names, ['required', Rule::in(['0', '1'])]));

        Admin::hierarchy()->saveSettings(array_map(fn ($value) => (string) $value === '1', $validated));

        admin_toastr(admin_text('hierarchy.saved'));

        return redirect()->route('admin.auth.users.index');
    }

    public function show($id, Content $content)
    {
        $this->authorizeUsers($id, false);

        return parent::show($id, $content);
    }

    public function edit($id, Content $content)
    {
        $this->authorizeUsers($id);

        return parent::edit($id, $content);
    }

    public function update($id)
    {
        $this->authorizeUsers($id);

        return $this->withHierarchyErrors('username', fn () => $this->getForm()->update($id));
    }

    public function store()
    {
        return $this->withHierarchyErrors('username', fn () => $this->getForm()->store());
    }

    public function destroy($id)
    {
        $this->authorizeUsers($id);

        return $this->getForm()->destroy($id);
    }

    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        $userModel = config('admin.database.users_model');

        $grid = new Grid(new $userModel);

        $grid->column('id', 'ID')->sortable();
        $grid->column('username', trans('admin.username'));
        $grid->column('name', trans('admin.name'));

        $hierarchy = Admin::hierarchy();

        if ($hierarchy->canStore() && method_exists($userModel, 'parent')) {
            $grid->column('parent.name', admin_text('hierarchy.parent'));

            if (($ids = $hierarchy->manageableIds()) !== null) {
                $grid->model()->whereIntegerInRaw('id', $ids);
            }
        }

        $grid->column('roles', trans('admin.roles'))->pluck('name')->label();

        $twoFactor = Admin::twoFactor();

        if ($twoFactor->canStore()) {
            $grid->column('two_factor_confirmed_at', $twoFactor->text('column'))->display(function ($confirmedAt) use ($twoFactor) {
                return $confirmedAt
                    ? '<span class="badge bg-success">'.e($twoFactor->text('status_on')).'</span>'
                    : '<span class="badge bg-secondary">'.e($twoFactor->text('status_off')).'</span>';
            });
        }

        $grid->column('created_at', trans('admin.created_at'));
        $grid->column('updated_at', trans('admin.updated_at'));

        $grid->actions(function (Grid\Displayers\Actions\Actions $actions) use ($twoFactor) {
            $manageable = Admin::hierarchy()->canManage($actions->row);

            if ($actions->getKey() == 1 || ! $manageable) {
                $actions->disableDelete();
            }

            if (! $manageable) {
                $actions->disableEdit();
            }

            if ($manageable && $twoFactor->canStore() && $twoFactor->enabledFor($actions->row)) {
                $actions->add(new ResetTwoFactor);
            }
        });

        $grid->tools(function (Grid\Tools $tools) {
            $tools->batch(function (Grid\Tools\BatchActions $actions) {
                $actions->disableDelete();
            });
        });

        return $grid;
    }

    /**
     * Make a show builder.
     *
     * @param  mixed  $id
     * @return Show
     */
    protected function detail($id)
    {
        $userModel = config('admin.database.users_model');

        $show = new Show($userModel::findOrFail($id));

        $show->field('id', 'ID');
        $show->field('username', trans('admin.username'));
        $show->field('name', trans('admin.name'));
        $show->field('roles', trans('admin.roles'))->as(function ($roles) {
            return $roles->pluck('name');
        })->label();
        $show->field('permissions', trans('admin.permissions'))->as(function ($permission) {
            return $permission->pluck('name');
        })->label();
        $show->field('created_at', trans('admin.created_at'));
        $show->field('updated_at', trans('admin.updated_at'));

        return $show;
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    public function form()
    {
        $userModel = config('admin.database.users_model');
        $permissionModel = config('admin.database.permissions_model');
        $roleModel = config('admin.database.roles_model');

        $form = new Form(new $userModel);

        $userTable = config('admin.database.users_table');
        $connection = config('admin.database.connection');

        $form->display('id', 'ID');
        $form->text('username', trans('admin.username'))
            ->creationRules(['required', "unique:{$connection}.{$userTable}"])
            ->updateRules(['required', "unique:{$connection}.{$userTable},username,{{id}}"]);

        $form->text('name', trans('admin.name'))->rules('required');
        $form->image('avatar', trans('admin.avatar'));
        // The stored hash never reaches the page: an empty password keeps the current one.
        $form->password('password', trans('admin.password'))
            ->creationRules('required|confirmed')
            ->updateRules('nullable|confirmed')
            ->customFormat(function () {
                return null;
            });
        $form->password('password_confirmation', trans('admin.password_confirmation'))
            ->rules('nullable|same:password');

        $form->ignore(['password_confirmation']);

        $hierarchy = Admin::hierarchy();
        $roleIds = $hierarchy->assignableRoleIds();
        $permissionIds = $hierarchy->assignablePermissionIds();
        $assignable = fn ($models, $ids) => $ids === null ? $models : $models->whereIn('id', $ids);

        $form->multipleSelect('roles', trans('admin.roles'))->options($assignable($roleModel::all(), $roleIds)->pluck('name', 'id'));
        $form->multipleSelect('permissions', trans('admin.permissions'))->options($assignable($permissionModel::all(), $permissionIds)->pluck('name', 'id'));

        $this->hierarchyFields($form);

        $form->display('created_at', trans('admin.created_at'));
        $form->display('updated_at', trans('admin.updated_at'));

        $form->saving(function (Form $form) use ($roleIds, $permissionIds) {
            if (! $form->password) {
                $form->password = $form->model()->password;
            } elseif ($form->model()->password != $form->password) {
                $form->password = Hash::make($form->password);
            }

            $this->checkLinks($form, 'roles', $roleIds);
            $this->checkLinks($form, 'permissions', $permissionIds);
        });

        return $form;
    }

    /**
     * The place in the user tree, and the switches of this user.
     */
    protected function hierarchyFields(Form $form): void
    {
        $hierarchy = Admin::hierarchy();
        $userModel = config('admin.database.users_model');

        if (! $hierarchy->canStore() || ! method_exists($userModel, 'parent')) {
            return;
        }

        $id = $this->editedUserId();
        $user = $id === null ? null : $userModel::query()->find($id);

        if ($hierarchy->canMove($id)) {
            $ids = $hierarchy->possibleParentIds($id);
            $default = Permission::isAdministrator() || ! $hierarchy->enabled() ? $hierarchy->rootId() : Admin::user()->id;

            $form->select('parent_id', admin_text('hierarchy.parent'))
                ->options($userModel::query()->whereIntegerInRaw('id', $ids)->orderBy('name')->pluck('name', 'id'))
                ->default($default)
                ->rules(['nullable', Rule::in($ids)])
                ->help(admin_text('hierarchy.parent_help'));
        }

        if (Permission::isAdministrator() && $hierarchy->enabled()) {
            $settings = $hierarchy->settings();

            foreach (Hierarchy::SWITCHES as $name => $column) {
                $form->select($column, admin_text('hierarchy.'.$name))
                    ->options([
                        'default' => admin_text('hierarchy.use_default', ['value' => admin_text($settings[$name] ? 'hierarchy.on' : 'hierarchy.off')]),
                        'on' => admin_text('hierarchy.on'),
                        'off' => admin_text('hierarchy.off'),
                    ])
                    ->default('default')
                    ->customFormat(fn ($value) => $value === null ? 'default' : ($value ? 'on' : 'off'))
                    ->rules('nullable|in:default,on,off')
                    ->help(admin_text('hierarchy.'.$name.'_help'));
            }
        }

        if ($user && $hierarchy->allows('permissions', $user)) {
            $inherited = $hierarchy->inheritedPermissions($user)
                ->groupBy(fn ($entry) => $entry['permission']->name)
                ->map(fn ($entries, $permission) => e($permission.' ('.$entries->pluck('user.name')->unique()->implode(', ').')'));

            $form->html($inherited->isEmpty() ? e(admin_text('hierarchy.nothing_inherited')) : $inherited->implode('<br>'), admin_text('hierarchy.inherited'));
        }
    }

    /**
     * Refuse roles and permissions the signed-in user may not give, and keep
     * those they may not take away. Nobody changes their own.
     *
     * @param  array<int, int>|null  $assignable
     *
     * @throws ValidationException
     */
    protected function checkLinks(Form $form, string $relation, ?array $assignable): void
    {
        $submitted = $form->input($relation);

        if ($assignable === null || ! is_array($submitted)) {
            return;
        }

        $user = $form->model();
        $current = $user->exists ? array_map('intval', $user->$relation()->get()->modelKeys()) : [];
        $links = Admin::hierarchy()->allowedLinks($submitted, $current, $user->exists && $user->is(Admin::user()) ? [] : $assignable);

        if ($links === null) {
            throw ValidationException::withMessages([$relation => admin_text('hierarchy.denied_'.$relation)]);
        }

        // The empty entry is what a browser sends too; it empties the relation.
        $form->input($relation, array_merge($links, [null]));
    }

    /**
     * Stop when the signed-in user may not reach one of these users.
     *
     * @param  int|string  $ids
     */
    protected function authorizeUsers($ids, bool $toChange = true): void
    {
        $hierarchy = Admin::hierarchy();
        $userModel = config('admin.database.users_model');
        $manageable = $hierarchy->manageableIds();

        foreach (array_filter(explode(',', (string) $ids)) as $id) {
            if ($manageable !== null && ! in_array((int) $id, $manageable, true)) {
                Permission::error();
            }

            $user = $toChange ? $userModel::query()->find($id) : null;

            if ($user && ! $hierarchy->canManage($user)) {
                Permission::error();
            }
        }
    }

    protected function editedUserId(): ?int
    {
        $route = request()->route();
        $id = $route ? $route->parameter('user') : null;

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * The users as rows of a tree, each with its depth; empty for a very large panel.
     *
     * @return array<int, array{id: int, name: string, depth: int}>
     */
    protected function tree(): array
    {
        $parents = Admin::hierarchy()->parents();

        if (count($parents) > 500) {
            return [];
        }

        $userModel = config('admin.database.users_model');
        $names = $userModel::query()->pluck('name', 'id');
        $children = [];

        foreach ($parents as $id => $parent) {
            $children[$parent ?? 0][] = $id;
        }

        $rows = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$rows, $children, $names) {
            foreach ($children[$parent] ?? [] as $id) {
                $rows[] = ['id' => $id, 'name' => (string) ($names[$id] ?? $id), 'depth' => $depth];
                $walk($id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $rows;
    }
}
