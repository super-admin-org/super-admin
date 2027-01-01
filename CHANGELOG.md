# Changelog

Documentation: https://super-admin.org/laravel/

## v2.3.0 - 2026-12-30

### Added

- Dark colors. The top bar and the login pages have a switch with Bright, Dark and System, which follows the device. Each browser remembers its own choice. Both templates have dark colors.
- Admin > Panel settings > Colors sets the colors for everyone who did not pick their own. The default is `color_mode` in `config/admin.php` or `ADMIN_COLOR_MODE` in `.env`: `light`, `dark` or `system`. It stays bright unless you change it.

### Fixed

- The text in dropdowns of the template Tailwind Light was cut off at the bottom.

### Upgrade

- Run `php artisan admin:upgrade`, which publishes the new assets, and reload the browser.
- Views of your own templates and copied views keep working in bright colors. For the switch, compare your copies of `partials/header.blade.php`, `index.blade.php` and `login.blade.php` with the new ones.

## v2.2.1 - 2026-12-24

### Changed

- The user manuals show only on the Super Admin pages (the panel and its extensions) by default. To show them on the pages of your application too, manuals you wrote with `Admin::manual()` included, set **Project pages** to Show on Admin > Panel settings, run `php artisan admin:manual --project=show`, or set `manual.groups.project` to `true` in `config/admin.php`. A choice already saved in the panel with 2.2.0, or set in your `config/admin.php`, stays as it is.

## v2.2.0 - 2026-12-23

### Security

- Passwords, two-factor codes, recovery codes, tokens and API keys are always masked in the operation log. Earlier versions hid `password` but stored `password_confirmation` as plain text. Run `php artisan admin:redact-log` once to mask what is already stored (`--dry-run` only counts); it cannot be undone. Add your own secret fields to `sensitive_fields` in `config/admin.php`.
- Typed passwords are no longer kept in the session when a form or the login fails validation.
- The user form and the user settings no longer put the stored password hash in the page. The password is empty when editing; leave it empty to keep the current one.

### Added

- Admin > Change history (`auth/history`), for administrators only: the old and new values of every record created, changed or deleted in the panel, with role and permission links. Roll back one change or a whole request; when a value changed again later, the page lists it and asks first. A rollback is recorded too.
- A user hierarchy: every user has a parent, and what a user may do flows up to the users above, never down. The `administrator` role never flows up. New users are children of user 1 by default; deleting a user moves the children one level up; loops are refused.
- Admin > Users has Hierarchy settings for administrators: the master switch, and the defaults for inheriting permissions, inheriting grid rows and limiting the users page. Each user can have values of their own in the user form, which also lists the inherited permissions with the user each one comes from.
- `use OwnedByAdminUser;` on a model limits its rows in the panel to their owner and the users above: lists, exports, forms, detail pages, deletes and row actions. The owner is kept in `admin_user_id`, or in the column named by `$ownerColumn`.
- Roles have a level. While the hierarchy is on, users who are not administrators cannot create, change or delete users and roles above their own level, and give only roles below it (or their own) and permissions they have.
- The hierarchy is on for new installs and off for existing ones. `php artisan admin:hierarchy` shows and changes the switches. Two migrations add the columns, which `php artisan admin:upgrade` runs.
- Admin > Panel settings shows or hides the manuals of the Super Admin pages (the panel and its extensions) and of the project pages separately, and lists the two kinds of pages apart. The defaults are `manual.groups` in `config/admin.php`; on the command line, `php artisan admin:manual --super-admin=hide --project=show`.
- Uploads deleted in the panel move to a private trash (`history.trash_disk`), so a rollback can restore them.
- `php artisan admin:history` shows the size of the history, `--prune=DAYS` deletes old entries and their files, `--menu` adds the menu item to existing installs. Entries are kept forever by default. The table needs a migration, which `php artisan admin:upgrade` runs.

### Known limits

- Changes made with `DB::`, bulk query updates or the console are not in the change history. Passwords and other secrets are never kept, so a rollback cannot restore them.

## v2.1.0 - 2026-12-21

### Added

- A user manual on every page, in English and Bangla: what the page is for, the pages to set up first (roles need permissions; users and the menu need roles and permissions), numbered steps, and a link to the full manual with pictures on super-admin.org. "Show the steps on the page" puts each step's number on its part of the page. A "?" button in the top bar opens it.
- Admin > Panel settings (`auth/panel`): show or hide the manuals, choose English, Bangla or both, and pick the pages that show none. The defaults come from `manual` in `config/admin.php` (`ADMIN_MANUAL`, `ADMIN_MANUAL_LANGUAGE`); `manual.panel => false` locks them. Existing installs add the menu item with `php artisan admin:manual --menu`.
- Admin > Menu: a switch on each item shows or hides it. A hidden item, with everything inside it, leaves the sidebar and the menu search of every user, administrators too; every item is shown by default, and roles and permissions work as before. The switch saves at once. The page stays reachable by its address: use permissions to close it. The new column `admin_menu.is_visible` needs a migration, which `php artisan admin:upgrade` runs.
- `$tree->branchActions(fn ($branch) => '...')` adds HTML before the edit and delete buttons of each branch of a tree.
- `Admin::manual('posts', Manual::make('Posts')->intro(...)->needs(...)->step(...))` writes the manual of your own page; extensions use `Admin::manual()->addForExtension()`. Pages of a resource without a manual get a general one for their list, form, detail page or tree.
- `php artisan admin:manual` shows the manual settings and changes them (`--show`, `--hide`, `--language=`, `--reset`, `--menu`).
- `Admin::manual()->skip()` shows no manual on the current page, for pages opened inside a dialog or a file picker.
- The general manual of a list explains dragging rows when the grid is sortable (grid-sortable extension).

### Changed

- Bootstrap Classic: a tree branch stays on one line; a long text is cut instead of pushing the buttons to a second line.
- The footer and the login pages link to https://super-admin.org/ instead of GitHub.

## v2.0.8 - 2026-12-11

### Added

- Grids: `$grid->disableFrozenColumns()` lets the checkbox and Action columns scroll sideways with the other columns, and `$grid->disableFixedFooter()` puts the pagination bar below the table. With `$grid->disableFixedHeader()`, each frozen part of a grid can now be turned off on its own, for one grid or for every grid through `Grid::init()`.

### Fixed

- v2.0.4 to v2.0.7 still reported version 2.0.3 (`Admin::VERSION`, the footer and `version.txt`); this release reports 2.0.8.

## v2.0.7 - 2026-12-11

### Changed

- Grids: the scroll box of the fixed header now grows while the page scrolls. Its bottom edge, horizontal scrollbar and the pagination stay at the bottom of the window, and scrolling down first moves the page until the header row docks under the top bar, so the rows get almost the whole screen; then the rows scroll. Scrolling back up reverses this.
- Grids: the pagination bar is slimmer, in one line with smaller page buttons and per-page selector.

## v2.0.6 - 2026-12-11

### Changed

- Grids in both templates: the header row stays visible while the rows scroll. The rows scroll inside a box that fits the screen, so the header row, the horizontal scrollbar and the pagination stay on screen without scrolling to the end of the table. Turn it off for one grid with `$grid->disableFixedHeader()`, or for every grid with `Grid::init(fn ($grid) => $grid->disableFixedHeader());` in `app/Admin/bootstrap.php`. `$grid->fixHeader()`, which only worked in Bootstrap Classic and stopped the table scrolling sideways, now just turns this behaviour on.

## v2.0.5 - 2026-12-11

### Changed

- Grids in both templates: the row checkbox column is frozen at the left edge and the **Action** column at the right edge, so both stay visible while a wide grid scrolls sideways. A soft shadow marks a frozen column only while other columns scroll beneath it. In Bootstrap Classic this replaces the white overlay that covered the last data columns.
- Grids in both templates: checked rows have a blue bar on the left edge. In Tailwind Light their background is also a stronger blue than the hover colour; Bootstrap Classic keeps its `--bs-table-selected-bg` colour. The select-all box shows a dash when only some rows are checked.
- Tailwind template grids: Edit / Show / Delete are now compact icon buttons in one toolbar, each with a tooltip. Call `$actions->showLabels()` in `$grid->actions()` to show the text labels as well. Row actions in both templates carry a `title` attribute with their name.

### Fixed

- Grid select-all toggled each row instead of setting it. With some rows already checked, ticking the header box unchecked those rows and checked the others. It now checks or unchecks every row, as its own state says.

## v2.0.4 - 2026-11-21

### Fixed

- A minified bundle (`php artisan admin:minify`) was served to every template, so a bundle left over from 1.x loaded the Bootstrap Classic styles and old JavaScript into Tailwind Light (blank strip next to the sidebar) and replaced the app's own `Admin::css()` / `Admin::js()` files. The manifest now records the template it was built for and is only used while that template is active; manifests from 1.x are ignored.
- Flash messages set as plain strings (`back()->with('success', 'Saved')`) showed an empty alert in both templates; the new `admin_flash_message()` helper reads strings, message bags, their JSON-serialized arrays and plain `title` / `message` arrays. A plain-string `errors` flash no longer fails with "Call to a member function hasBag() on string". The alert heading is only shown when there is a title.
- Tailwind template: empty grids showed the untranslated key `admin.no_records`; the line is in the English language file and the view falls back to "No records found" when an app's published file predates it.
- Tailwind template: the sidebar marked Dashboard as the active page on every page that has no menu item of its own. The panel's home link now only matches itself.
- When the `admin_settings` table did not exist yet, reading the active template or the two-factor mode ran a failing query. On PostgreSQL this aborted the surrounding transaction, so every later query in a database test (or in a transaction) failed with SQLSTATE 25P02. The table is now checked first.
- Scripts, styles and HTML queued with `Admin::script()`, `Admin::style()` and `Admin::html()` stayed in memory after the request, so long-running servers (Octane, Pest browser tests) printed one page's scripts on the next and threw "Cannot read properties of null". They are cleared after every request (`Admin::flushPageAssets()`).

## v2.0.3 - 2026-11-20

### Fixed

- After an update, **Two-factor**, **Templates** and other new pages answered 404 NOT FOUND when the application caches its routes (`php artisan route:cache` or `php artisan optimize`): the cache still held the routes of the old version. `php artisan admin:upgrade` now rebuilds the route cache when one exists. If the cache cannot be rebuilt, it clears it and prints the error.
- v2.0.2 still reported version 2.0.1 (`Admin::VERSION`, the footer and `version.txt`); this release reports 2.0.3.

### Changed

- Upgrade guide: a note on cached routes, and a warning that `vendor:publish --provider="SuperAdmin\Admin\AdminServiceProvider" --force` overwrites `config/admin.php` (it is only for moving from Open-Admin or Laravel-Admin).

## v2.0.2 - 2026-11-20

### Changed

- Upgrade guide, "Upgrading from 1.x to 2.x": `composer require super-admin-org/super-admin:~2.0 --no-update` replaces `:^2.0`, because PowerShell and cmd remove the `^` and Composer then pins the exact version `2.0`. The steps must run in order.
- This release still reported version 2.0.1.

## v2.0.1 - 2026-11-20

### Fixed

- v2.0.0 still reported version 1.3.0 (`Admin::VERSION`, the footer and the published assets' `version.txt`); it now says 2.0.1.

### Changed

- Package information: homepage https://super-admin.org, documentation https://super-admin.org/laravel/ (`support.docs`), issues and source links, an up-to-date description and keywords.
- The 12 extensions have new releases that accept super-admin 2.x (`^1.0|^2.0`); the ones released before v2.0.0 required `^1.0` and could not be installed with it.

## v2.0.0 - 2026-11-20

### Added

- **Two-factor authentication** (TOTP, RFC 6238) for admin users, with no extra package: after the password, users type a 6-digit code from an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy...) or a one-time recovery code.
  - User menu > **Two-factor** (`/admin/auth/two-factor`): scan a QR code (an SVG drawn on the server, so the secret never goes to a third-party service), confirm with a code, save 8 recovery codes, create new ones, or turn it off with the current password.
  - `admin.two_factor.mode` (`ADMIN_TWO_FACTOR` in `.env`): `off`, `optional` (default, each user decides) or `required` (users without it are sent to the setup page). Administrators can change the mode on the same page (stored in `admin_settings`); `'panel' => false` locks it to the config value.
  - Admin > Users shows a **2FA** column and a **Reset two-factor** row action for users who lost their phone.
  - `php artisan admin:two-factor [--mode=off|optional|required] [--reset] [--disable=<username>]`.
  - Secrets are encrypted with `APP_KEY`, recovery codes are stored hashed, a code works once, and wrong codes are throttled with `admin.auth.throttle_attempts` / `throttle_timeout`.
  - Upgrade: `php artisan vendor:publish --tag=super-admin-migrations`, then `php artisan migrate` (adds three nullable columns to `admin_users`). Until then the feature stays off.
- **Updates finish themselves**:
  - Assets are also tagged `laravel-assets`. Laravel apps already run `vendor:publish --tag=laravel-assets --force` after every `composer update`, so new CSS/JS arrive without a manual step.
  - Migrations load from the package (`loadMigrationsFrom`), so `php artisan migrate` runs new ones without publishing. Copies published by older versions keep working and nothing runs twice. `admin.database.load_migrations => false` turns this off.
  - `php artisan admin:upgrade` publishes the assets, runs the new super-admin and extension migrations (asks first in production unless `--force`), and clears compiled views. Add `"@php artisan admin:upgrade --no-interaction"` to `post-update-cmd` in the app's composer.json to run it after every update.
  - Administrators see a notice in the panel while the published assets are older than the package or migrations have not run (`admin.upgrade_notice`).
  - Extensions can declare `public $migrations = __DIR__.'/../database/migrations';`; `Extension::boot()` loads them and `admin:upgrade` includes them.
- **Admin > Templates** page (`/admin/auth/templates`): lists the installed templates with a preview and switches the active one; the choice is stored in the new `admin_settings` table and overrides `config/admin.php`. `'template_switcher' => false` turns it off.
- `php artisan admin:template [name] [--reset] [--menu]`: list or switch templates from the CLI; `--menu` adds the Templates menu item and the `/auth/templates` permission path to existing installs.
- `php artisan admin:lint-views <paths>`: reports classes in extension views that only some templates style.
- `Admin::template()` (`SuperAdmin\Admin\Template\TemplateManager`): template registry with `template.json` manifests, `register()` for templates shipped by other packages, and `extensionViews()` so extension views follow the active template (`<template>/extensions/<namespace>/` and `<views>/<template>/` overrides).
- Shared class vocabulary (`SuperAdmin\Admin\Template\Vocabulary`) and `--sa-*` CSS variables that every template styles; tailwind-light gained a compatibility layer for it, so extensions written with Bootstrap 5 markup match the template.

### Changed

- The `create_admin_tables` migration skips tables that already exist, so it is safe when an app renamed its published copy.
- `resources/views/` now only contains template folders. The classic views moved to `bootstrap-classic/` (formerly `super-admin-template-1`, which still works as an alias); the duplicate root copies were removed. Both templates provide all 145 views.
- Base CSS/JS lists come from each template's `template.json` instead of a hard-coded `tailwind-light` check.
- Importing an extension twice no longer duplicates its menu items or fails on an existing permission slug.

### Fixed

- Tailwind template: the remove (×) button on selected tags of multiple selects (e.g. Roles, Permissions) was a white cross on a light tag and could not be seen; it is blue now and red on hover.
- Tailwind template: extension pages (log viewer, helpers, media manager, ...) lost their styling because Tailwind purged the Bootstrap compatibility classes they use; Bootstrap `.collapse` panels rendered expanded.
- Tailwind template: form rows had an extra gap under every field; wide content (e.g. the scaffold field table) widened the whole page.

## v1.3.0 - 2026-10-12 (never tagged; released as part of v2.0.0)

Template release: `tailwind-light` (default) and `super-admin-template-1` (classic Bootstrap 5).

### Fixed

- Grid `->editable()` crashed with "class Editable does not have a method text"; inline edit now resolves the displayer by type and rejects unknown types.
- Toastr and alert partials failed with "Call to a member function get() on array" when sessions are JSON serialized (Laravel 13 default); flashes are normalized with the new `admin_flash_to_array()` helper.
- Upload field preview prefixed the storage URL to values that were already absolute URLs (for example the default avatar).
- Tailwind template: form and grid footers were positioned with `position: fixed` inside a backdrop-filter card and overlapped the last rows; they are now sticky.
- Tailwind template: inline edit, grid pickers, action modals, form tabs and hasMany tabs called Bootstrap JS that is not loaded; a small `bootstrap` compatibility layer (Modal, Popover, Tooltip, Tab, Collapse, Dropdown) is bundled with the template.
- Tailwind template: UI listeners were bound again after every PJAX load, the sidebar active state was not refreshed (a `pjax:complete` event is now dispatched), the sidebar menu search was not wired, batch action buttons never appeared, the action form modal was visible on page load and between/datetime filters had no label.
- `Admin::VERSION` now matches the released version.
- Guests were redirected in a loop when `auth.excepts` did not include the login page; the configured `redirect_to` path now always passes the auth middleware.
- Permission denials and the grid's "page out of range" redirect sent the response and called `exit`, skipping the remaining middleware and terminating the process; they now raise an `HttpResponseException` (`Pjax::respond()` does the same).
- `Form::isCreating()` / `isEditing()` crashed outside a routed request; form fields rendered outside a web request failed with "Undefined variable $errors".
- `Grid::fixColumns()` and `fixHeader()` return the grid for chaining.
- Built-in batch actions (batch delete, batch edit) registered the generic action handler next to their own script, so every batch delete logged *Action method BatchDelete::handle() does not exist* and left the list stale; actions without a `handle()` method no longer register the generic handler.
- The sidebar menu now re-renders after a menu item is created, edited, moved or deleted on the Menu page (it used to need a full page reload).

### Added

- Laravel 8 and 9 support (PHP 8.0+): constraints widened, `symfony/dom-crawler` 5.4 accepted, CI matrix extended, operation log `user_id` cast to integer (SQLite on PHP 8.0 returned strings). Laravel 4 to 7 remain unsupported: they need PHP 5.4 to 7.x and lack the framework APIs the package is built on.
- Cascade helpers `whenIn()`, `whenNot()` and `whenNotIn()` on form fields.
- `dateMultiple()` form field alias (the type was registered as `DateMultiple` only).
- `Grid::disableDefaults()` to switch off actions, batch actions, create button, export, filter, row selector, pagination, tools and the column selector at once.
- `Show\Panel::footer()` rendered below the detail fields in both templates.
- The Admin service is a container singleton, also available as `app('admin')`; `Admin::navbar()` / `getNavbar()` are static.
- Test suite: `tests/controllers` added to the Composer classmap, test config derived from the shipped config, and the optional Excel exporter skipped when `maatwebsite/excel` is not installed.

## First release of super-admin - 2025-08-11

First release of super-admin

**Full Changelog**: https://github.com/super-admin-org/super-admin/compare/v1.1.3...v1.1.5
