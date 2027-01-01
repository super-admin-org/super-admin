<?php

namespace SuperAdmin\Admin;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use SuperAdmin\Admin\Auth\Database\Menu;
use SuperAdmin\Admin\Auth\Hierarchy;
use SuperAdmin\Admin\Auth\TwoFactor\TwoFactor;
use SuperAdmin\Admin\Controllers\AuthController;
use SuperAdmin\Admin\History\ChangeHistory;
use SuperAdmin\Admin\Layout\Content;
use SuperAdmin\Admin\Manual\Manual;
use SuperAdmin\Admin\Manual\ManualManager;
use SuperAdmin\Admin\Template\ColorMode;
use SuperAdmin\Admin\Template\TemplateManager;
use SuperAdmin\Admin\Traits\HasAssets;
use SuperAdmin\Admin\Widgets\Navbar;

/**
 * Class Admin.
 */
class Admin
{
    use HasAssets;

    /**
     * The super-admin version.
     *
     * @var string
     */
    public const VERSION = '2.3.0';

    /**
     * @var Navbar
     */
    protected static $navbar;

    /**
     * @var array
     */
    protected $menu = [];

    /**
     * @var string
     */
    public static $metaTitle;

    /**
     * @var string
     */
    public static $favicon;

    /**
     * @var array
     */
    public static $extensions = [];

    /**
     * @var []Closure
     */
    protected static $bootingCallbacks = [];

    /**
     * @var []Closure
     */
    protected static $bootedCallbacks = [];

    /**
     * Returns the long version of super-admin.
     *
     * @return string The long application version
     */
    public static function getLongVersion()
    {
        return sprintf('super-admin <comment>version</comment> <info>%s</info>', self::VERSION);
    }

    /**
     * @return Grid
     *
     * @deprecated since v1.6.1
     */
    public function grid($model, Closure $callable)
    {
        return new Grid($this->getModel($model), $callable);
    }

    /**
     * @return Form
     *
     *  @deprecated since v1.6.1
     */
    public function form($model, Closure $callable)
    {
        return new Form($this->getModel($model), $callable);
    }

    /**
     * Build a tree.
     *
     *
     * @return Tree
     */
    public function tree($model, ?Closure $callable = null)
    {
        return new Tree($this->getModel($model), $callable);
    }

    /**
     * Build show page.
     *
     * @param  mixed  $callable
     * @return Show
     */
    public function show($model, $callable = null)
    {
        return new Show($this->getModel($model), $callable);
    }

    /**
     * @return Content
     */
    public function content(?Closure $callable = null)
    {
        return new Content($callable);
    }

    /**
     * @return mixed
     */
    public function getModel($model)
    {
        if ($model instanceof Model) {
            return $model;
        }

        if (is_string($model) && class_exists($model)) {
            return $this->getModel(new $model);
        }

        throw new InvalidArgumentException("$model is not a valid model");
    }

    /**
     * Left sider-bar menu, without the items hidden on Admin > Menu.
     *
     * @return array
     */
    public function menu()
    {
        if (! empty($this->menu)) {
            return $this->menu;
        }

        $menuClass = config('admin.database.menu_model');

        /** @var Menu $menuModel */
        $menuModel = new $menuClass;

        return $this->menu = $this->withoutHiddenItems($menuModel->toTree());
    }

    /**
     * Leave out the hidden items with everything inside them, and the groups
     * that have no visible item left.
     */
    protected function withoutHiddenItems(array $items): array
    {
        $visible = [];

        foreach ($items as $item) {
            if (! ($item['is_visible'] ?? true)) {
                continue;
            }

            if (! empty($item['children'])) {
                $item['children'] = $this->withoutHiddenItems($item['children']);

                if ($item['children'] === []) {
                    continue;
                }
            }

            $visible[] = $item;
        }

        return $visible;
    }

    /**
     * @param  array  $menu
     * @return array
     */
    public function menuLinks($menu = [])
    {
        if (empty($menu)) {
            $menu = $this->menu();
        }

        $links = [];

        foreach ($menu as $item) {
            if (! empty($item['children'])) {
                $links = array_merge($links, $this->menuLinks($item['children']));
            } else {
                $links[] = Arr::only($item, ['title', 'uri', 'icon']);
            }
        }

        return $links;
    }

    /**
     * Set admin title.
     *
     * @param  string  $title
     * @return void
     */
    public static function setTitle($title)
    {
        self::$metaTitle = $title;
    }

    /**
     * Get admin title.
     *
     * @return string
     */
    public function title()
    {
        return self::$metaTitle ? self::$metaTitle : config('admin.title');
    }

    /**
     * @param  null|string  $favicon
     * @return string|void
     */
    public function favicon($favicon = null)
    {
        if (is_null($favicon)) {
            return static::$favicon;
        }

        static::$favicon = $favicon;
    }

    /**
     * Get the currently authenticated user.
     *
     * @return Authenticatable|null
     */
    public function user()
    {
        return static::guard()->user();
    }

    /**
     * Get the guard name.
     *
     * @return string
     */
    public function guardName()
    {
        return config('admin.auth.guard') ?: 'admin';
    }

    /**
     * Attempt to get the guard from the local cache.
     *
     * @return Guard|StatefulGuard
     */
    public function guard()
    {
        return Auth::guard(static::guardName());
    }

    /**
     * Set navbar.
     *
     *
     * @return Navbar
     */
    public static function navbar(?Closure $builder = null)
    {
        if (is_null($builder)) {
            return static::getNavbar();
        }

        call_user_func($builder, static::getNavbar());
    }

    /**
     * Get navbar object.
     *
     * @return Navbar
     */
    public static function getNavbar()
    {
        if (is_null(static::$navbar)) {
            static::$navbar = new Navbar;
        }

        return static::$navbar;
    }

    /**
     * Register the super-admin builtin routes.
     *
     * @return void
     *
     * @deprecated Use Admin::routes() instead();
     */
    public function registerAuthRoutes()
    {
        $this->routes();
    }

    /**
     * Register the super-admin builtin routes.
     *
     * @return void
     */
    public function routes()
    {
        $attributes = [
            'prefix' => config('admin.route.prefix'),
            'middleware' => config('admin.route.middleware'),
        ];

        app('router')->group($attributes, function ($router) {
            /* @var \Illuminate\Support\Facades\Route $router */
            $router->namespace('\SuperAdmin\Admin\Controllers')->group(function ($router) {
                /* @var \Illuminate\Routing\Router $router */
                $router->put('auth/users/hierarchy', 'UserController@updateHierarchy')->name('admin.auth.users.hierarchy');
                $router->resource('auth/users', 'UserController')->names('admin.auth.users');
                $router->resource('auth/roles', 'RoleController')->names('admin.auth.roles');
                $router->resource('auth/permissions', 'PermissionController')->names('admin.auth.permissions');
                $router->resource('auth/menu', 'MenuController', ['except' => ['create']])->names('admin.auth.menu');
                $router->put('auth/menu/{menu}/visibility', 'MenuController@visibility')->name('admin.auth.menu.visibility');
                $router->resource('auth/logs', 'LogController', ['only' => ['index', 'destroy']])->names('admin.auth.logs');
                $router->get('auth/history', 'HistoryController@index')->name('admin.auth.history.index');
                $router->get('auth/history/{history}', 'HistoryController@show')->name('admin.auth.history.show');
                $router->post('auth/history/{history}/rollback', 'HistoryController@rollback')->name('admin.auth.history.rollback');
                $router->get('auth/templates', 'TemplateController@index')->name('admin.auth.templates.index');
                $router->put('auth/templates', 'TemplateController@update')->name('admin.auth.templates.update');
                $router->delete('auth/templates', 'TemplateController@destroy')->name('admin.auth.templates.destroy');
                $router->get('auth/two-factor', 'TwoFactorController@index')->name('admin.two-factor');
                $router->post('auth/two-factor', 'TwoFactorController@store')->name('admin.two-factor.enable');
                $router->put('auth/two-factor', 'TwoFactorController@update')->name('admin.two-factor.confirm');
                $router->delete('auth/two-factor', 'TwoFactorController@destroy')->name('admin.two-factor.disable');
                $router->post('auth/two-factor/recovery-codes', 'TwoFactorController@recoveryCodes')->name('admin.two-factor.recovery-codes');
                $router->put('auth/two-factor/policy', 'TwoFactorController@updatePolicy')->name('admin.two-factor.policy');
                $router->delete('auth/two-factor/policy', 'TwoFactorController@destroyPolicy')->name('admin.two-factor.policy.reset');
                $router->get('auth/panel', 'PanelController@index')->name('admin.auth.panel.index');
                $router->put('auth/panel', 'PanelController@update')->name('admin.auth.panel.update');
                $router->delete('auth/panel', 'PanelController@destroy')->name('admin.auth.panel.destroy');

                $router->post('_handle_form_', 'HandleController@handleForm')->name('admin.handle-form');
                $router->post('_handle_action_', 'HandleController@handleAction')->name('admin.handle-action');
                $router->get('_handle_selectable_', 'HandleController@handleSelectable')->name('admin.handle-selectable');
                $router->get('_handle_renderable_', 'HandleController@handleRenderable')->name('admin.handle-renderable');
            });

            $authController = config('admin.auth.controller', AuthController::class);

            /* @var \Illuminate\Routing\Router $router */
            $router->get('auth/login', $authController.'@getLogin')->name('admin.login');
            $router->post('auth/login', $authController.'@postLogin');
            $router->get('auth/two-factor/challenge', $authController.'@getTwoFactorChallenge')->name('admin.two-factor.challenge');
            $router->post('auth/two-factor/challenge', $authController.'@postTwoFactorChallenge');
            $router->get('auth/logout', $authController.'@getLogout')->name('admin.logout');
            $router->get('auth/setting', $authController.'@getSetting')->name('admin.setting');
            $router->put('auth/setting', $authController.'@putSetting');
        });

        app('router')->getRoutes()->refreshNameLookups();
        app('router')->getRoutes()->refreshActionLookups();
    }

    /**
     * Extend a extension.
     *
     * @param  string  $name
     * @param  string  $class
     * @return void
     */
    public static function extend($name, $class)
    {
        static::$extensions[$name] = $class;
    }

    public static function booting(callable $callback)
    {
        static::$bootingCallbacks[] = $callback;
    }

    public static function booted(callable $callback)
    {
        static::$bootedCallbacks[] = $callback;
    }

    /**
     * Bootstrap the admin application.
     */
    public function bootstrap()
    {
        static::template()->apply();

        $this->fireBootingCallbacks();

        require config('admin.bootstrap', admin_path('bootstrap.php'));

        $this->addAdminAssets();

        $this->fireBootedCallbacks();
    }

    /**
     * Add JS & CSS assets to pages.
     */
    protected function addAdminAssets()
    {
        $assets = Form::collectFieldAssets();

        self::css($assets['css']);
        self::js($assets['js']);
    }

    /**
     * Call the booting callbacks for the admin application.
     */
    protected function fireBootingCallbacks()
    {
        foreach (static::$bootingCallbacks as $callable) {
            call_user_func($callable);
        }
    }

    /**
     * Call the booted callbacks for the admin application.
     */
    protected function fireBootedCallbacks()
    {
        foreach (static::$bootedCallbacks as $callable) {
            call_user_func($callable);
        }
    }

    /**
     * The template manager: list, resolve and switch admin templates.
     */
    public static function template(): TemplateManager
    {
        return app(TemplateManager::class);
    }

    /**
     * The colors of the panel: bright, dark, or those of the user's device.
     */
    public static function colorMode(): ColorMode
    {
        return app(ColorMode::class);
    }

    /**
     * What an update still needs: outdated assets and pending migrations.
     */
    public static function upgrade(): Upgrade
    {
        return app(Upgrade::class);
    }

    /**
     * The user tree: who is above whom, what flows up, and who may manage whom.
     */
    public static function hierarchy(): Hierarchy
    {
        return app(Hierarchy::class);
    }

    /**
     * The change history: what changed in the panel, by whom, and rolling it back.
     */
    public static function history(): ChangeHistory
    {
        return app(ChangeHistory::class);
    }

    /**
     * Two-factor authentication: mode, setup and code checks.
     */
    public static function twoFactor(): TwoFactor
    {
        return app(TwoFactor::class);
    }

    /**
     * The user manuals of the pages. With a page and a manual, write the
     * manual of that page, such as Admin::manual('posts', Manual::make('Posts')->...).
     */
    public static function manual(?string $page = null, ?Manual $manual = null): ManualManager
    {
        $manuals = app(ManualManager::class);

        if ($page !== null && $manual !== null) {
            $manuals->add($page, $manual);
        }

        return $manuals;
    }

    public static function asset($asset)
    {
        return url('/vendor/super-admin/'.$asset);
    }

    public static function js_trans()
    {
        $lang_array = json_encode(__('admin'));

        return '<script>var admin_lang_arr = '.$lang_array.'</script>';
    }
}
