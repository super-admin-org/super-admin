# Upgrading

## Updating the Package

Update Super Admin and its extensions together:

```bash
composer update "super-admin-org/*"
```

This stays inside the versions your `composer.json` allows, for example 2.0 to a newer 2.x. To move from 1.x to 2.x, follow [Upgrading from 1.x to 2.x](#upgrading-from-1x-to-2x).

Then finish the update with one command. It publishes the new assets, runs the new Super Admin and extension migrations, clears the compiled views and, if the application caches its routes, rebuilds the route cache:

```bash
php artisan admin:upgrade
```

| Option | Effect |
|--------|--------|
| `--force` | Run the migrations in production without asking |
| `--skip-assets` | Do not publish the assets |
| `--skip-migrations` | Do not run the migrations |

### What happens automatically

- **Assets.** Super Admin and its extensions tag their assets `laravel-assets`. Laravel apps already run `php artisan vendor:publish --tag=laravel-assets --force` after every `composer update` (the `post-update-cmd` script in `composer.json`), so new CSS and JavaScript arrive without a manual step.
- **Migrations.** The package migrations are loaded from the package, so `php artisan migrate` runs new ones without publishing them first. Copies that older versions published to `database/migrations` keep working, and no migration runs twice. To publish and edit the migrations yourself, set `'load_migrations' => false` under `database` in `config/admin.php`.
- **Route cache.** If the application caches its routes (`php artisan route:cache` or `php artisan optimize`), `admin:upgrade` rebuilds the cache, so new pages do not answer 404. If the cache cannot be rebuilt, it clears it and prints the error.
- **Reminder.** While the published assets are older than the package, or migrations have not run, administrators see a "Super Admin was updated" notice at the top of every page. Hide it with `'upgrade_notice' => false` in `config/admin.php`.

### Run it after every update

Add `admin:upgrade` to the `post-update-cmd` scripts of your application's `composer.json`:

```json
"scripts": {
    "post-update-cmd": [
        "@php artisan vendor:publish --tag=laravel-assets --ansi --force",
        "@php artisan admin:upgrade --no-interaction"
    ]
}
```

> **Production databases:** With `--no-interaction`, `admin:upgrade` does **not** migrate a production database (`APP_ENV=production`); it prints the pending migrations instead. Review them, back up the database, then run `php artisan admin:upgrade --force` (or `php artisan migrate --force`) as part of your deployment.

## Adding the New Menu Items

Updating never changes your menu. The default menu items are created only once, by `php artisan admin:install`, so an installation that started on an older version does not show the pages added later. Add them with the commands below. Each command checks first and never creates a duplicate, so you can run it as often as you like, for example on every deployment.

| Page | Where it appears | Command |
|------|------------------|---------|
| **Templates** | Sidebar, under **Admin** | `php artisan admin:template --menu` |
| **Panel settings** | Sidebar, under **Admin** | `php artisan admin:manual --menu` |
| **Change history** | Sidebar, under **Admin** | `php artisan admin:history --menu` |
| **Two-factor** | User menu (top right), not the sidebar | None needed |
| Extension pages | Sidebar | `php artisan admin:import <extension>` |

### Templates

```bash
php artisan admin:template --menu
```

It adds the **Templates** item (URI `auth/templates`, icon `icon-palette`) under the same parent as the **Menu** item, normally **Admin**. It also adds `/auth/templates` to the HTTP path of the **Auth management** permission. Run again, it only prints `Menu item "Templates" already exists.` It finds the item by its URI, so renaming or moving it does not cause a duplicate. Available from 2.0.0.

### Panel settings

```bash
php artisan admin:manual --menu
```

It adds the **Panel settings** item (URI `auth/panel`, icon `icon-sliders-h`) under the same parent as the **Menu** item, and `/auth/panel` to the HTTP path of the **Auth management** permission. On this page you choose the language of the user manuals and hide them everywhere or on single pages. Available from 2.1.0.

### Change history

```bash
php artisan admin:history --menu
```

It adds the **Change history** item (URI `auth/history`, icon `icon-undo`) under the same parent as the **Menu** item. Only administrators can open the page, so it needs no permission. Available from 2.2.0.

### Extensions

```bash
php artisan admin:import log-viewer
```

Repeat for each installed extension that has a page: `api-tester`, `config`, `helpers`, `log-viewer`, `media-manager`, `page-designer`, `phpinfo`, `redis-manager`, `reporter`, `scheduling`. Without a name, the command lists the installed extensions to choose from. An existing permission is recognised by its slug and is never added twice.

> **Renamed extension menu items.** `admin:import` recognises an existing menu item by its parent, title and URI together. If you renamed an extension's item or moved it to another parent, running the command again adds a second item. Skip `admin:import` for that extension.

### Two-factor

Two-factor needs no menu item. Each user opens it from the user menu at the top right (**Administrator > Two-factor**), and it needs no permission. Run `php artisan admin:upgrade` first, so its migration has run.

### Safe on every deployment

```bash
php artisan admin:upgrade --force && php artisan admin:template --menu && php artisan admin:manual --menu && php artisan admin:history --menu
```

`--force` runs the migrations in production without asking, so back up the database first. To run all of them after every `composer update`, put them in the `post-update-cmd` scripts of your application's `composer.json`:

```json
"scripts": {
    "post-update-cmd": [
        "@php artisan vendor:publish --tag=laravel-assets --ansi --force",
        "@php artisan admin:upgrade --no-interaction",
        "@php artisan admin:template --menu",
        "@php artisan admin:manual --menu",
        "@php artisan admin:history --menu"
    ]
}
```

Reload the admin page afterwards to see the new sidebar items.

### Without a terminal

1. Check that **Admin > Menu** has no **Templates** item yet. Adding it by hand does not check for duplicates.
2. In **Admin > Menu**, add an item: Parent **Admin**, Title **Templates**, Icon `icon-palette`, URI `auth/templates`.
3. In **Admin > Permission**, edit **Auth management** and add `/auth/templates` on a new line of the HTTP path.

For **Panel settings**, do the same with Title **Panel settings**, Icon `icon-sliders-h`, URI `auth/panel` and the path `/auth/panel`.

For **Change history**, use Icon `icon-undo` and URI `auth/history`. It needs no permission.

## Upgrading to 2.2

2.2 has no breaking changes. Run `php artisan admin:upgrade`: it creates the change history table and adds the hierarchy columns to the users and roles tables. Then:

1. **Clean the operation log.** Earlier versions stored `password_confirmation` in it as plain text. `php artisan admin:redact-log --dry-run` counts the entries that hold a secret, and `php artisan admin:redact-log` masks them. This cannot be undone.
2. **Add the menu item:** `php artisan admin:history --menu`. The [change history](https://super-admin.org/laravel/change-history/) records from the update on; to record nothing, copy the `history` section into `config/admin.php` and set `enable` to `false`.
3. **The user hierarchy stays off** until you turn it on in **Admin > Users**. Set the role levels first: see [User Hierarchy](https://super-admin.org/laravel/user-hierarchy/).

These things behave differently after the update:

- The password field is empty when you edit a user. Leave it empty to keep the current password. A user controller of your own keeps working, but it still puts the stored password hash in the page: copy the password fields and the `saving` callback from the package's `UserController`.
- Typed passwords are not filled in again after a validation error.
- Uploads deleted in the panel move to `admin-trash` on the `local` disk instead of being deleted. `php artisan admin:history --prune=DAYS` empties it, or set `history.trash_disk` to `null`.
- **The user manuals show only on the Super Admin pages** from 2.2.1: the panel and its extensions. For the pages of your application too, set **Project pages** to **Show** in **Admin > Panel settings**, or run `php artisan admin:manual --project=show`. A choice saved with 2.2.0 stays.

## Upgrading to 2.1

2.1 has no breaking changes. It has one migration, the `is_visible` column of the `admin_menu` table; `php artisan admin:upgrade` runs it. Until then the menu works as before, without the show/hide switches. Two things look different after the update:

- **Pages have a user manual at the bottom.** From 2.2.1 these are only the Super Admin pages, until you turn on those of your application. The manual is in English until you choose Bangla or both. To show none, run `php artisan admin:manual --hide`, switch it off in **Admin > Panel settings**, or add `'manual' => ['enable' => false]` to `config/admin.php`. (`ADMIN_MANUAL` in `.env` works only after you copy the `manual` section from the package's `config/admin.php`.)
- **The footer and the login page link to super-admin.org** instead of GitHub.

Update the extensions too: their pages have manuals of their own from the releases of 2026-12-21 (for example log-viewer v1.4.0). If you published views to `resources/views/vendor/admin/`, compare your copy of `content.blade.php` with the package's: an older copy shows no manual. See https://super-admin.org/laravel/user-manual/ for all options.

## Upgrading from 1.x to 2.x

`composer update super-admin-org/super-admin` does **not** install 2.x. Your `composer.json` asks for `^1.x` (for example `^1.2`), which means "1.2 or newer, but below 2.0", and Composer never crosses a major version on its own. You change the requirement, then update Super Admin and its extensions in one step.

**Before you start:** back up the database and commit your code. 2.x needs PHP 8.0+ and Laravel 8 to 13, which every 1.x installation already meets (1.x needed PHP 8.2 and Laravel 10+).

### Step 1. Require 2.x

```bash
composer require super-admin-org/super-admin:~2.0 --no-update
```

This only changes the line in `composer.json`; nothing is installed yet. `~2.0` means any 2.x version, the same as `^2.0`. Check that `composer.json` now says `"super-admin-org/super-admin": "~2.0"`.

> **Windows: do not type ^2.0.** In PowerShell and cmd, Windows removes the `^` from `^2.0`, even inside quotes. Composer then writes the exact version `"2.0"` and warns *The "2.0" constraint for "super-admin-org/super-admin" appears too strict*. If you saw that warning, run the command above again; it replaces the line.


### Step 2. Update Super Admin and the extensions together

Run this only after Step 1. Before it, Composer prints *Nothing to modify in lock file* and stays on 1.x.

```bash
composer update "super-admin-org/*" --with-all-dependencies
```

When it works, the output contains a line like `Upgrading super-admin-org/super-admin (v1.2.1 => v2.0.3)`.

The extensions must move in the same step: their older releases only accept Super Admin 1.x. These are the first releases that accept 2.x:

| Extension | Works with 2.x from |
|-----------|---------------------|
| api-tester | v1.0.6 |
| ckeditor | v1.0.7 |
| config | v1.0.5 |
| grid-sortable | v1.0.5 |
| helpers | v1.18.3 |
| log-viewer | v1.3.3 |
| media-manager | v1.0.4 |
| page-designer | v1.0.6 |
| phpinfo | v1.0.1 |
| redis-manager | v1.0.5 |
| reporter | v1.0.6 |
| scheduling | v1.0.5 |

If Composer stops with an error like this:

```
- super-admin-org/log-viewer v1.3.2 requires super-admin-org/super-admin ^1.0
  -> ... but it conflicts with your root composer.json require (^2.0).
```

that extension is pinned to an old version in your `composer.json` (for example `"super-admin-org/log-viewer": "1.3.2"`). Change it to a range such as `"^1.3"` and run Step 2 again.

> **Why not one command?** `composer require super-admin-org/super-admin:~2.0 -W` fails when the extensions are locked to releases that only accept 1.x ("an update of this package was not requested"). Updating `super-admin-org/*` lets Composer move the core and every extension at once.

### Step 3. Finish the update

```bash
php artisan admin:upgrade
```

It publishes the 2.x assets, runs the new migrations (the `admin_settings` table and the two-factor columns on `admin_users`) and clears the compiled views. On a production server add `--force`, or it only lists the migrations.

> **Cached routes.** If your deployment runs `php artisan route:cache` or `php artisan optimize`, the cache still holds the 1.x routes, and the new pages (**Two-factor**, **Templates**) answer 404 NOT FOUND. `admin:upgrade` rebuilds the route cache from v2.0.3 on. With v2.0.0 to v2.0.2, run `php artisan route:cache` yourself after Step 3.

### Step 4. Choose the look

2.x has two templates: **Tailwind Light** (the default) and **Bootstrap Classic**, which is how 1.x looked. To keep the 1.x look, add this to `config/admin.php`:

```php
'template' => 'bootstrap-classic',
```

or switch at any time in **Admin > Templates**. Existing installations do not have that menu item yet; add it, with its permission path, with (see [Adding the New Menu Items](#adding-the-new-menu-items)):

```bash
php artisan admin:template --menu
```

See [Templates](templates.md).

### Step 5. Check what you customised

- **`config/admin.php`**: keep your file. The new settings (`template`, `template_switcher`, `two_factor`, `manual`, `upgrade_notice`, and `settings_table`, `settings_model`, `load_migrations` under `database`) have defaults. Copy a section from the package's `config/admin.php` only when you want to change it. Do not run `vendor:publish --tag=super-admin-config --force`: it replaces your file.
- **Published views** in `resources/views/vendor/admin/` now apply to every template. Views copied from 1.x contain Bootstrap markup; move them to `resources/views/vendor/admin/bootstrap-classic/` so they only change that template, and delete the ones you never edited.
- **A custom `AuthController`** that overrides `postLogin()` skips the two-factor check. Call `parent::postLogin($request)` from it, or keep two-factor off.
- **Published language files** from 1.x lack the new texts; Super Admin shows English for those until you add them.

### Step 6. Check the panel

Log in, open a few pages and **Admin > Templates**. The "Super Admin was updated" notice disappears once Step 3 has run. Two-factor login is available but changes nothing until a user turns it on (user menu > **Two-factor**); the options are listed in the [Changelog](../CHANGELOG.md).

## Version Compatibility

| Super Admin | Laravel | PHP | Pest |
|-------------|---------|-----|------|
| 2.x | 8.x / 9.x / 10.x / 11.x / 12.x / 13.x | >= 8.0 | 1.x / 2.x / 3.x / 4.x |
| 1.2.x | 10.x / 11.x / 12.x / 13.x | >= 8.2 | 2.x / 3.x / 4.x |

### Dev Dependency Matrix

Due to transitive dependency constraints, the test runner version depends on your Laravel version:

| Laravel | Pest | PHPUnit | nunomaduro/collision |
|---------|------|---------|---------------------|
| 10.x | 2.x | 10.x | ^7.0 |
| 11.x | 3.x | 11.x | ^8.0 |
| 12.x | 3.x / 4.x | 11.x / 12.x | ^8.0 |
| 13.x | 4.x | 12.x | ^8.9 |

Composer resolves the correct versions automatically.

## Upgrading from Open-Admin or Laravel-Admin

Super Admin is a fork of Open-Admin (itself a fork of Laravel-Admin). To migrate:

1. Update your `composer.json` to use `super-admin-org/super-admin`
2. Find and replace namespaces:
   - `OpenAdmin\Admin` to `SuperAdmin\Admin`
   - or `Encore\Admin` to `SuperAdmin\Admin`
3. Republish assets and config
4. Clear all caches

> **Not for updating Super Admin.** These commands copy the package's config, language files and migrations into your application and overwrite `config/admin.php`. Use them only when moving from Open-Admin or Laravel-Admin. To update Super Admin, follow [Updating the Package](#updating-the-package). If you ran them by mistake, `git diff config/admin.php` shows what changed and `git checkout -- config/admin.php` restores your version.

```bash
php artisan vendor:publish --provider="SuperAdmin\Admin\AdminServiceProvider" --force
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

## Upgrading Laravel

When upgrading your Laravel version, check the [Laravel upgrade guide](https://laravel.com/docs/upgrade) for breaking changes. Super Admin 2.x supports Laravel 8 through 13 simultaneously.
