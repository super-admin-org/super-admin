<?php

namespace SuperAdmin\Admin\Manual;

/**
 * The manuals of the panel's own pages, and the general manuals of the lists,
 * forms, detail pages and trees of a resource.
 *
 * A step's target is a part of the page's view: an id such as `#username`,
 * or a hook such as `[data-manual="save"]` that every template puts on the
 * same part.
 */
class BuiltInManuals
{
    /**
     * @var array<string, Manual>|null
     */
    protected static ?array $manuals = null;

    /**
     * The manual of one of the panel's own pages.
     */
    public static function get(string $page): ?Manual
    {
        return static::all()[$page] ?? null;
    }

    /**
     * The manuals of the panel's own pages, by page.
     *
     * @return array<string, Manual>
     */
    public static function all(): array
    {
        return static::$manuals ??= static::build();
    }

    /**
     * The general manual of a resource's list.
     */
    public static function grid(string $title): Manual
    {
        return Manual::make($title)
            ->intro(
                "This list shows the rows of {$title}. Find a row, open it, or change many rows at once.",
                "এই তালিকায় {$title}-এর সারিগুলো দেখা যায়। সারি খুঁজুন, খুলুন, বা একসাথে অনেক সারি বদলান।"
            )
            ->step(...static::step('new'))
            ->step(...static::step('search'))
            ->step(...static::step('filter'))
            ->step(...static::step('row'))
            ->step(...static::step('select'))
            ->step(...static::step('sort'))
            ->step(...static::step('export'))
            ->step(...static::step('columns'))
            ->step(...static::step('pages'))
            ->docs('lists');
    }

    /**
     * The general manual of a resource's create and edit pages.
     */
    public static function form(string $title): Manual
    {
        return Manual::make($title)
            ->intro("Add a row to {$title}, or change one.", "{$title}-এ নতুন সারি যোগ করুন, বা কোনো সারি বদলান।")
            ->step(...static::step('fields'))
            ->step(...static::step('after'))
            ->step(...static::step('save'))
            ->docs('forms');
    }

    /**
     * The general manual of a resource's detail page.
     */
    public static function show(string $title): Manual
    {
        return Manual::make($title)
            ->intro("This page shows one row of {$title} in full.", "এই পেজে {$title}-এর একটি সারির সব তথ্য দেখা যায়।")
            ->step('[data-manual="edit"]', 'Press Edit to change the row.', 'সারিটি বদলাতে Edit চাপুন।')
            ->step('[data-manual="delete"]', 'Press Delete to remove the row.', 'সারিটি মুছতে Delete চাপুন।')
            ->step('[data-manual="list"]', 'Press List to go back to all the rows.', 'সব সারিতে ফিরতে List চাপুন।')
            ->docs('details');
    }

    /**
     * The general manual of a resource's list shown as a tree.
     */
    public static function tree(string $title): Manual
    {
        return Manual::make($title)
            ->intro(
                "The rows of {$title} are shown as a tree. Drag them to change their order and their parent.",
                "{$title}-এর সারিগুলো গাছের মতো দেখানো হয়। টেনে এনে ক্রম ও প্যারেন্ট বদলান।"
            )
            ->step('[data-manual="tree"]', 'Drag a row up, down, or onto another row to put it inside.', 'সারিকে উপরে, নিচে বা অন্য সারির ভেতরে টেনে আনুন।')
            ->step('[data-manual="tree-expand"]', 'Press Expand or Collapse to open or close every branch.', 'সব শাখা খুলতে বা বন্ধ করতে Expand বা Collapse চাপুন।')
            ->step('[data-manual="tree-save"]', 'Press Save to keep the new order.', 'নতুন ক্রম রাখতে Save চাপুন।')
            ->docs('tree');
    }

    /**
     * A step shared by several manuals, as the arguments of Manual::step().
     *
     * @return array{0: string, 1: string, 2: string}
     */
    protected static function step(string $name): array
    {
        return match ($name) {
            'new' => ['.grid-create-btn', 'Press New to add a row.', 'নতুন সারি যোগ করতে New চাপুন।'],
            'search' => ['[data-manual="search"]', 'Type in the search box and press Enter to find rows.', 'সার্চ বক্সে লিখে Enter চাপুন, মিলে যাওয়া সারিগুলো দেখাবে।'],
            'filter' => ['[data-manual="filter"]', 'Open Filter to narrow the rows by their columns.', 'কলাম দিয়ে সারি ছেঁকে নিতে Filter খুলুন।'],
            'row' => ['[data-manual="row-actions"]', 'Use the actions of a row to view, edit or delete it.', 'কোনো সারি দেখতে, এডিট করতে বা মুছতে সেই সারির অ্যাকশনগুলো ব্যবহার করুন।'],
            'select' => ['.grid-select-all', 'Tick rows, then choose above the list what to do with all of them, such as Delete.', 'সারিগুলো টিক দিন, তারপর তালিকার উপরে সবগুলোর জন্য কাজ বেছে নিন, যেমন Delete।'],
            'sort' => ['.grid-sortable-handle', 'Drag a row by its arrows to change the order, then press Save order.', 'ক্রম বদলাতে সারিকে তীর চিহ্ন ধরে টেনে আনুন, তারপর Save order চাপুন।'],
            'export' => ['[data-manual="export"]', 'Press Export to download the rows as a file.', 'সারিগুলো ফাইল হিসেবে ডাউনলোড করতে Export চাপুন।'],
            'columns' => ['[data-manual="columns"]', 'Press the columns button to show or hide columns.', 'কলাম দেখাতে বা লুকাতে কলাম বাটন চাপুন।'],
            'pages' => ['[data-manual="pagination"]', 'Move between the pages of the list at its bottom, and choose how many rows a page shows.', 'তালিকার নিচে এক পেজ থেকে আরেক পেজে যান, এবং এক পেজে কয়টি সারি দেখাবে বেছে নিন।'],
            'fields' => ['[data-manual="fields"]', 'Fill in the fields. A red message under a field says what to fix.', 'ঘরগুলো পূরণ করুন। কোনো ঘরের নিচে লাল লেখা থাকলে সেটি ঠিক করুন।'],
            'after' => ['[data-manual="after-save"]', 'Tick what opens after saving: the row, this form again, or a new form. Nothing ticked goes back to the list.', 'সেভের পরে কী খুলবে টিক দিন: সারিটি, আবার এই ফর্ম, বা নতুন ফর্ম। কিছু টিক না দিলে তালিকায় ফিরে যাবে।'],
            'save' => ['[data-manual="save"]', 'Press Submit to save.', 'সেভ করতে Submit চাপুন।'],
            default => ['', '', ''],
        };
    }

    /**
     * @return array<string, Manual>
     */
    protected static function build(): array
    {
        $needRoles = ['auth/roles', 'A user gets their pages through roles, so create the roles first.', 'ইউজার রোলের মাধ্যমে পেজ খোলার অনুমতি পান, তাই আগে রোল তৈরি করুন।'];
        $needPermissions = ['auth/permissions', 'A role is a set of permissions, so create the permissions first.', 'রোল হলো পারমিশনের সেট, তাই আগে পারমিশন তৈরি করুন।'];
        $menuRoles = ['auth/roles', 'An item can show to some roles only.', 'কোনো আইটেম শুধু কিছু রোলকে দেখানো যায়।'];
        $menuPermissions = ['auth/permissions', 'An item can need a permission. Admins without it don\'t see the item.', 'আইটেমের জন্য পারমিশন লাগতে পারে। যাদের পারমিশন নেই তারা আইটেমটি দেখবেন না।'];

        return [
            'auth/login' => Manual::make('Login')
                ->intro(
                    'Log in with the account an administrator gave you. After installing, the first account is admin with the password admin: change that password at once.',
                    'প্রশাসকের দেওয়া অ্যাকাউন্ট দিয়ে লগইন করুন। ইনস্টলের পরে প্রথম অ্যাকাউন্ট হলো admin, পাসওয়ার্ড admin: সঙ্গে সঙ্গে পাসওয়ার্ডটি বদলান।'
                )
                ->step('#username', 'Type your username.', 'আপনার ইউজারনেম লিখুন।')
                ->step('#password', 'Type your password.', 'আপনার পাসওয়ার্ড লিখুন।')
                ->step('#remember', 'Tick Remember me to stay logged in on this computer.', 'এই কম্পিউটারে লগইন থাকতে Remember me টিক দিন।')
                ->step('[data-manual="login"]', 'Press Login. When your account uses two-factor login, the next page asks for a code.', 'Login চাপুন। অ্যাকাউন্টে টু-ফ্যাক্টর লগইন চালু থাকলে পরের পেজে একটি কোড চাইবে।')
                ->docs('login'),

            'auth/two-factor/challenge' => Manual::make('Two-factor code')
                ->intro('Your account uses two-factor login: prove that it is you with a code.', 'আপনার অ্যাকাউন্টে টু-ফ্যাক্টর লগইন চালু: কোড দিয়ে প্রমাণ করুন যে এটি আপনি।')
                ->step('#code', 'Open your authenticator app and type the 6-digit code it shows.', 'অথেন্টিকেটর অ্যাপ খুলে সেখানে দেখানো ৬ সংখ্যার কোডটি লিখুন।')
                ->step('[data-manual="verify"]', 'Press Verify.', 'Verify চাপুন।')
                ->step('[data-manual="recovery"]', 'Lost your phone? Press Use a recovery code and type one of the codes you saved.', 'ফোন হারিয়েছেন? Use a recovery code চেপে সংরক্ষিত একটি রিকভারি কোড লিখুন।')
                ->docs('login'),

            'dashboard' => Manual::make('Dashboard')
                ->intro('The dashboard is the first page after login.', 'লগইনের পরে প্রথম পেজ হলো ড্যাশবোর্ড।')
                ->step('[data-manual="sidebar"]', 'Open the pages you may use from the menu on the left.', 'বাঁয়ের মেনু থেকে আপনার অনুমতি থাকা পেজগুলো খুলুন।')
                ->step('[data-manual="colors"]', 'The sun, moon or screen at the top right picks the colors: Bright, Dark or System, which follows your device.', 'উপরে ডানে সূর্য, চাঁদ বা স্ক্রিনের আইকন থেকে রং বেছে নিন: উজ্জ্বল, ডার্ক, অথবা সিস্টেম, যা আপনার ডিভাইসের রং অনুসরণ করে।')
                ->step('[data-manual="user-menu"]', 'Your name, at the top right, opens your settings, two-factor login and Logout.', 'উপরে ডানে আপনার নাম চাপলে নিজের সেটিংস, টু-ফ্যাক্টর লগইন ও লগআউট পাবেন।')
                ->step('[data-manual="manual-open"]', 'The ? button at the top opens the help of any page.', 'উপরের ? বাটন যেকোনো পেজের সাহায্য খোলে।')
                ->docs('dashboard'),

            'auth/setting' => Manual::make('User setting')
                ->intro('Change your own name, picture and password.', 'নিজের নাম, ছবি ও পাসওয়ার্ড বদলান।')
                ->step('#name', 'Change your name.', 'নাম বদলান।')
                ->step('#avatar', 'Choose a picture for your account.', 'অ্যাকাউন্টের জন্য একটি ছবি বেছে নিন।')
                ->step('#password', 'To change your password, type the new one in both password fields.', 'পাসওয়ার্ড বদলাতে নতুন পাসওয়ার্ডটি দুটো ঘরেই লিখুন।')
                ->step(...static::step('save'))
                ->docs('account'),

            'auth/two-factor' => Manual::make('Two-factor login')
                ->intro(
                    'Protect your account with a code from an authenticator app, such as Google Authenticator or Microsoft Authenticator.',
                    'Google Authenticator বা Microsoft Authenticator-এর মতো অ্যাপের কোড দিয়ে অ্যাকাউন্ট সুরক্ষিত করুন।'
                )
                ->step('[data-manual="turn-on"]', 'Press Turn on two-factor.', 'Turn on two-factor চাপুন।')
                ->step('[data-manual="qr"]', 'Scan the QR code with your authenticator app.', 'অথেন্টিকেটর অ্যাপ দিয়ে QR কোডটি স্ক্যান করুন।')
                ->step('[data-manual="confirm"]', 'Type the code that the app shows, then press Confirm and turn on.', 'অ্যাপে দেখানো কোড লিখে Confirm and turn on চাপুন।')
                ->step('[data-manual="recovery-codes"]', 'Save the recovery codes somewhere safe. Each one logs you in once without your phone. When few are left, type your password and press New recovery codes.', 'রিকভারি কোডগুলো নিরাপদ জায়গায় রাখুন। প্রতিটি কোড দিয়ে ফোন ছাড়া একবার লগইন করা যায়। কয়েকটি বাকি থাকলে পাসওয়ার্ড লিখে New recovery codes চাপুন।')
                ->step('[data-manual="turn-off"]', 'To turn it off, type your password and press Turn off two-factor.', 'বন্ধ করতে পাসওয়ার্ড লিখে Turn off two-factor চাপুন।')
                ->step('[data-manual="policy"]', 'Administrators choose here whether two-factor login is off, optional or required for everybody.', 'টু-ফ্যাক্টর লগইন সবার জন্য বন্ধ, ঐচ্ছিক না বাধ্যতামূলক, তা প্রশাসকরা এখানে বেছে নেন।')
                ->docs('two-factor'),

            'auth/users' => Manual::make('Users')
                ->intro(
                    'Users are the accounts that may log in to the panel. Their roles decide which pages they may open.',
                    'ইউজার হলো সেই অ্যাকাউন্টগুলো যারা প্যানেলে লগইন করতে পারে। তাদের রোল ঠিক করে তারা কোন পেজ খুলতে পারবে।'
                )
                ->needs(...$needRoles)
                ->needs(...$needPermissions)
                ->step('.grid-create-btn', 'Press New to add an account.', 'নতুন অ্যাকাউন্ট যোগ করতে New চাপুন।')
                ->step('[data-manual="row-actions"]', 'Edit a user to change their roles or password. Delete removes the account.', 'রোল বা পাসওয়ার্ড বদলাতে ইউজার এডিট করুন। Delete অ্যাকাউন্টটি মুছে দেয়।')
                ->step('[data-manual="hierarchy"]', 'Administrators open Hierarchy settings to choose what flows up from a user to the users above.', 'ইউজারের কাছ থেকে উপরের ইউজারদের কাছে কী যাবে, অ্যাডমিনিস্ট্রেটর হায়ারার্কি সেটিংস খুলে তা বেছে নেন।')
                ->docs('users'),

            'auth/users/form' => Manual::make('Users: form')
                ->intro('Create an account, or change one.', 'অ্যাকাউন্ট তৈরি করুন, বা কোনো অ্যাকাউন্ট বদলান।')
                ->needs(...$needRoles)
                ->needs(...$needPermissions)
                ->step('#username', 'Type the username that the person logs in with.', 'যে ইউজারনেম দিয়ে ব্যক্তি লগইন করবেন সেটি লিখুন।')
                ->step('#name', 'Type the person\'s name.', 'ব্যক্তির নাম লিখুন।')
                ->step('#password', 'Type a password, and again in Password confirmation.', 'পাসওয়ার্ড লিখুন, এবং Password confirmation-এ আবার লিখুন।')
                ->step('[name="roles[]"]', 'Choose the roles. The user may open what the roles\' permissions allow.', 'রোল বেছে নিন। রোলের পারমিশন যা অনুমতি দেয়, ইউজার তা-ই খুলতে পারবেন।')
                ->step('[name="permissions[]"]', 'Choose permissions for this user alone, besides the roles\' ones.', 'রোলের পারমিশনের বাইরে শুধু এই ইউজারের জন্য পারমিশন বেছে নিন।')
                ->step('[name="parent_id"]', 'Choose the parent: the user above. Permissions and rows flow up to the parent, never down.', 'প্যারেন্ট বেছে নিন: উপরের ইউজার। পারমিশন ও সারি উপরে প্যারেন্টের কাছে যায়, নিচে কখনো নয়।')
                ->step(...static::step('save'))
                ->docs('users'),

            'auth/roles' => Manual::make('Roles')
                ->intro('A role is a named set of permissions, such as Editor. Give roles to users.', 'রোল হলো পারমিশনের একটি নামযুক্ত সেট, যেমন Editor। ইউজারদের রোল দিন।')
                ->needs(...$needPermissions)
                ->step('.grid-create-btn', 'Press New to add a role.', 'নতুন রোল যোগ করতে New চাপুন।')
                ->step('[data-manual="row-actions"]', 'Edit a role to change its permissions. Every user with the role gets the change.', 'পারমিশন বদলাতে রোল এডিট করুন। এই রোলের সব ইউজার পরিবর্তনটি পাবেন।')
                ->docs('roles'),

            'auth/roles/form' => Manual::make('Roles: form')
                ->intro('Name the role and choose the permissions it gives.', 'রোলের নাম দিন এবং এটি যে পারমিশনগুলো দেবে সেগুলো বেছে নিন।')
                ->needs(...$needPermissions)
                ->step('#slug', 'Type a short slug, such as editor.', 'একটি ছোট স্লাগ লিখুন, যেমন editor।')
                ->step('#name', 'Type the name that admins see, such as Editor.', 'অ্যাডমিনরা যে নাম দেখবেন সেটি লিখুন, যেমন Editor।')
                ->step('#level', 'Type the level. A higher number ranks higher, and with the user hierarchy on, nobody creates users or roles above their own level.', 'লেভেল লিখুন। বড় সংখ্যা মানে উঁচু রোল; ইউজার হায়ারার্কি চালু থাকলে কেউ নিজের লেভেলের উপরের ইউজার বা রোল তৈরি করতে পারে না।')
                ->step('[name="permissions[]"]', 'Move the permissions that the role gives to the right-hand list.', 'রোলটি যে পারমিশনগুলো দেবে সেগুলো ডান পাশের তালিকায় নিন।')
                ->step(...static::step('save'))
                ->docs('roles'),

            'auth/permissions' => Manual::make('Permissions')
                ->intro(
                    'A permission allows some HTTP methods on some paths of the panel, such as GET on /posts*. Roles and users get permissions.',
                    'পারমিশন প্যানেলের কিছু পাথে কিছু HTTP মেথড ব্যবহারের অনুমতি দেয়, যেমন /posts*-এ GET। রোল ও ইউজার পারমিশন পায়।'
                )
                ->step('.grid-create-btn', 'Press New to add a permission.', 'নতুন পারমিশন যোগ করতে New চাপুন।')
                ->step(...static::step('row'))
                ->docs('permissions'),

            'auth/permissions/form' => Manual::make('Permissions: form')
                ->intro('Say which pages the permission opens.', 'পারমিশনটি কোন পেজগুলো খোলার অনুমতি দেয় তা লিখুন।')
                ->step('#slug', 'Type a short slug, such as posts.edit.', 'একটি ছোট স্লাগ লিখুন, যেমন posts.edit।')
                ->step('#name', 'Type the name that admins see, such as Edit posts.', 'অ্যাডমিনরা যে নাম দেখবেন সেটি লিখুন, যেমন Edit posts।')
                ->step('[name="http_method[]"]', 'Choose the HTTP methods it allows. None chosen allows every method.', 'যে HTTP মেথডগুলো অনুমতি পাবে বেছে নিন। কিছু না বাছলে সব মেথড অনুমতি পায়।')
                ->step('[name="http_path"]', 'Type one path per line, without the panel\'s prefix, such as /posts*. The * stands for any text.', 'প্রতি লাইনে একটি পাথ লিখুন, প্যানেলের প্রিফিক্স ছাড়া, যেমন /posts*। * যেকোনো লেখার জায়গা নেয়।')
                ->step(...static::step('save'))
                ->docs('permissions'),

            'auth/menu' => Manual::make('Menu')
                ->intro(
                    'The menu is the sidebar on the left. Add items, put items inside others, and choose who sees them.',
                    'মেনু হলো বাঁয়ের সাইডবার। আইটেম যোগ করুন, এক আইটেমের ভেতরে আরেকটি রাখুন, এবং কে দেখবে তা বেছে নিন।'
                )
                ->needs(...$menuRoles)
                ->needs(...$menuPermissions)
                ->step('[data-manual="menu-form"]', 'Fill in the form: the parent, the title, the icon and the URI, such as posts. Then press Submit.', 'ফর্মটি পূরণ করুন: প্যারেন্ট, টাইটেল, আইকন ও URI, যেমন posts। তারপর Submit চাপুন।')
                ->step('.dd-switch', 'Switch an item off to hide it, and everything inside it, from the menu of every admin. Switch it on to show it again. This is saved at once.', 'কোনো আইটেমের সুইচ বন্ধ করলে সেটি ও তার ভেতরের সবকিছু সব অ্যাডমিনের মেনু থেকে লুকিয়ে যায়। আবার দেখাতে সুইচ চালু করুন। এটি সাথে সাথে সেভ হয়।')
                ->step('[data-manual="tree"]', 'Drag the items to change their order, or onto another item to put them inside it.', 'আইটেম টেনে ক্রম বদলান, বা অন্য আইটেমের উপর টেনে তার ভেতরে রাখুন।')
                ->step('[data-manual="tree-save"]', 'Press Save to keep the new order.', 'নতুন ক্রম রাখতে Save চাপুন।')
                ->step('[data-manual="tree-expand"]', 'Press Expand or Collapse to open or close every branch.', 'সব শাখা খুলতে বা বন্ধ করতে Expand বা Collapse চাপুন।')
                ->docs('menu'),

            'auth/menu/form' => Manual::make('Menu: form')
                ->intro('Change a menu item.', 'একটি মেনু আইটেম বদলান।')
                ->needs(...$menuRoles)
                ->step('[name="parent_id"]', 'Choose the item that it is inside, or ROOT for the top.', 'কোন আইটেমের ভেতরে থাকবে বেছে নিন, বা উপরের স্তরের জন্য ROOT।')
                ->step('#title', 'Type the title shown in the menu.', 'মেনুতে যে টাইটেল দেখাবে সেটি লিখুন।')
                ->step('#icon', 'Choose an icon.', 'একটি আইকন বেছে নিন।')
                ->step('#uri', 'Type the page\'s path in the panel, such as posts, or a full URL.', 'প্যানেলে পেজের পাথ লিখুন, যেমন posts, বা পূর্ণ URL।')
                ->step('[name="roles[]"]', 'Choose the roles that see the item. None chosen shows it to everyone.', 'যে রোলগুলো আইটেমটি দেখবে বেছে নিন। কিছু না বাছলে সবাই দেখবে।')
                ->step(...static::step('save'))
                ->docs('menu'),

            'auth/logs' => Manual::make('Operation log')
                ->intro(
                    'The operation log lists what admins did in the panel: who, on which page, when, and from where. Passwords are never kept.',
                    'অপারেশন লগে প্যানেলে অ্যাডমিনদের কাজের তালিকা থাকে: কে, কোন পেজে, কখন ও কোথা থেকে। পাসওয়ার্ড কখনো রাখা হয় না।'
                )
                ->step(...static::step('filter'))
                ->step('[data-manual="row-actions"]', 'Delete an entry with the action of its row.', 'সারির অ্যাকশন দিয়ে একটি এন্ট্রি মুছুন।')
                ->step('.grid-select-all', 'Tick old entries and delete them together.', 'পুরনো এন্ট্রিগুলো টিক দিয়ে একসাথে মুছুন।')
                ->step(...static::step('pages'))
                ->docs('operation-log'),

            'auth/history' => Manual::make('Change history')
                ->intro(
                    'The change history keeps the old and new values of everything changed in the panel, and can put the old values back. Only administrators see it. Passwords and other secrets are never kept.',
                    'পরিবর্তনের ইতিহাসে প্যানেলে বদলানো সবকিছুর আগের ও পরের মান থাকে, এবং আগের মান ফিরিয়ে আনা যায়। শুধু অ্যাডমিনিস্ট্রেটর এটি দেখেন। পাসওয়ার্ড ও অন্য গোপন তথ্য কখনো রাখা হয় না।'
                )
                ->step(...static::step('filter'))
                ->step('[data-manual="row-actions"]', 'Open an entry to compare the values and roll the change back.', 'মান তুলনা করতে ও পরিবর্তন ফেরাতে একটি এন্ট্রি খুলুন।')
                ->step(...static::step('pages'))
                ->docs('change-history'),

            'auth/templates' => Manual::make('Templates')
                ->intro('A template is the look of the whole panel. Every admin sees the template you activate.', 'টেমপ্লেট হলো পুরো প্যানেলের চেহারা। আপনি যে টেমপ্লেট চালু করবেন, সব অ্যাডমিন সেটিই দেখবেন।')
                ->step('[data-manual="templates"]', 'Look at the preview of each template.', 'প্রতিটি টেমপ্লেটের প্রিভিউ দেখুন।')
                ->step('[data-manual="activate"]', 'Press Activate on the template you want.', 'যে টেমপ্লেট চান তার Activate চাপুন।')
                ->step('[data-manual="reset"]', 'Press Use config default to go back to the template set in config/admin.php.', 'config/admin.php-এ দেওয়া টেমপ্লেটে ফিরতে Use config default চাপুন।')
                ->docs('templates'),

            'auth/panel' => Manual::make('Panel settings')
                ->intro('Settings for the whole panel and every admin.', 'পুরো প্যানেল ও সব অ্যাডমিনের জন্য সেটিংস।')
                ->step('#manual', 'Show or hide these user manuals.', 'এই ইউজার ম্যানুয়ালগুলো দেখান বা লুকান।')
                ->step('#manual_language', 'Choose the language of the manuals: English, Bangla, or both.', 'ম্যানুয়ালের ভাষা বেছে নিন: ইংরেজি, বাংলা, বা দুটোই।')
                ->step('[data-manual="manual-groups"]', 'Show or hide the manuals of the Super Admin pages and of your project\'s pages separately.', 'Super Admin-এর পেজ ও আপনার প্রজেক্টের পেজের ম্যানুয়াল আলাদাভাবে দেখান বা লুকান।')
                ->step('[data-manual="manual-hidden"]', 'Tick the pages that show no manual.', 'যে পেজগুলোতে ম্যানুয়াল দেখাবে না সেগুলো টিক দিন।')
                ->step('[data-manual="save"]', 'Press Save.', 'Save চাপুন।')
                ->step('[data-manual="other-settings"]', 'The template and the two-factor policy have pages of their own.', 'টেমপ্লেট ও টু-ফ্যাক্টর নীতির নিজস্ব পেজ আছে।')
                ->docs('panel-settings'),
        ];
    }
}
