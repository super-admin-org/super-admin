# Permissions

Super Admin includes a built-in RBAC (Role-Based Access Control) system with users, roles, and permissions.

## Built-in Management Pages

Access these from the sidebar under **Auth**:

- **Users** (`/admin/auth/users`) - Manage admin accounts
- **Roles** (`/admin/auth/roles`) - Manage roles
- **Permissions** (`/admin/auth/permissions`) - Manage permissions
- **Menu** (`/admin/auth/menu`) - Manage sidebar menu

## Route Permissions

Permissions are bound to HTTP routes. When creating a permission:

1. Set a **slug** (e.g., `manage-posts`)
2. Select **HTTP methods** (GET, POST, PUT, DELETE, etc.)
3. Enter **path patterns** (e.g., `/posts*`)

A path of `/posts*` matches `/admin/posts`, `/admin/posts/create`, etc.

## Checking Permissions in Code

### Permission Check

```php
use SuperAdmin\Admin\Auth\Permission;

// Throws 403 if user doesn't have permission
Permission::check('manage-posts');
```

### Role Check

```php
// Throws 403 if user doesn't have role
Permission::allow('administrator');
```

### User Helper Methods

```php
// Get current admin user
$user = Admin::user();

// Check permission
if ($user->can('manage-posts')) {
    // Has permission
}

// Check role
if ($user->isRole('editor')) {
    // Has role
}

// Check multiple roles
if ($user->inRoles(['administrator', 'editor'])) {
    // Has one of these roles
}

// Check if administrator
if ($user->isAdministrator()) {
    // Is super admin
}
```

## Permission Middleware

Apply permissions to route groups:

### Allow Roles

```php
Route::group([
    'middleware' => 'admin.permission:allow,administrator,editor',
], function ($router) {
    $router->resource('posts', PostController::class);
});
```

### Deny Roles

```php
Route::group([
    'middleware' => 'admin.permission:deny,guest',
], function ($router) {
    // ...
});
```

### Check Permission

```php
Route::group([
    'middleware' => 'admin.permission:check,manage-posts',
], function ($router) {
    $router->resource('posts', PostController::class);
});
```

## Permission in Controller

```php
class PostController extends AdminController
{
    public function index(Content $content)
    {
        Permission::check('view-posts');
        // ...
    }

    public function create(Content $content)
    {
        Permission::check('create-posts');
        // ...
    }
}
```

## Conditional UI Elements

```php
// In grid
$grid->actions(function ($actions) {
    if (!Admin::user()->can('delete-posts')) {
        $actions->disableDelete();
    }
});

// In form
if (Admin::user()->can('manage-settings')) {
    $form->text('advanced_setting');
}
```

## Menu Permissions

When `menu_bind_permission` is enabled in `config/admin.php`, menu items are only visible to users with the associated role.

```php
// config/admin.php
'menu_bind_permission' => true,
```

## Hiding Menu Items

By default the sidebar shows every item that the user's roles and permissions allow. In **Admin > Menu**, the switch on each item hides it, with everything inside it, for **every** user, administrators too: it leaves the sidebar and the menu search. The switch saves at once, and the item keeps its roles, permission and place. Available from 2.1.0.

- **Hiding is not access control.** The page still opens by its address. To close it, use roles and permissions.
- A group whose items are all hidden is hidden too.
- If you hide **Menu** itself, or the group it is in, open `/admin/auth/menu` to show it again.

In code, the state is the `is_visible` column of the menu model:

```php
use SuperAdmin\Admin\Auth\Database\Menu;

Menu::where('uri', 'helpers/scaffold')->update(['is_visible' => false]);
```

## Parent and Child Users

Users can form a tree, in which a parent also has the permissions of the users below them, and sees their rows. Roles have levels, so a lower role cannot create a higher one. See [User Hierarchy](user-hierarchy.md). Available from 2.2.0.

## Operation Log

All admin actions are logged to the `admin_operation_log` table. Configure in `config/admin.php`:

```php
'operation_log' => [
    'enable' => true,
    'allowed_methods' => ['GET', 'HEAD', 'POST', 'PUT', 'DELETE'],
    'secret_fields' => ['password', 'password_confirmation'],
    'except' => [
        'admin/auth/logs*',  // Exclude log viewing from logging
    ],
],
```

Passwords, two-factor codes, tokens and API keys are always masked, also without `secret_fields`. To see the old and new values of what changed, and roll a change back, use the [change history](change-history.md).
