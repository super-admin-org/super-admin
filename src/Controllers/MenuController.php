<?php

namespace SuperAdmin\Admin\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use SuperAdmin\Admin\Form;
use SuperAdmin\Admin\Layout\Column;
use SuperAdmin\Admin\Layout\Content;
use SuperAdmin\Admin\Layout\Row;
use SuperAdmin\Admin\Tree;
use SuperAdmin\Admin\Widgets\Box;

class MenuController extends Controller
{
    use HasResourceActions;

    /**
     * Index interface.
     *
     *
     * @return Content
     */
    public function index(Content $content)
    {
        return $content
            ->title(trans('admin.menu'))
            ->description(trans('admin.list'))
            ->row(function (Row $row) {
                $row->column(6, $this->treeView()->render());

                $row->column(6, function (Column $column) {
                    $form = new \SuperAdmin\Admin\Widgets\Form;
                    $form->action(admin_url('auth/menu'));
                    $form->attribute('data-manual', 'menu-form');

                    $menuModel = config('admin.database.menu_model');
                    $permissionModel = config('admin.database.permissions_model');
                    $roleModel = config('admin.database.roles_model');

                    $form->select('parent_id', trans('admin.parent_id'))->options($menuModel::selectOptions());
                    $form->text('title', trans('admin.title'))->rules('required');
                    $form->icon('icon', trans('admin.icon'))->default('fa-bars')->rules('required')->help($this->iconHelp());
                    $form->text('uri', trans('admin.uri'));
                    $form->multipleSelect('roles', trans('admin.roles'))->options($roleModel::all()->pluck('name', 'id'));
                    if ((new $menuModel)->withPermission()) {
                        $form->select('permission', trans('admin.permission'))->options($permissionModel::pluck('name', 'slug'));
                    }
                    $form->hidden('_token')->default(csrf_token());

                    $column->append((new Box(trans('admin.new'), $form))->style('success'));
                });
            });
    }

    /**
     * Redirect to edit page.
     *
     * @param  int  $id
     * @return RedirectResponse
     */
    public function show($id)
    {
        return redirect()->route('admin.auth.menu.edit', ['menu' => $id]);
    }

    /**
     * @return Tree
     */
    protected function treeView()
    {
        $menuModel = config('admin.database.menu_model');

        $tree = new Tree(new $menuModel);

        $tree->disableCreate();

        $tree->branch(function ($branch) {
            $payload = "<i class='{$branch['icon']}'></i>&nbsp;<strong>{$branch['title']}</strong>";

            if (! isset($branch['children'])) {
                if (url()->isValidUrl($branch['uri'])) {
                    $uri = $branch['uri'];
                } else {
                    $uri = admin_url($branch['uri']);
                }

                $payload .= "&nbsp;&nbsp;&nbsp;<a href=\"$uri\" class=\"dd-nodrag\">$uri</a>";
            }

            return $payload;
        });

        if ($this->canHideItems()) {
            $tree->branchActions(function ($branch) {
                return view('admin::tree.visibility', [
                    'id' => $branch['id'],
                    'visible' => (bool) ($branch['is_visible'] ?? true),
                ])->render();
            });
        }

        return $tree;
    }

    /**
     * Show or hide a menu item for every user. Pages stay reachable by their
     * address: roles and permissions decide who may open them.
     *
     * @param  int|string  $id
     */
    public function visibility(Request $request, $id): JsonResponse
    {
        if (! $this->canHideItems()) {
            return response()->json(['status' => false, 'message' => admin_text('menu_visibility.not_migrated')], 409);
        }

        $visible = $request->validate(['visible' => ['required', 'boolean']])['visible'];

        $item = config('admin.database.menu_model')::query()->findOrFail($id);
        $item->setAttribute('is_visible', (bool) $visible);
        $item->save();

        $message = $item->is_visible ? 'shown' : ($this->leadsToThisPage($item) ? 'hidden_self' : 'hidden');

        return response()->json([
            'status' => true,
            'visible' => (bool) $item->is_visible,
            'message' => admin_text('menu_visibility.'.$message, [
                'title' => admin_trans($item->title),
                'url' => admin_url('auth/menu'),
            ]),
        ]);
    }

    /**
     * Whether the menu table has the column of the switch: its migration may not have run yet.
     */
    protected function canHideItems(): bool
    {
        $menuModel = config('admin.database.menu_model');
        $menu = new $menuModel;

        return $menu->getConnection()->getSchemaBuilder()->hasColumn($menu->getTable(), 'is_visible');
    }

    /**
     * Whether hiding the item takes the link to Admin > Menu out of the sidebar.
     */
    protected function leadsToThisPage(Model $item): bool
    {
        $page = $item->newQuery()->where('uri', 'auth/menu')->first();

        for ($depth = 0; $page && $depth < 20; $depth++) {
            if ($page->is($item)) {
                return true;
            }

            $page = $page->newQuery()->find($page->{$page->getParentColumn()});
        }

        return false;
    }

    /**
     * Edit interface.
     *
     * @param  string  $id
     * @return Content
     */
    public function edit($id, Content $content)
    {
        return $content
            ->title(trans('admin.menu'))
            ->description(trans('admin.edit'))
            ->row($this->form()->edit($id));
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    public function form()
    {
        $menuModel = config('admin.database.menu_model');
        $permissionModel = config('admin.database.permissions_model');
        $roleModel = config('admin.database.roles_model');

        $form = new Form(new $menuModel);

        $form->display('id', 'ID');

        $form->select('parent_id', trans('admin.parent_id'))->options($menuModel::selectOptions());
        $form->text('title', trans('admin.title'))->rules('required');
        $form->icon('icon', trans('admin.icon'))->default('fa-bars')->rules('required')->help($this->iconHelp());
        $form->text('uri', trans('admin.uri'));
        $form->multipleSelect('roles', trans('admin.roles'))->options($roleModel::all()->pluck('name', 'id'));
        if ($form->model()->withPermission()) {
            $form->select('permission', trans('admin.permission'))->options($permissionModel::pluck('name', 'slug'));
        }

        $form->display('created_at', trans('admin.created_at'));
        $form->display('updated_at', trans('admin.updated_at'));

        return $form;
    }

    /**
     * Help message for icon field.
     *
     * @return string
     */
    protected function iconHelp()
    {
        return 'For more icons please see <a href="http://fontawesome.io/icons/" target="_blank">http://fontawesome.io/icons/</a>';
    }
}
