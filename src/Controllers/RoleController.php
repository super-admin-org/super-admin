<?php

namespace SuperAdmin\Admin\Controllers;

use Illuminate\Validation\ValidationException;
use SuperAdmin\Admin\Auth\Permission;
use SuperAdmin\Admin\Facades\Admin;
use SuperAdmin\Admin\Form;
use SuperAdmin\Admin\Grid;
use SuperAdmin\Admin\Layout\Content;
use SuperAdmin\Admin\Show;

class RoleController extends AdminController
{
    use Concerns\ChecksHierarchy;

    public function edit($id, Content $content)
    {
        $this->authorizeRoles($id);

        return parent::edit($id, $content);
    }

    public function update($id)
    {
        $this->authorizeRoles($id);

        return $this->withHierarchyErrors('slug', fn () => $this->getForm()->update($id));
    }

    public function store()
    {
        return $this->withHierarchyErrors('slug', fn () => $this->getForm()->store());
    }

    public function destroy($id)
    {
        $this->authorizeRoles($id);

        return $this->getForm()->destroy($id);
    }

    /**
     * Stop when a role is not below the level of the signed-in user.
     *
     * @param  int|string  $ids
     */
    protected function authorizeRoles($ids): void
    {
        $roleModel = config('admin.database.roles_model');

        foreach ($roleModel::query()->whereKey(array_filter(explode(',', (string) $ids)))->get() as $role) {
            if (! Admin::hierarchy()->canManageRole($role)) {
                Permission::error();
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    protected function title()
    {
        return trans('admin.roles');
    }

    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        $roleModel = config('admin.database.roles_model');

        $grid = new Grid(new $roleModel);

        $grid->column('id', 'ID')->sortable();
        $grid->column('slug', trans('admin.slug'));
        $grid->column('name', trans('admin.name'));

        if (Admin::hierarchy()->canStore()) {
            $grid->column('level', admin_text('hierarchy.level'))->display(function ($level) {
                return $this->slug === 'administrator' ? e(admin_text('hierarchy.highest')) : (int) $level;
            });
        }

        $grid->column('permissions', trans('admin.permission'))->pluck('name')->label();

        $grid->column('created_at', trans('admin.created_at'));
        $grid->column('updated_at', trans('admin.updated_at'));

        $grid->actions(function (Grid\Displayers\Actions\Actions $actions) {
            if ($actions->row->slug == 'administrator') {
                $actions->disableDelete();
            }

            if (! Admin::hierarchy()->canManageRole($actions->row)) {
                $actions->disableDelete();
                $actions->disableEdit();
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
        $roleModel = config('admin.database.roles_model');

        $show = new Show($roleModel::findOrFail($id));

        $show->field('id', 'ID');
        $show->field('slug', trans('admin.slug'));
        $show->field('name', trans('admin.name'));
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
        $permissionModel = config('admin.database.permissions_model');
        $roleModel = config('admin.database.roles_model');

        $form = new Form(new $roleModel);

        $form->display('id', 'ID');

        $form->text('slug', trans('admin.slug'))->rules('required');
        $form->text('name', trans('admin.name'))->rules('required');

        $hierarchy = Admin::hierarchy();
        $permissionIds = $hierarchy->assignablePermissionIds();
        $permissions = $permissionModel::all();

        if ($hierarchy->canStore()) {
            $form->number('level', admin_text('hierarchy.level'))->default(0)->min(0)
                ->rules('nullable|integer|min:0|max:1000000')
                ->help(admin_text('hierarchy.level_help'));
        }

        $form->listbox('permissions', trans('admin.permissions'))
            ->options(($permissionIds === null ? $permissions : $permissions->whereIn('id', $permissionIds))->pluck('name', 'id'))
            ->height(300);

        $form->saving(function (Form $form) use ($permissionIds) {
            $submitted = $form->input('permissions');

            if ($permissionIds === null || ! is_array($submitted)) {
                return;
            }

            $role = $form->model();
            $current = $role->exists ? array_map('intval', $role->permissions()->get()->modelKeys()) : [];
            $links = Admin::hierarchy()->allowedLinks($submitted, $current, $permissionIds);

            if ($links === null) {
                throw ValidationException::withMessages(['permissions' => admin_text('hierarchy.denied_permissions')]);
            }

            $form->input('permissions', array_merge($links, [null]));
        });

        $form->display('created_at', trans('admin.created_at'));
        $form->display('updated_at', trans('admin.updated_at'));

        return $form;
    }
}
