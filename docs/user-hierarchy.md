# User Hierarchy

Available from 2.2.0. Every admin user has a parent. What a user may do, and the rows they own, flow **up** to the users above them and never down:

```
Administrator (user 1)
├── Manager            has their own permissions, and those of Staff and Intern
│   └── Staff          has their own permissions, and those of Intern
│       └── Intern     has only their own permissions
└── Peer               has only their own permissions
```

New users are children of user 1 unless you choose another parent. The `administrator` role never flows up: a user with an administrator below them does not become one.

## Turn It On

The hierarchy is on for new installs. After an update it is **off**, and nothing changes until you turn it on:

1. Run `php artisan admin:upgrade`. It adds the columns and puts the existing users under user 1.
2. In **Admin > Roles**, set the **Level** of each role. Every role starts at 0.
3. In **Admin > Users**, edit the users and choose their **Parent**.
4. In **Admin > Users**, open **Hierarchy settings**, set **User hierarchy** to **On** and press **Save**.

Set the levels before you turn it on. While every role is at level 0, users who are not administrators can only give the roles they have themselves.

## The Switches

Administrators find these under **Hierarchy settings** at the top of the Users list:

| Switch | On |
|--------|----|
| **User hierarchy** | The master switch. Off: the panel ignores the tree, the role levels and the other switches. |
| **Inherit permissions** | A parent also has the permissions of the users below, and sees the menu items that their roles see. |
| **Inherit grid rows** | A parent also sees the rows of the users below, on pages whose rows have an owner (see [Rows With an Owner](#rows-with-an-owner)). |
| **Limit users page** | Users who are not administrators manage only themselves and the users below them. |

The last three are defaults. Each user can have values of their own: in the user form, administrators choose **Default**, **On** or **Off** for each. The form also lists the permissions that the user inherits, with the user each one comes from.

The same from the command line:

```bash
# Show the switches
php artisan admin:hierarchy

# Turn the hierarchy on or off
php artisan admin:hierarchy --enable
php artisan admin:hierarchy --disable

# Change the defaults
php artisan admin:hierarchy --permissions=on --rows=off --users=on
```

The values in `config/admin.php` apply until someone saves the switches:

```php
'hierarchy' => [
    'enable'      => false, // The master switch
    'permissions' => true,  // Inherit permissions
    'rows'        => true,  // Inherit grid rows
    'users'       => true,  // Limit users page
    'root'        => 1,     // The user at the top, and the parent of new users
],
```

## Role Levels

Each role has a **Level**. A higher number ranks higher, `administrator` is always the highest, and the level of a user is the highest level of their own roles. While the hierarchy is on, users who are not administrators:

- cannot create, change or delete a user above their own level;
- cannot create, change or delete a role at or above their own level;
- can give only the roles below their level, or roles they have themselves;
- can give only permissions they have, their own or inherited;
- cannot change a permission that they have themselves;
- can place users only below themselves;
- cannot change their own roles and permissions.

The forms offer only the allowed choices, and the server refuses everything else.

## Moving and Deleting Users

- To move a user, change **Parent** in the user form. Everyone below them moves too.
- A user cannot be placed below themselves or below one of their own children.
- When you delete a user, their children move one level up.
- The user at the top of the tree cannot be deleted while the hierarchy is on.

## Rows With an Owner

Permissions decide which pages open. To limit the **rows** on a page too, give the table an owner column and add the trait to the model:

```php
Schema::table('posts', function (Blueprint $table) {
    $table->unsignedInteger('admin_user_id')->nullable()->index();
});
```

```php
use SuperAdmin\Admin\Traits\OwnedByAdminUser;

class Post extends Model
{
    use OwnedByAdminUser;
}
```

In the panel, while the hierarchy is on:

- A new row belongs to the user who creates it.
- Users see their own rows and, with **Inherit grid rows**, the rows of the users below them. This covers lists, exports, forms, detail pages, deletes and row actions.
- Administrators see every row. Rows without an owner show to administrators only, so fill the column for the rows you already have.
- What a parent may do with a child's row, such as edit or delete, is decided by the parent's permissions as usual.

Outside the panel, such as in your website, API, queue jobs and console commands, the trait hides nothing.

For another column name, set `$ownerColumn` on the model. `$post->adminUser` is the owner:

```php
protected $ownerColumn = 'created_by';
```

> **Queries without the model.** The trait works through an Eloquent global scope. Queries built with `DB::table()`, or with `withoutGlobalScopes()`, return every row.

## In Code

```php
use SuperAdmin\Admin\Facades\Admin;

Admin::hierarchy()->enabled();              // Is the hierarchy on?

$user = Admin::user();
$user->parent;                              // The user above
$user->children;                            // The users directly below
$user->descendantIds();                     // The ids of everyone below
$user->isAncestorOf($other);                // Is $other below $user?

$user->can('edit-posts');                   // Includes inherited permissions
Admin::hierarchy()->inheritedPermissions($user); // Each with the user it comes from
```

Changes to users, roles and the tree are kept in the [change history](change-history.md), where administrators can roll them back.
