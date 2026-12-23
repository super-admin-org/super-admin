# Change History and Rollback

Available from 2.2.0. **Admin > Change history** lists every record that was created, changed or deleted in the panel: who did it, when, from which IP address, and the values before and after. Administrators can put the old values back. Nobody else can open the page, because it shows the data of every page.

## Set It Up

New installs need nothing. After an update:

```bash
# Create the table
php artisan admin:upgrade

# Add the menu item
php artisan admin:history --menu
```

## What Is Recorded

- Records saved, created or deleted through Eloquent models while the panel handles a request, with your own models and the panel's users, roles, permissions, menu and settings.
- The links of many-to-many fields of a form, such as the roles of a user.
- Uploads deleted in the panel. They move to a private trash folder, so a rollback can restore them.

**Not** recorded: changes made with `DB::`, bulk updates such as `Post::where(...)->update(...)`, console commands, queue jobs, and your website outside the panel.

## Roll Back

Open an entry and choose:

- **Roll back this change** restores this one record.
- **Roll back the whole request** restores everything that was changed in the same request. Use it for a deleted user or role: only this brings back its roles and permissions too.

If a value changed again later, the page lists those values and asks before it overwrites them. A rollback either succeeds completely or changes nothing in the database, and it is recorded too, so you can roll it back as well.

## Passwords and Secrets

Passwords, two-factor secrets, recovery codes, tokens and API keys are never kept, in the history or in the operation log. The entry shows only that the field changed. So a rollback cannot restore them:

- A changed password keeps its current value.
- A deleted user comes back with a random password. Set a new one before they log in.

The names of the usual secret fields are known, and so are the `$hidden` attributes and the encrypted or hashed casts of a model. Add your own field names in `config/admin.php`:

```php
'sensitive_fields' => ['pin', 'card_number'],
```

### Clean the old operation log

Versions before 2.2.0 hid `password` in the operation log but stored `password_confirmation` as plain text. Mask what is already stored once after the update:

```bash
# Only count the entries that hold a secret
php artisan admin:redact-log --dry-run

# Mask them
php artisan admin:redact-log
```

> **Cannot be undone.** `admin:redact-log` overwrites the secrets in the log for good. Old database backups still hold them, so also change the passwords that were typed in the panel if other people could read the log.

## How Long It Is Kept

Entries are kept forever. To delete old ones, with their deleted uploads:

```bash
php artisan admin:history --prune=365
```

It asks first. Those changes can no longer be rolled back. To do it every month without a question, add `--force` in `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('admin:history --prune=365 --force')->monthly();
```

On Laravel 8 to 10, use `$schedule->command(...)` in `app/Console/Kernel.php` instead.

`php artisan admin:history` alone shows the number of entries and the oldest one.

## Configuration

```php
// config/admin.php
'history' => [
    'enable' => env('ADMIN_HISTORY', true),

    // Models that are not recorded
    'except' => [
        App\Models\PageView::class,
    ],

    // Deleted uploads move to this disk. null deletes them at once.
    'trash_disk'      => 'local',
    'trash_directory' => 'admin-trash',
],
```

Use a **private** disk for the trash: files on a public disk stay reachable by their address. On upgraded installs, copy the section into your `config/admin.php` first; until then the values above apply, without `except`, and `ADMIN_HISTORY` in `.env` does nothing.

## History or Operation Log?

| | Operation log | Change history |
|---|---|---|
| Records | Every request in the panel | Every record that changed |
| Shows | Who opened or sent what, and when | The values before and after |
| Rollback | No | Yes |
| Who sees it | Users with the permission | Administrators only |
